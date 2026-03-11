<?php
declare(strict_types=1);

namespace App\Controller;

class StatisticsController extends AppController
{
    public function index()
    {
        $userId = $this->Authentication->getIdentity()->id;
        
        // Check if user has any cashbooks (owned or member)
        $accessibleCashbooks = $this->getAvailableCashbooks();
        $hasCashbooks = !empty($accessibleCashbooks);
        
        $categoriesTable = $this->fetchTable('Categories');
        $categories = $categoriesTable->find()
            ->order(['name' => 'ASC'])
            ->all();

        $this->set(compact('categories', 'hasCashbooks', 'accessibleCashbooks'));
    }

    public function fetchData()
    {
        $this->request->allowMethod(['post']);
        $this->autoRender = false;

        $cashbookIds = $this->request->getData('cashbook_ids'); // Now expecting array
        $categoryIds = $this->request->getData('category_ids'); // Now expecting array
        
        // Get date filters
        $duration = $this->request->getData('duration');
        $startDate = $this->request->getData('start_date');
        $endDate = $this->request->getData('end_date');

        $transactionsTable = $this->fetchTable('Transactions');
        $userId = $this->Authentication->getIdentity()->id;

        // Build conditions
        $conditions = ['deleted_at IS NULL'];

        // Apply cashbook filter (multiple)
        if (!empty($cashbookIds) && is_array($cashbookIds)) {
            // Filter out empty values
            $cashbookIds = array_filter($cashbookIds);
            
            if (!empty($cashbookIds)) {
                // Verify access for each cashbook
                $accessibleIds = [];
                foreach ($cashbookIds as $id) {
                    if ($this->canAccessCashbook((int)$id)) {
                        $accessibleIds[] = (int)$id;
                    }
                }
                
                if (!empty($accessibleIds)) {
                    $conditions['cashbook_id IN'] = $accessibleIds;
                } else {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode(['success' => false, 'message' => 'No access to selected cashbooks']));
                }
            }
        } else {
            // If no cashbook selected, get all accessible cashbooks
            $accessibleIds = [];
            $accessibleCashbooks = $this->getAvailableCashbooks();
            foreach ($accessibleCashbooks as $cashbook) {
                $accessibleIds[] = $cashbook->id;
            }
            
            if (empty($accessibleIds)) {
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode(['success' => false, 'message' => 'No cashbooks available']));
            }
            
            $conditions['cashbook_id IN'] = $accessibleIds;
        }

        // Apply category filter (multiple)
        if (!empty($categoryIds) && is_array($categoryIds)) {
            $categoryIds = array_filter($categoryIds);
            if (!empty($categoryIds)) {
                $conditions['category_id IN'] = $categoryIds;
            }
        }

        // Apply date filter based on duration or custom dates
        if (!empty($duration) && $duration !== 'all') {
            $dateConditions = $this->applyDateFilterConditions($duration, $startDate, $endDate);
            if (!empty($dateConditions)) {
                $conditions = array_merge($conditions, $dateConditions);
            }
        }

        // Get transactions
        $transactions = $transactionsTable->find()
            ->where($conditions)
            ->order(['transaction_date' => 'ASC', 'transaction_time' => 'ASC', 'id' => 'ASC'])
            ->all();

        $dates = [];
        $balances = [];
        $cashIn = [];
        $cashOut = [];
        $runningBalance = 0;

        foreach ($transactions as $tx) {
            $dates[] = $tx->transaction_date->format('Y-m-d');

            if ($tx->type === 'cashin') {
                $runningBalance += $tx->amount;
                $cashIn[] = $tx->amount;
                $cashOut[] = 0;
            } else {
                $runningBalance -= $tx->amount;
                $cashIn[] = 0;
                $cashOut[] = $tx->amount;
            }

            $balances[] = $runningBalance;
        }

        $responseData = [
            'success' => true,
            'dates' => $dates,
            'balances' => $balances,
            'cashIn' => $cashIn,
            'cashOut' => $cashOut,
            'hasData' => !empty($dates)
        ];

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($responseData));
    }

    /**
     * Apply date filter conditions based on duration
     */
    private function applyDateFilterConditions(string $duration, ?string $startDate = null, ?string $endDate = null): array
    {
        $now = new \Cake\I18n\FrozenDate();
        $conditions = [];
        
        switch ($duration) {
            case 'today':
                $conditions['transaction_date'] = $now->format('Y-m-d');
                break;
                
            case 'yesterday':
                $yesterday = $now->modify('-1 day');
                $conditions['transaction_date'] = $yesterday->format('Y-m-d');
                break;
                
            case 'this_week':
                $start = $now->startOfWeek();
                $end = $now->endOfWeek();
                $conditions['transaction_date >='] = $start->format('Y-m-d');
                $conditions['transaction_date <='] = $end->format('Y-m-d');
                break;
                
            case 'last_week':
                $lastWeek = $now->modify('-1 week');
                $start = $lastWeek->startOfWeek();
                $end = $lastWeek->endOfWeek();
                $conditions['transaction_date >='] = $start->format('Y-m-d');
                $conditions['transaction_date <='] = $end->format('Y-m-d');
                break;
                
            case 'this_month':
                $conditions['transaction_date >='] = $now->format('Y-m-01');
                $conditions['transaction_date <='] = $now->format('Y-m-t');
                break;
                
            case 'last_month':
                $lastMonth = $now->modify('-1 month');
                $conditions['transaction_date >='] = $lastMonth->format('Y-m-01');
                $conditions['transaction_date <='] = $lastMonth->format('Y-m-t');
                break;
                
            case 'this_year':
                $conditions['transaction_date >='] = $now->format('Y-01-01');
                $conditions['transaction_date <='] = $now->format('Y-12-31');
                break;
                
            case 'last_year':
                $lastYear = $now->modify('-1 year');
                $conditions['transaction_date >='] = $lastYear->format('Y-01-01');
                $conditions['transaction_date <='] = $lastYear->format('Y-12-31');
                break;
                
            case 'custom':
                if ($startDate && $endDate) {
                    $conditions['transaction_date >='] = $startDate;
                    $conditions['transaction_date <='] = $endDate;
                } elseif ($startDate) {
                    $conditions['transaction_date'] = $startDate;
                } elseif ($endDate) {
                    $conditions['transaction_date'] = $endDate;
                }
                break;
        }
        
        return $conditions;
    }
}