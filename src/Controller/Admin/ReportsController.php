<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use Cake\View\View;
use Cake\I18n\FrozenTime;
use Cake\ORM\TableRegistry;
use App\Controller\AppController;

class ReportsController extends AppController
{
    public function index()
    {
        $usersTable = TableRegistry::getTableLocator()->get('Users');
        $transactionsTable = TableRegistry::getTableLocator()->get('Transactions');

        $activeUsers = $usersTable->find('list', [
        'keyField' => 'id',
        'valueField' => 'username', 
        'order' => ['username' => 'ASC'],
        ])->toArray();

        $transactionTypes = $transactionsTable->find('list', [
            'keyField' => 'type',
            'valueField' => 'type',
            'distinct' => true,
        ])->toArray();

        $this->set(compact('activeUsers', 'transactionTypes'));
    }

    public function getCashbooks()
    {
        $this->request->allowMethod(['get']);
        $this->autoRender = false;

        $userId = $this->request->getQuery('user_id');

        $cashbooksTable = TableRegistry::getTableLocator()->get('Cashbooks');

        $cashbooks = [];

        if (!empty($userId)) {
            $cashbooks = $cashbooksTable->find('list', [
                'keyField' => 'id',
                'valueField' => 'name',
                'conditions' => [
                    'user_id' => $userId
                ],
                'order' => ['name' => 'ASC']
            ])->toArray();
        }

        $response = [
            'success' => true,
            'cashbooks' => $cashbooks
        ];

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($response));
    }

    public function getCategories()
    {
        $this->request->allowMethod(['get']);
        $this->autoRender = false;

        $type = $this->request->getQuery('type');

        $categoriesTable = TableRegistry::getTableLocator()->get('Categories');

        $conditions = [];

        if (!empty($type) && in_array($type, ['cashin', 'cashout'])) {
            $conditions['type'] = $type;
        }

        $categories = $categoriesTable->find('list', [
            'keyField' => 'id',
            'valueField' => 'name',
            'conditions' => $conditions,
            'order' => ['name' => 'ASC']
        ])->toArray();

        $response = [
            'success' => true,
            'categories' => $categories
        ];

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($response));
    }

    public function preview()
    {
        $this->request->allowMethod(['get']);
        $this->autoRender = false;

        $queryParams = $this->request->getQuery();

        $duration    = $queryParams['duration'] ?? 'this_month';
        $startDate   = $queryParams['start_date'] ?? null;
        $endDate     = $queryParams['end_date'] ?? null;
        $userId      = $queryParams['user_id'] ?? null;
        $type        = $queryParams['transaction_type'] ?? null;
        $cashbookId  = $queryParams['cashbook_id'] ?? null;
        $categoryId  = $queryParams['category_id'] ?? null;
        $reportType  = $queryParams['report_type'] ?? 'transaction';

        // Calculate start and end dates based on duration
        $now = FrozenTime::now();
        
        switch ($duration) {
            case 'today':
                $start = $now->startOfDay();
                $end = $now->endOfDay();
                break;
                
            case 'yesterday':
                $yesterday = $now->subDay();
                $start = $yesterday->startOfDay();
                $end = $yesterday->endOfDay();
                break;
                
            case 'this_month':
                $start = $now->startOfMonth();
                $end = $now->endOfMonth();
                break;
                
            case 'last_month':
                $lastMonth = $now->modify('first day of last month');
                $start = $lastMonth->startOfDay();
                
                $lastMonthEnd = $now->modify('last day of last month');
                $end = $lastMonthEnd->endOfDay();
                break;
                
            case 'custom':
            if (!$startDate && !$endDate) {
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Please select at least one date'
                    ]));
            }
            
            if ($startDate && !$endDate) {
                $start = FrozenTime::parse($startDate)->startOfDay();
                $end = FrozenTime::parse($startDate)->endOfDay();
            }
            else if (!$startDate && $endDate) {
                $start = FrozenTime::parse($endDate)->startOfDay();
                $end = FrozenTime::parse($endDate)->endOfDay();
            }
            else {
                $start = FrozenTime::parse($startDate)->startOfDay();
                $end = FrozenTime::parse($endDate)->endOfDay();
            }
            break;
            
        default:
            $start = $now->startOfMonth();
            $end = $now->endOfMonth();
            break;
    }

        $transactionsTable = TableRegistry::getTableLocator()->get('Transactions');

        $transactions = [];

        // -----------------------------
        // REPORT TYPE LOGIC
        // -----------------------------
        if ($reportType === 'transaction') {
            $query = $transactionsTable->find()
                ->where([
                    'Transactions.transaction_date >=' => $start,
                    'Transactions.transaction_date <=' => $end,
                    'Transactions.deleted_at IS NULL'
                ])
                ->contain(['Cashbooks' => ['Users'], 'Categories'])
                ->order(['Transactions.transaction_date' => 'DESC'])
                ->limit(20);

            if ($userId && $userId !== 'all' && $userId !== '') {
                $query->matching('Cashbooks', function ($q) use ($userId) {
                    return $q->where(['Cashbooks.user_id' => $userId]);
                });
            }

            if (!empty($cashbookId)) {
                $query->where(['Transactions.cashbook_id' => $cashbookId]);
            }

            if (!empty($categoryId)) {
                $query->where(['Transactions.category_id' => $categoryId]);
            }

            if (!empty($type) && $type !== 'both' && $type !== '') {
                $query->where(['Transactions.type' => $type]);
            }

            $transactions = $query->toArray();

        } elseif ($reportType === 'summary') {
            $summaryQuery = $transactionsTable->find()
                ->select([
                    'cash_in' => $transactionsTable->find()->func()->sum(
                        "CASE WHEN Transactions.type = 'cashin' THEN Transactions.amount ELSE 0 END"
                    ),
                    'cash_out' => $transactionsTable->find()->func()->sum(
                        "CASE WHEN Transactions.type = 'cashout' THEN Transactions.amount ELSE 0 END"
                    ),
                    'total_transactions' => $transactionsTable->find()->func()->count('Transactions.id')
                ])
                ->where([
                    'Transactions.transaction_date >=' => $start,
                    'Transactions.transaction_date <=' => $end,
                    'Transactions.deleted_at IS NULL'
                ]);

            if ($userId && $userId !== 'all' && $userId !== '') {
                $summaryQuery->matching('Cashbooks', function ($q) use ($userId) {
                    return $q->where(['Cashbooks.user_id' => $userId]);
                });
            }

            if (!empty($cashbookId)) {
                $summaryQuery->where(['Transactions.cashbook_id' => $cashbookId]);
            }
            
            if (!empty($categoryId)) {
                $summaryQuery->where(['Transactions.category_id' => $categoryId]);
            }
            
            if (!empty($type) && $type !== 'both' && $type !== '') {
                $summaryQuery->where(['Transactions.type' => $type]);
            }

            $summary = $summaryQuery->first();

            $transactions[] = [
                'summary' => true,
                'cash_in' => $summary->cash_in ?? 0,
                'cash_out' => $summary->cash_out ?? 0,
                'net_balance' => ($summary->cash_in ?? 0) - ($summary->cash_out ?? 0),
                'total_transactions' => $summary->total_transactions ?? 0
            ];
            
        } elseif ($reportType === 'userwise') {
            $query = $transactionsTable->find()
                ->select([
                    'user_id' => 'Cashbooks.user_id',
                    'cash_in' => $transactionsTable->find()->func()->sum(
                        "CASE WHEN Transactions.type = 'cashin' THEN Transactions.amount ELSE 0 END"
                    ),
                    'cash_out' => $transactionsTable->find()->func()->sum(
                        "CASE WHEN Transactions.type = 'cashout' THEN Transactions.amount ELSE 0 END"
                    ),
                    'total_transactions' => $transactionsTable->find()->func()->count('Transactions.id')
                ])
                ->contain(['Cashbooks' => ['Users']])
                ->group(['Cashbooks.user_id'])
                ->where([
                    'Transactions.transaction_date >=' => $start,
                    'Transactions.transaction_date <=' => $end,
                    'Transactions.deleted_at IS NULL'
                ]);

            if ($userId && $userId !== 'all' && $userId !== '') {
                $query->where(['Cashbooks.user_id' => $userId]);
            }

            if (!empty($cashbookId)) {
                $query->where(['Transactions.cashbook_id' => $cashbookId]);
            }

            if (!empty($categoryId)) {
                $query->where(['Transactions.category_id' => $categoryId]);
            }

            if (!empty($type) && $type !== 'both' && $type !== '') {
                $query->where(['Transactions.type' => $type]);
            }

            $transactions = $query->toArray();

            foreach ($transactions as &$row) {
                $row->net_balance = ($row->cash_in ?? 0) - ($row->cash_out ?? 0);
            }
        }

        // -----------------------------
        // TOTALS
        // -----------------------------
        $cashIn = 0;
        $cashOut = 0;

        if ($reportType === 'transaction') {
            $cashInQuery = $transactionsTable->find()
                ->select(['total' => $transactionsTable->find()->func()->sum('amount')])
                ->where([
                    'Transactions.transaction_date >=' => $start,
                    'Transactions.transaction_date <=' => $end,
                    'Transactions.type' => 'cashin',
                    'Transactions.deleted_at IS NULL'
                ]);
                
            if ($userId && $userId !== 'all' && $userId !== '') {
                $cashInQuery->matching('Cashbooks', function ($q) use ($userId) {
                    return $q->where(['Cashbooks.user_id' => $userId]);
                });
            }
            if (!empty($cashbookId)) $cashInQuery->where(['Transactions.cashbook_id' => $cashbookId]);
            if (!empty($categoryId)) $cashInQuery->where(['Transactions.category_id' => $categoryId]);
            $cashIn = $cashInQuery->first()->total ?? 0;

            $cashOutQuery = $transactionsTable->find()
                ->select(['total' => $transactionsTable->find()->func()->sum('amount')])
                ->where([
                    'Transactions.transaction_date >=' => $start,
                    'Transactions.transaction_date <=' => $end,
                    'Transactions.type' => 'cashout',
                    'Transactions.deleted_at IS NULL'
                ]);
                
            if ($userId && $userId !== 'all' && $userId !== '') {
                $cashOutQuery->matching('Cashbooks', function ($q) use ($userId) {
                    return $q->where(['Cashbooks.user_id' => $userId]);
                });
            }
            if (!empty($cashbookId)) $cashOutQuery->where(['Transactions.cashbook_id' => $cashbookId]);
            if (!empty($categoryId)) $cashOutQuery->where(['Transactions.category_id' => $categoryId]);
            $cashOut = $cashOutQuery->first()->total ?? 0;

        } elseif ($reportType === 'summary') {
            $cashIn = $transactions[0]['cash_in'] ?? 0;
            $cashOut = $transactions[0]['cash_out'] ?? 0;
        } elseif ($reportType === 'userwise') {
            $cashIn = array_sum(array_column($transactions, 'cash_in'));
            $cashOut = array_sum(array_column($transactions, 'cash_out'));
        }

        $netBalance = $cashIn - $cashOut;
        $totalTransactions = count($transactions);

        // -----------------------------
        // RESPONSE
        // -----------------------------
        $response = [
            'success' => true,
            'report_type' => $reportType,
            'totals' => [
                'cash_in' => number_format($cashIn, 2),
                'cash_out' => number_format($cashOut, 2),
                'net_balance' => number_format($netBalance, 2),
                'total_transactions' => $totalTransactions
            ],
            'data' => $transactions
        ];

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($response));
    }

    public function export($format)
    {
        $this->request->allowMethod(['get']);
        $this->autoRender = false;

        if ($format !== 'csv') {
            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Only CSV export is enabled right now'
                ]));
        }

        $filters = $this->request->getQuery();

        $duration    = $filters['duration'] ?? 'this_month';
        $startDate   = $filters['start_date'] ?? null;
        $endDate     = $filters['end_date'] ?? null;
        $userId      = $filters['user_id'] ?? null;
        $type        = $filters['transaction_type'] ?? null;
        $cashbookId  = $filters['cashbook_id'] ?? null;
        $categoryId  = $filters['category_id'] ?? null;
        $reportType  = $filters['report_type'] ?? 'transaction';

        // Calculate start and end dates based on duration
        $now = FrozenTime::now();
        
        switch ($duration) {
            case 'today':
                $start = $now->startOfDay();
                $end = $now->endOfDay();
                break;
                
            case 'yesterday':
                $yesterday = $now->subDay();
                $start = $yesterday->startOfDay();
                $end = $yesterday->endOfDay();
                break;
                
            case 'this_month':
                $start = $now->startOfMonth();
                $end = $now->endOfMonth();
                break;
                
            case 'last_month':
                $lastMonth = $now->modify('first day of last month');
                $start = $lastMonth->startOfDay();
                
                $lastMonthEnd = $now->modify('last day of last month');
                $end = $lastMonthEnd->endOfDay();
                break;
                
            case 'custom':
            if (!$startDate && !$endDate) {
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Please select at least one date'
                    ]));
            }
            
            // If only start date is provided, use it for both
            if ($startDate && !$endDate) {
                $start = FrozenTime::parse($startDate)->startOfDay();
                $end = FrozenTime::parse($startDate)->endOfDay();
            }
            // If only end date is provided, use it for both
            else if (!$startDate && $endDate) {
                $start = FrozenTime::parse($endDate)->startOfDay();
                $end = FrozenTime::parse($endDate)->endOfDay();
            }
            // If both dates are provided, use the range
            else {
                $start = FrozenTime::parse($startDate)->startOfDay();
                $end = FrozenTime::parse($endDate)->endOfDay();
            }
            break;
            
        default:
            // Default to this month
            $start = $now->startOfMonth();
            $end = $now->endOfMonth();
            break;
    }

        $transactionsTable = TableRegistry::getTableLocator()->get('Transactions');

        $filename = $reportType . '_report_' . date('Ymd_His') . '.csv';
        $this->response = $this->response->withType('csv')->withDownload($filename);
        $output = fopen('php://output', 'w');

        // -----------------------------------
        // REPORT TYPE LOGIC
        // -----------------------------------
        if ($reportType === 'transaction') {
            $query = $transactionsTable->find()
                ->contain(['Cashbooks' => ['Users'], 'Categories'])
                ->where([
                    'Transactions.transaction_date >=' => $start,
                    'Transactions.transaction_date <=' => $end,
                    'Transactions.deleted_at IS NULL'
                ])
                ->order(['Transactions.transaction_date' => 'DESC']);

            if (!empty($type) && $type !== 'both' && $type !== '') {
                $query->where(['Transactions.type' => $type]);
            }

            if (!empty($cashbookId)) {
                $query->where(['Transactions.cashbook_id' => $cashbookId]);
            }

            if (!empty($categoryId)) {
                $query->where(['Transactions.category_id' => $categoryId]);
            }

            if ($userId && $userId !== 'all' && $userId !== '') {
                $query->matching('Cashbooks', function ($q) use ($userId) {
                    return $q->where(['Cashbooks.user_id' => $userId]);
                });
            }

            $transactions = $query->toArray();

            // CALCULATE TOTALS
            $cashIn = $cashOut = 0;
            foreach ($transactions as $t) {
                if ($t->type === 'cashin') $cashIn += $t->amount;
                if ($t->type === 'cashout') $cashOut += $t->amount;
            }
            $netBalance = $cashIn - $cashOut;
            $totalRecords = count($transactions);

            // SUMMARY SECTION
            fputcsv($output, ['Cash In', number_format($cashIn, 2)]);
            fputcsv($output, ['Cash Out', number_format($cashOut, 2)]);
            fputcsv($output, ['Net Balance', number_format($netBalance, 2)]);
            fputcsv($output, ['Total Records', $totalRecords]);
            fputcsv($output, []);

            // CSV HEADERS
            fputcsv($output, ['Date', 'User', 'Cashbook', 'Type', 'Category', 'Amount']);

            // CSV ROWS
            foreach ($transactions as $t) {
                fputcsv($output, [
                    $t->transaction_date ? '="' . $t->transaction_date->format('Y-m-d') . '"' : '',
                    $t->cashbook && $t->cashbook->user ? $t->cashbook->user->name : '',
                    $t->cashbook ? $t->cashbook->name : '',
                    $t->type,
                    $t->category ? $t->category->name : '',
                    number_format((float)$t->amount, 2)
                ]);
            }

        } elseif ($reportType === 'summary') {
            // SUMMARY REPORT
            $summaryQuery = $transactionsTable->find()
                ->select([
                    'cash_in' => $transactionsTable->find()->func()->sum(
                        "CASE WHEN Transactions.type = 'cashin' THEN Transactions.amount ELSE 0 END"
                    ),
                    'cash_out' => $transactionsTable->find()->func()->sum(
                        "CASE WHEN Transactions.type = 'cashout' THEN Transactions.amount ELSE 0 END"
                    ),
                    'total_transactions' => $transactionsTable->find()->func()->count('Transactions.id')
                ])
                ->where([
                    'Transactions.transaction_date >=' => $start,
                    'Transactions.transaction_date <=' => $end,
                    'Transactions.deleted_at IS NULL'
                ]);

            if ($userId && $userId !== 'all' && $userId !== '') {
                $summaryQuery->matching('Cashbooks', function ($q) use ($userId) {
                    return $q->where(['Cashbooks.user_id' => $userId]);
                });
            }

            if (!empty($cashbookId)) $summaryQuery->where(['Transactions.cashbook_id' => $cashbookId]);
            if (!empty($categoryId)) $summaryQuery->where(['Transactions.category_id' => $categoryId]);
            if (!empty($type) && $type !== 'both' && $type !== '') $summaryQuery->where(['Transactions.type' => $type]);

            $summary = $summaryQuery->first();

            $cashIn = $summary->cash_in ?? 0;
            $cashOut = $summary->cash_out ?? 0;
            $netBalance = $cashIn - $cashOut;
            $totalRecords = $summary->total_transactions ?? 0;

            // CSV TOP SUMMARY
            fputcsv($output, ['Cash In', number_format($cashIn, 2)]);
            fputcsv($output, ['Cash Out', number_format($cashOut, 2)]);
            fputcsv($output, ['Net Balance', number_format($netBalance, 2)]);
            fputcsv($output, ['Total Records', $totalRecords]);
            fputcsv($output, []);

            // CSV TABLE
            fputcsv($output, ['Report Type', 'Cash In', 'Cash Out', 'Net Balance', 'Total Records']);
            fputcsv($output, ['Summary Report', number_format($cashIn, 2), number_format($cashOut, 2), number_format($netBalance, 2), $totalRecords]);

        } elseif ($reportType === 'userwise') {
            // USER-WISE REPORT
            $query = $transactionsTable->find()
                ->select([
                    'user_id' => 'Cashbooks.user_id',
                    'user_name' => 'Users.username', 
                    'cash_in' => $transactionsTable->find()->func()->sum(
                        "CASE WHEN Transactions.type = 'cashin' THEN Transactions.amount ELSE 0 END"
                    ),
                    'cash_out' => $transactionsTable->find()->func()->sum(
                        "CASE WHEN Transactions.type = 'cashout' THEN Transactions.amount ELSE 0 END"
                    ),
                    'total_transactions' => $transactionsTable->find()->func()->count('Transactions.id')
                ])
                ->join([
                    'table' => 'cashbooks',
                    'alias' => 'Cashbooks',
                    'type' => 'INNER',
                    'conditions' => 'Transactions.cashbook_id = Cashbooks.id'
                ])
                ->join([
                    'table' => 'users',
                    'alias' => 'Users',
                    'type' => 'INNER',
                    'conditions' => 'Cashbooks.user_id = Users.id'
                ])
                ->group(['Cashbooks.user_id'])
                ->where([
                    'Transactions.transaction_date >=' => $start,
                    'Transactions.transaction_date <=' => $end,
                    'Transactions.deleted_at IS NULL'
                ]);

            if ($userId && $userId !== 'all' && $userId !== '') {
                $query->where(['Cashbooks.user_id' => $userId]);
            }

            if (!empty($cashbookId)) $query->where(['Transactions.cashbook_id' => $cashbookId]);
            if (!empty($categoryId)) $query->where(['Transactions.category_id' => $categoryId]);
            if (!empty($type) && $type !== 'both' && $type !== '') $query->where(['Transactions.type' => $type]);

            $userwise = $query->toArray();

            // TOTALS
            $cashIn = array_sum(array_column($userwise, 'cash_in'));
            $cashOut = array_sum(array_column($userwise, 'cash_out'));
            $netBalance = $cashIn - $cashOut;
            $totalRecords = count($userwise);

            // CSV TOP SUMMARY
            fputcsv($output, ['Cash In', number_format($cashIn, 2)]);
            fputcsv($output, ['Cash Out', number_format($cashOut, 2)]);
            fputcsv($output, ['Net Balance', number_format($netBalance, 2)]);
            fputcsv($output, ['Total Records', $totalRecords]);
            fputcsv($output, []);

            // CSV HEADERS
            fputcsv($output, ['User', 'Cash In', 'Cash Out', 'Net Balance', 'Total Transactions']);

            foreach ($userwise as $row) {
                $userName = $row->user_name ?? 'N/A'; 
                fputcsv($output, [
                    $userName,
                    number_format($row->cash_in, 2),
                    number_format($row->cash_out, 2),
                    number_format($row->cash_in - $row->cash_out, 2),
                    $row->total_transactions
                ]);
            }
        }
        fclose($output);
        return $this->response;
    }
}