<?php
namespace App\Controller\Admin;

use Cake\I18n\FrozenTime;
use Cake\ORM\TableRegistry;
use App\Controller\AppController;

class DashboardController extends AppController
{
    public function index()
    {
        $usersTable = TableRegistry::getTableLocator()->get('Users');
        $cashbooksTable = TableRegistry::getTableLocator()->get('Cashbooks');
        $transactionsTable = TableRegistry::getTableLocator()->get('Transactions');

        $totalUsers = $usersTable->find()->count();
        $activeUsers = $usersTable->find()
            ->where(['Users.status' => 'active'])
            ->count();

        $totalCashbooks = $cashbooksTable->find()->count();
        $totalTransactions = $transactionsTable->find()
            ->where(['deleted_at IS NULL'])
            ->count();

        $cashIn = $transactionsTable->find()
            ->select(['total' => $transactionsTable->find()->func()->sum('amount')])
            ->where(['type' => 'cashin', 'deleted_at IS NULL'])
            ->first()
            ->total ?? 0;

        $cashOut = $transactionsTable->find()
            ->select(['total' => $transactionsTable->find()->func()->sum('amount')])
            ->where(['type' => 'cashout', 'deleted_at IS NULL'])
            ->first()
            ->total ?? 0;

        $netBalance = $cashIn - $cashOut;

        $this->set(compact(
            'totalUsers',
            'activeUsers',
            'totalCashbooks',
            'totalTransactions',
            'cashIn',
            'cashOut',
            'netBalance'
        ));
    }

    public function filterStats()
    {
        $this->request->allowMethod(['get']);
        $this->autoRender = false;

        $startDate = $this->request->getQuery('start_date');
        $endDate   = $this->request->getQuery('end_date');

        $usersTable        = TableRegistry::getTableLocator()->get('Users');
        $cashbooksTable    = TableRegistry::getTableLocator()->get('Cashbooks');
        $transactionsTable = TableRegistry::getTableLocator()->get('Transactions');

        $createdConditions = [];
        $transactionConditions = [];

        
        if ($startDate || $endDate) {

            if ($startDate && !$endDate) {
                $endDate = $startDate;
            }

            if ($endDate && !$startDate) {
                $startDate = $endDate;
            }

            $start = FrozenTime::parse($startDate)->startOfDay();
            $end   = FrozenTime::parse($endDate)->endOfDay();

            $createdConditions = [
                'created >=' => $start,
                'created <=' => $end
            ];

            $transactionConditions = [
                'transaction_date >=' => $start,
                'transaction_date <=' => $end
            ];
        }

        // USERS
        $totalUsers = $usersTable->find()
            ->where($createdConditions)
            ->count();

        $activeUsers = $usersTable->find()
            ->where(array_merge($createdConditions, ['status' => 'active']))
            ->count();

        // CASHBOOKS
        $totalCashbooks = $cashbooksTable->find()
            ->where($createdConditions)
            ->count();

        // TRANSACTIONS
        $totalTransactions = $transactionsTable->find()
            ->where(array_merge($transactionConditions, ['deleted_at IS NULL']))  
            ->count();

        $cashIn = $transactionsTable->find()
            ->select(['total' => $transactionsTable->find()->func()->sum('amount')])
            ->where(array_merge($transactionConditions, ['type' => 'cashin', 'deleted_at IS NULL']))  
            ->first()
            ->total ?? 0;

        $cashOut = $transactionsTable->find()
            ->select(['total' => $transactionsTable->find()->func()->sum('amount')])
            ->where(array_merge($transactionConditions, ['type' => 'cashout', 'deleted_at IS NULL']))
            ->first()
            ->total ?? 0;

        $response = [
            'success' => true,
            'totalUsers' => $totalUsers,
            'activeUsers' => $activeUsers,
            'totalCashbooks' => $totalCashbooks,
            'totalTransactions' => $totalTransactions,
            'cashIn' => number_format($cashIn, 2),
            'cashOut' => number_format($cashOut, 2),
            'netBalance' => number_format($cashIn - $cashOut, 2),
        ];

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($response));
    }

    // All the chart data methods would go here
    public function dailyTransactionChart()
    {
        $this->request->allowMethod(['get']);
        $this->autoRender = false;

        $Transactions = TableRegistry::getTableLocator()->get('Transactions');

        $startDate = $this->request->getQuery('start_date');
        $endDate   = $this->request->getQuery('end_date');

        $conditions = [];

        // Use transaction_date instead of created
        if (!empty($startDate) && !empty($endDate)) {
            $conditions['DATE(Transactions.transaction_date) >='] = $startDate;
            $conditions['DATE(Transactions.transaction_date) <='] = $endDate;
        }

        $query = $Transactions->find()
            ->select([
                'date'  => 'DATE(Transactions.transaction_date)',
                'count' => 'COUNT(Transactions.id)'
            ])
            ->where(array_merge($conditions, ['deleted_at IS NULL']))
            ->group(['DATE(Transactions.transaction_date)'])
            ->order(['DATE(Transactions.transaction_date)' => 'ASC']);

        $dates  = [];
        $counts = [];

        foreach ($query as $row) {
            $dates[]  = $row->date;
            $counts[] = (int)$row->count;
        }

        echo json_encode([
            'dates'  => $dates,
            'counts' => $counts
        ]);
    }

    // Cash in and cash out
    public function cashflowChart()
    {
        $this->request->allowMethod(['get']);
        $this->autoRender = false;

        $Transactions = TableRegistry::getTableLocator()->get('Transactions');

        $startDate = $this->request->getQuery('start_date');
        $endDate   = $this->request->getQuery('end_date');

        $conditions = [];

        if ($startDate || $endDate) {

            if ($startDate && !$endDate) {
                $endDate = $startDate;
            }

            if ($endDate && !$startDate) {
                $startDate = $endDate;
            }

            $start = FrozenTime::parse($startDate)->startOfDay();
            $end   = FrozenTime::parse($endDate)->endOfDay();

            $conditions = [
                'Transactions.transaction_date >=' => $start,
                'Transactions.transaction_date <=' => $end
            ];
        }

        $query = $Transactions->find()
            ->select([
                'date'    => 'DATE(Transactions.transaction_date)',
                'cash_in' => 'SUM(CASE WHEN type = "cashin" THEN amount ELSE 0 END)',
                'cash_out'=> 'SUM(CASE WHEN type = "cashout" THEN amount ELSE 0 END)'
            ])
            ->where(array_merge($conditions, ['deleted_at IS NULL']))
            ->group(['DATE(Transactions.transaction_date)'])
            ->order(['DATE(Transactions.transaction_date)' => 'ASC']);

        $dates    = [];
        $cashIn   = [];
        $cashOut  = [];

        foreach ($query as $row) {
            $dates[]   = $row->date;
            $cashIn[]  = (float)$row->cash_in;
            $cashOut[] = (float)$row->cash_out;
        }

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode([
                'dates'    => $dates,
                'cash_in'  => $cashIn,
                'cash_out' => $cashOut
            ]));
        }

    public function categoryUsageChart()
    {
        $this->request->allowMethod(['get']);
        $this->autoRender = false;

        $startDate = $this->request->getQuery('start_date');
        $endDate   = $this->request->getQuery('end_date');

        $conditions = [];

        if ($startDate || $endDate) {

            if ($startDate && !$endDate) {
                $endDate = $startDate;
            }

            if ($endDate && !$startDate) {
                $startDate = $endDate;
            }

            $start = FrozenTime::parse($startDate)->startOfDay();
            $end   = FrozenTime::parse($endDate)->endOfDay();

            $conditions = [
                'Transactions.transaction_date >=' => $start,
                'Transactions.transaction_date <=' => $end
            ];
        }

        $Transactions = TableRegistry::getTableLocator()->get('Transactions');

        $query = $Transactions->find()
            ->select([
                'category_name' => 'COALESCE(Categories.name, "Uncategorized")',
                'total' => 'COUNT(Transactions.id)'
            ])
            ->leftJoin(
                ['Categories' => 'categories'],
                ['Categories.id = Transactions.category_id']
            )
            ->where(array_merge($conditions, ['deleted_at IS NULL']))
            ->group(['Transactions.category_id', 'Categories.name'])
            ->order(['total' => 'DESC']);

        $data = [];

        foreach ($query as $row) {
            $data[] = [
                'name'  => $row->category_name,
                'value' => (int)$row->total
            ];
        }

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode([
                'data' => $data
            ]));
    }
}
