<?php
declare(strict_types=1);

namespace App\Controller;
use App\Service\BalanceCalculator;
use App\Service\ImportService;
use App\Service\ExportService;

use Cake\Log\Log;

/**
 * Transactions Controller
 *
 * @property \App\Model\Table\TransactionsTable $Transactions
 */
class TransactionsController extends AppController
{
    private $balanceCalculator;
    private $importService; 
    private $exportService;

    public function initialize(): void
    {
        parent::initialize();
        $this->balanceCalculator = new BalanceCalculator();
        $this->importService = new ImportService();
        $this->exportService = new ExportService();
    }
    
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */

    public function index()
    {
        $userId = $this->Authentication->getIdentity()->id;

        $accessibleCashbooks = $this->getAvailableCashbooks();
        
        $cashbooks = [];
        foreach ($accessibleCashbooks as $cashbook) {
            $cashbooks[$cashbook->id] = $cashbook->name . 
                ($cashbook->user_id == $userId ? ' (Owner)' : ' (Member)');
        }

        $hasOwnedCashbooks = false;
        if (!empty($accessibleCashbooks)) {
            foreach ($accessibleCashbooks as $cashbook) {
                if ($cashbook->user_id == $userId) {
                    $hasOwnedCashbooks = true;
                    break;
                }
            }
        }

        // FIRST: Get decoded cashbook ID from request
        $cashbookId = $this->getDecodedCashbookIdFromRequest();

        // If cashbook ID is provided, validate it
        if ($cashbookId) {
            if (!$this->canAccessCashbook((int)$cashbookId)) {
                $this->Flash->error('You do not have access to this cashbook.');
                $cashbookId = null;
            } else {
                // Check if cashbook is archived
                try {
                    $cashbook = $this->fetchTable('Cashbooks')->get($cashbookId);
                    if ($cashbook->is_archived) {
                        $this->Flash->error('This cashbook is archived and cannot be accessed.');
                        $cashbookId = null;
                    }
                } catch (\Exception $e) {
                    // Cashbook not found
                    $this->Flash->error('Cashbook not found.');
                    $cashbookId = null;
                }
            }
        }

        // If no valid cashbook ID, try to find a default one
        if (!$cashbookId) {
            $defaultCashbook = $this->fetchTable('Cashbooks')
                ->find()
                ->where([
                    'user_id' => $userId,
                    'is_archived' => 0
                ])
                ->first();

            if ($defaultCashbook && $this->canAccessCashbook($defaultCashbook->id)) {
                $cashbookId = $defaultCashbook->id;
            } else {
                // If no owned cashbook, try to find any accessible cashbook
                if (!empty($accessibleCashbooks)) {
                    $cashbookId = $accessibleCashbooks[0]->id;
                }
            }
        }

        // THEN: Generate encoded version for the view (only if we have a cashbookId)
        $encodedCashbookId = $cashbookId ? $this->encodeCashbookId($cashbookId) : null;

        // If no cashbook ID or empty cashbooks, show empty state
        if (!$cashbookId || empty($cashbooks)) {
            $this->set([
                'cashbooks' => $cashbooks,
                'transactions' => [], 
                'cashbookId' => null,
                'encodedCashbookId' => null,
                'categories' => [],
                'totalCashIn' => 0,
                'totalCashOut' => 0,
                'netBalance' => 0,
                'currentCashbookName' => null,
                'userPermissions' => [],
                'hasNoCashbook' => true,
                'hasOwnedCashbooks' => $hasOwnedCashbooks
            ]);
            
            if (empty($cashbooks)) {
                $this->set('notification', [
                    'type' => 'error',
                    'message' => 'You have no cashbooks. Create one or wait for an invitation.'
                ]);
            }
            
            return;
        }

        // Final permission check
        if (!$this->canAccessCashbook((int)$cashbookId)) {
            $this->Flash->error('You do not have permission to view this cashbook.');
            return $this->redirect(['action' => 'index']);
        }

        $isAjax = $this->request->is('ajax') && $this->request->getQuery('ajax') == 1;

        $filters = [
            'types' => $this->request->getQuery('type'),
            'categories' => $this->request->getQuery('category'),
            'search' => $this->request->getQuery('search'),
            'duration' => $this->request->getQuery('duration'),
            'startDate' => $this->request->getQuery('start_date'),
            'endDate' => $this->request->getQuery('end_date'),
            'amount_operator' => $this->request->getQuery('amount_operator'),
            'amount_value' => $this->request->getQuery('amount_value')
        ];

        // Ensure search is a string
        if ($filters['search'] !== null && !is_string($filters['search'])) {
            $filters['search'] = (string)$filters['search'];
        }

        if (!empty($filters['amount_value']) && is_numeric($filters['amount_value'])) {
            $filters['amount_value'] = (float)$filters['amount_value'];
        }

        // Build filtered query using table method
        $query = $this->Transactions->buildFilteredQuery((int)$cashbookId, $filters);

        // For AJAX requests, return JSON with pagination info
        if ($isAjax) {
            $limit = (int)$this->request->getQuery('limit', 50);
            $page = (int)$this->request->getQuery('page', 1);
            
            // Clone for counting
            $countQuery = clone $query;
            $total = $countQuery->count();
            
            // Apply pagination WITH all associations
            $paginatedTransactions = $query
                ->contain(['Categories', 'CreatedByUser', 'ModifiedByUser'])
                ->limit($limit)
                ->page($page)
                ->all();

            // ==================== SUMMARY CALCULATIONS FOR AJAX ====================
            $summary = $this->Transactions->getSummaryTotals((int)$cashbookId, $filters);
            $totalCashIn = $summary['cashIn'];
            $totalCashOut = $summary['cashOut'];
            
            // Determine if a date filter is active
            $hasDateFilter = !empty($filters['duration']) && $filters['duration'] !== 'all';
            
            // Calculate opening balance if date filter is active
            $openingBalance = 0;
            $netBalance = 0;
            
            if ($hasDateFilter) {
                $openingBalance = $this->Transactions->getOpeningBalance((int)$cashbookId, $filters);
                
                $lastTransaction = $this->Transactions->getLastTransactionInFilter((int)$cashbookId, $filters);
                $netBalance = $lastTransaction ? $lastTransaction->balance : $openingBalance;
            } else {
                $netBalance = $summary['netBalance'];
            }
            
            // Get categories for filter dropdown
            $categories = $this->fetchTable('Categories')
                ->find()
                ->order(['type' => 'ASC', 'name' => 'ASC'])
                ->toArray();

            // Get current user's permissions
            $userPermissions = $this->getCurrentPermissions((int)$cashbookId);

            $currentCashbookName = isset($cashbookId) && isset($cashbooks[$cashbookId]) 
                ? $cashbooks[$cashbookId] 
                : null;
            
            $pagination = [
                'currentPage' => $page,
                'totalPages' => ceil($total / $limit),
                'totalRecords' => $total,
                'limit' => $limit,
                'hasPrev' => $page > 1,
                'hasNext' => $page < ceil($total / $limit)
            ];
            
            // Format transactions for JSON with creator and modifier info
            $formattedTransactions = [];
            foreach ($paginatedTransactions as $t) {
                $formattedTransactions[] = [
                    'id' => $t->id,
                    'amount' => $t->amount,
                    'remarks' => $t->remarks,
                    'transaction_date' => $t->transaction_date instanceof \DateTime ? $t->transaction_date->format('Y-m-d') : $t->transaction_date,
                    'transaction_time' => $t->transaction_time ? ($t->transaction_time instanceof \DateTime ? $t->transaction_time->format('H:i:s') : $t->transaction_time) : null,
                    'type' => $t->type,
                    'category_id' => $t->category_id,
                    'balance' => $t->balance,
                    'category' => $t->category ? [
                        'id' => $t->category->id,
                        'name' => $t->category->name
                    ] : null,
                    'created' => $t->created ? $t->created->format('Y-m-d H:i:s') : null,
                    'modified' => $t->modified ? $t->modified->format('Y-m-d H:i:s') : null,
                    'created_by' => $t->created_by_user ? [
                        'id' => $t->created_by_user->id,
                        'username' => $t->created_by_user->username,
                        'email' => $t->created_by_user->email
                    ] : null,
                    'modified_by' => $t->modified_by_user ? [
                        'id' => $t->modified_by_user->id,
                        'username' => $t->modified_by_user->username,
                        'email' => $t->modified_by_user->email
                    ] : null
                ];
            }
            
            $this->setResponse($this->response->withType('application/json'));
            return $this->response->withStringBody(json_encode([
                'success' => true,
                'transactions' => $formattedTransactions,
                'pagination' => $pagination,
                'totalCashIn' => $totalCashIn,
                'totalCashOut' => $totalCashOut,
                'netBalance' => $netBalance,
                'openingBalance' => $openingBalance,
                'hasDateFilter' => $hasDateFilter
            ]));
        }

        // For non-AJAX requests, proceed with normal pagination and view rendering
        $transactions = $this->paginate(
            $query->contain(['Categories', 'CreatedByUser', 'ModifiedByUser']),
            ['limit' => 5]
        );

        // ==================== SUMMARY CALCULATIONS ====================
        $summary = $this->Transactions->getSummaryTotals((int)$cashbookId, $filters);
        $totalCashIn = $summary['cashIn'];
        $totalCashOut = $summary['cashOut'];
        $netBalance = $summary['netBalance'];

        // Get all categories for filter dropdown
        $categories = $this->fetchTable('Categories')
            ->find()
            ->order(['type' => 'ASC', 'name' => 'ASC'])
            ->toArray();

        // Get current user's permissions for UI adaptation
        $userPermissions = $this->getCurrentPermissions((int)$cashbookId);

        $currentCashbookName = isset($cashbookId) && isset($cashbooks[$cashbookId]) 
            ? $cashbooks[$cashbookId] 
            : null;

        $currentCashbook = null;
        if ($cashbookId) {
            $currentCashbook = $this->fetchTable('Cashbooks')->get($cashbookId);
        }
        
        $this->set(compact(
            'cashbooks',
            'transactions',
            'cashbookId',
            'encodedCashbookId',
            'categories',
            'userPermissions',
            'currentCashbookName',
            'totalCashIn',
            'totalCashOut',
            'netBalance',
            'hasOwnedCashbooks',
            'currentCashbook'
        ));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */

    public function ajaxAdd()
    {
        $this->request->allowMethod(['post']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');

        $Transactions = $this->fetchTable('Transactions');
        $data = $this->request->getData();

        // ================= PERMISSION CHECK =================
        if (empty($data['cashbook_id'])) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Cashbook missing'
            ]));
        }

        $cashbookId = $this->decodeCashbookId($data['cashbook_id']);
        if (!$cashbookId) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Invalid cashbook reference'
            ]));
        }
        
        // Check if user has access to this cashbook
        if (!$this->canAccessCashbook($cashbookId)) {
            $cashbook = $this->fetchTable('Cashbooks')->find()
                ->where(['id' => $cashbookId])
                ->first();
            
            if ($cashbook && $cashbook->is_archived) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Cannot add transactions to an archived cashbook'
                ]));
            }
            
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'You do not have access to this cashbook'
            ]));
        }

        // Check if user has permission to add transactions
        if (!$this->canPerformAction($cashbookId, 'add')) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'You do not have permission to add transactions'
            ]));
        }
        // ================= END PERMISSION CHECK =================

        $transactionTime = null;
        if (!empty($data['transaction_time'])) {
            $transactionTime = $data['transaction_time'];
        } else {
            $transactionTime = date('H:i:s');
        }

        $transaction = $Transactions->newEmptyEntity();
        $transaction = $Transactions->patchEntity($transaction, [
            'cashbook_id'      => $data['cashbook_id'],
            'amount'           => (float)$data['amount'],
            'remarks'          => $data['remarks'],
            'transaction_date' => $data['transaction_date'],
            'transaction_time' => $transactionTime,
            'type'             => $data['type'],
            'category_id'      => $data['category_id'] ?? null,
            'created_by'       => $this->Authentication->getIdentity()->get('id'),
        ]);

        // ================= NEGATIVE BALANCE CHECKING =================
        $projectedBalance = $this->balanceCalculator->getProjectedBalance(
            (int)$data['cashbook_id'],
            $transaction->type,
            (float)$transaction->amount,
            null  
        );

        // Calculate current balance (projected balance minus this transaction's effect)
        $currentBalance = $projectedBalance;
        if ($transaction->type === 'cashin') {
            $currentBalance = $projectedBalance - (float)$transaction->amount;
        } else {
            $currentBalance = $projectedBalance + (float)$transaction->amount;
        }

        // Determine if warning should be shown
        if ($transaction->type === 'cashin' && $currentBalance < 0) {
            $negativeBalanceWarning = false;
        } else {
            $negativeBalanceWarning = $projectedBalance < 0;
        }

        if (!empty($data['preview_only']) && $data['preview_only'] == true) {
            $response = [
                'success' => true,
                'warning' => $negativeBalanceWarning,
                'warning_message' => $negativeBalanceWarning
                    ? 'This transaction will result in a negative balance.'
                    : null
            ];
            
            return $this->response->withStringBody(json_encode($response));
        }

        if ($Transactions->save($transaction)) {
            $this->recalculateBalanceInternal((int)$data['cashbook_id']);
            return $this->response->withStringBody(json_encode([
                'success' => true,
                'message' => 'Transaction saved successfully'
            ]));
        }

        return $this->response->withStringBody(json_encode([
            'success' => false,
            'message' => 'Save failed'
        ]));
    }

    /**
     * Edit method
     *
     * @param string|null $id Transaction id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function ajaxEdit($id)
    {
        $this->request->allowMethod(['post']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');

        $Transactions = $this->fetchTable('Transactions');
        $data = $this->request->getData();

        $cashbookId = $this->decodeCashbookId($data['cashbook_id'] ?? '');
        if (!$cashbookId) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Invalid cashbook reference'
            ]));
        }

        // Check if user has permission to add transactions
        if (!$this->canPerformAction($cashbookId, 'edit')) {
            $cashbook = $this->fetchTable('Cashbooks')->find()
                ->where(['id' => $cashbookId])
                ->first();
            
            if ($cashbook && $cashbook->is_archived) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Cannot edit transactions in an archived cashbook'
                ]));
            }
            
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'You do not have permission to edit transactions'
            ]));
        }

        try {
            $transaction = $Transactions->get($id);

            // Handle time - if not provided, keep existing time or use current
            $transactionTime = null;
            if (isset($data['transaction_time'])) {
                $transactionTime = $data['transaction_time'];
            } else {
                // Keep existing time if not provided in edit
                $transactionTime = $transaction->transaction_time;
            }

            $transaction = $Transactions->patchEntity($transaction, [
                'amount'           => (float)$data['amount'],
                'remarks'          => $data['remarks'],
                'transaction_date' => $data['transaction_date'],
                'transaction_time' => $transactionTime, // ADD THIS LINE
                'type'             => $data['type'],
                'category_id'      => $data['category_id'] ?? null,
                'modified_by'      => $this->Authentication->getIdentity()->get('id'),
            ]);

            // ================= NEGATIVE BALANCE CHECKING =================
            $projectedBalance = $this->balanceCalculator->getProjectedBalance(
                (int)$data['cashbook_id'],
                $transaction->type,
                (float)$transaction->amount,
                null  
            );

            // Calculate current balance (projected balance minus this transaction's effect)
            $currentBalance = $projectedBalance;
            if ($transaction->type === 'cashin') {
                $currentBalance = $projectedBalance - (float)$transaction->amount;
            } else {
                $currentBalance = $projectedBalance + (float)$transaction->amount;
            }

            // Determine if warning should be shown
            if ($transaction->type === 'cashin' && $currentBalance < 0) {
                $negativeBalanceWarning = false;
            } else {
                $negativeBalanceWarning = $projectedBalance < 0;
            }

            if (!empty($data['preview_only']) && $data['preview_only'] == true) {
                $response = [
                    'success' => true,
                    'warning' => $negativeBalanceWarning,
                    'warning_message' => $negativeBalanceWarning
                        ? 'This transaction will result in a negative balance.'
                        : null
                ];
                
                return $this->response->withStringBody(json_encode($response));
            }

            if (!$negativeBalanceWarning || (!empty($data['confirmed']) && $data['confirmed'] == true)) {
                $Transactions->saveOrFail($transaction);
                
                $this->forceFullRecalculation($transaction->cashbook_id);
                
                return $this->response->withStringBody(json_encode([
                    'success' => true,
                    'message' => 'Transaction updated successfully'
                ]));
            } else {
                return $this->response->withStringBody(json_encode([
                    'success' => true,
                    'warning' => true,
                    'warning_message' => 'This transaction will result in a negative balance.'
                ]));
            }

        } catch (\Exception $e) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Update failed: ' . $e->getMessage()
            ]));
        }
    }

    /**
     * Delete method
     *
     * @param string|null $id Transaction id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function ajaxDelete($id)
    {
        $this->request->allowMethod(['post', 'delete']);
        $this->autoRender = false;
        
        $this->response = $this->response->withType('application/json');
        
        $Transactions = $this->fetchTable('Transactions');
        $data = $this->request->getData();
        
        if (empty($data['cashbook_id'])) {
            try {
                $transaction = $Transactions->get($id);
                $cashbookId = $transaction->cashbook_id;
            } catch (\Exception $e) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Transaction not found'
                ]));
            }
        } else {
            $cashbookId = $this->decodeCashbookId($data['cashbook_id']);
            if (!$cashbookId) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Invalid cashbook reference'
                ]));
            }
        }
        
        // Check permission FIRST before doing anything
        if (!$this->canAccessCashbook($cashbookId)) {
            // Check if cashbook is archived
            $cashbook = $this->fetchTable('Cashbooks')->find()
                ->where(['id' => $cashbookId])
                ->first();
            
            if ($cashbook && $cashbook->is_archived) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Cannot delete transactions from an archived cashbook'
                ]));
            }
            
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'You do not have access to this cashbook'
            ]));
        }
        
        if (!$this->canPerformAction($cashbookId, 'delete')) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'You do not have permission to delete transactions'
            ]));
        }

        try {
            $transaction = $Transactions->get($id);
            
            if ($transaction->cashbook_id != $cashbookId) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Transaction does not belong to this cashbook'
                ]));
            }
            
            // PERMANENT DELETE - remove from database completely
            if ($Transactions->delete($transaction)) {
                
                $this->forceFullRecalculation($cashbookId);
                return $this->response->withStringBody(json_encode([
                    'success' => true,
                    'message' => 'Transaction deleted permanently'
                ]));
            }

            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Delete failed'
            ]));

        } catch (\Exception $e) {
            // Log the error for debugging
            error_log("ajaxDelete error: " . $e->getMessage());
            
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Delete failed: ' . $e->getMessage()
            ]));
        }
    }

    /**
    * Bulk delete transactions - PERMANENT DELETE
    *
    * @return \Cake\Http\Response|null
    */
    public function ajaxBulkDelete()
    {
        $this->request->allowMethod(['post']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');
        
        // Get data from request
        $data = $this->request->getData();
        $transactionIds = $data['transaction_ids'] ?? [];
        $cashbookId = isset($data['cashbook_id']) ? $this->decodeCashbookId($data['cashbook_id']) : null;
        if ($cashbookId === null && isset($data['cashbook_id'])) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Invalid cashbook reference'
            ]));
        }
        
        // Validate input
        if (empty($transactionIds) || !is_array($transactionIds)) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'No transactions selected'
            ]));
        }
        
        if (!$cashbookId) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Cashbook ID missing'
            ]));
        }
        
        // ================= PERMISSION CHECK =================
        if (!$this->canAccessCashbook($cashbookId)) {
            // Check if cashbook is archived
            $cashbook = $this->fetchTable('Cashbooks')->find()
                ->where(['id' => $cashbookId])
                ->first();
            
            if ($cashbook && $cashbook->is_archived) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Cannot delete transactions from an archived cashbook'
                ]));
            }
            
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'You do not have access to this cashbook'
            ]));
        }
        
        if (!$this->canPerformAction($cashbookId, 'delete')) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'You do not have permission to delete transactions'
            ]));
        }
        // ================= END PERMISSION CHECK =================
        
        $Transactions = $this->fetchTable('Transactions');
        $deletedCount = 0;
        $failedIds = [];
        
        // Begin transaction for atomic operation
        $connection = $Transactions->getConnection();
        $connection->begin();
        
        try {
            foreach ($transactionIds as $id) {
                $transaction = $Transactions->get($id);
                
                if ($transaction->cashbook_id != $cashbookId) {
                    $failedIds[] = $id;
                    continue;
                }
                
                // PERMANENT DELETE - remove from database completely
                if ($Transactions->delete($transaction)) {
                    $deletedCount++;
                } else {
                    $failedIds[] = $id;
                }
            }
            
            $connection->commit();
            
            // Recalculate balances if any transactions were deleted
            if ($deletedCount > 0) {
                $this->forceFullRecalculation($cashbookId);
            }
            
            $message = "Successfully deleted {$deletedCount} transaction(s) permanently";
            if (!empty($failedIds)) {
                $message .= ". Failed to delete: " . implode(', ', $failedIds);
            }
            
            return $this->response->withStringBody(json_encode([
                'success' => true,
                'deleted_count' => $deletedCount,
                'failed_ids' => $failedIds,
                'message' => $message
            ]));
            
        } catch (\Exception $e) {
            $connection->rollback();
            
            // Log the error
            Log::error("Bulk delete error: " . $e->getMessage());
            
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Bulk delete failed: ' . $e->getMessage()
            ]));
        }
    }

    // AJAX Import Methods
    public function ajaxImport()
    {
        $this->request->allowMethod(['post']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');
        
        $userId = $this->Authentication->getIdentity()->get('id');
        $file = $this->request->getData('file');
        $cashbookId = $this->request->getData('cashbook_id');

        // Validate input
        if (!$file || !$cashbookId) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'File or cashbook missing'
            ]));
        }

        $decodedId = $this->decodeCashbookId($cashbookId);
        if (!$decodedId) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Invalid cashbook reference'
            ]));
        }
        $cashbookId = $decodedId;
        
        // Check permission FIRST before processing
        if (!$this->canAccessCashbook($cashbookId)) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'You do not have access to this cashbook'
            ]));
        }
        
        // Check import permission
        if (!$this->canPerformAction($cashbookId, 'import')) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'You do not have permission to import transactions'
            ]));
        }

        try {
            $cashbook = $this->Transactions->Cashbooks->find()
                ->where(['id' => $cashbookId])
                ->first();
        
            if (!$cashbook) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Cashbook not found'
                ]));
            }

            // Process the CSV file
            $handle = fopen($file->getStream()->getMetadata('uri'), 'r');
            if (!$handle) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Unable to read the uploaded file'
                ]));
            }

            $headers = fgetcsv($handle);
            if (!$headers) {
                fclose($handle);
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'CSV file is empty or invalid'
                ]));
            }

            $headers = array_map(fn($h) => strtolower(trim($h)), $headers);
            
            // Validate required headers
            $requiredHeaders = ['type', 'amount', 'transaction_date', 'remarks', 'entry_by'];
            foreach ($requiredHeaders as $required) {
                if (!in_array($required, $headers)) {
                    fclose($handle);
                    return $this->response->withStringBody(json_encode([
                        'success' => false,
                        'message' => "Missing required column: '$required'",
                        'has_format_error' => true
                    ]));
                }
            }

            $importedCount = 0;
            $errorCount = 0;
            $rowNumber = 1;

            while (($data = fgetcsv($handle)) !== false) {
                $rowNumber++;
                
                // Skip empty rows
                if (empty(array_filter($data))) {
                    continue;
                }
                
                // Check if data array matches headers array
                if (count($data) !== count($headers)) {
                    $errorCount++;
                    continue;
                }
                
                $row = array_combine($headers, $data);

                $type = strtolower(trim($row['type'] ?? '')); 
                $amount = $row['amount'] ?? null;
                $transactionDate = $row['transaction_date'] ?? null;
                $remarks = $row['remarks'] ?? '';
                $entryBy = $row['entry_by'] ?? '';
                $categoryId = !empty($row['category_id']) ? (int)$row['category_id'] : null;

                // Validation
                if (!in_array($type, ['cashin','cashout'], true)) {
                    $errorCount++;
                    continue;
                }
                
                if (!is_numeric($amount) || $amount <= 0) {
                    $errorCount++;
                    continue;
                }
                
                if (!$transactionDate || !strtotime($transactionDate)) {
                    $errorCount++;
                    continue;
                }

                // Category validation (if provided)
                if ($categoryId) {
                    $category = $this->Transactions->Categories->find()
                        ->where(['id' => $categoryId, 'type' => $type])
                        ->first();
                    if (!$category) {
                        $errorCount++;
                        continue;
                    }
                }

                $creatorId = $userId; 
                
                if (!empty($entryBy)) {
                    $entryBy = trim($entryBy);
                    $cashbookMembers = $this->getCashbookMembers($cashbookId);
                    $isValidMember = false;
                    
                    foreach ($cashbookMembers as $member) {
                        $memberName = $member['username'] ?? '';
                        $memberEmail = $member['email'] ?? '';
                        
                        if (strcasecmp($entryBy, $memberName) === 0 || 
                            strcasecmp($entryBy, $memberEmail) === 0) {
                            $isValidMember = true;
                            $creatorId = (int)$member['id'];
                            break;
                        }
                    }
                    
                    if (!$isValidMember) {
                        $errorCount++;
                        continue;
                    }
                }

                // Save transaction with actual creator
                $transaction = $this->Transactions->newEmptyEntity();
                $transaction = $this->Transactions->patchEntity($transaction, [
                    'type' => $type,
                    'amount' => (float)$amount,
                    'transaction_date' => $transactionDate,
                    'remarks' => $remarks,
                    'cashbook_id' => $cashbookId,
                    'created_by' => $creatorId,
                    'category_id' => $categoryId
                ]);

                if ($this->Transactions->save($transaction)) {
                    $importedCount++;
                } else {
                    $errorCount++;
                }
            }

            fclose($handle);

            $this->forceFullRecalculation($cashbookId);

            return $this->response->withStringBody(json_encode([
                'success' => true,
                'message' => "Imported $importedCount transactions successfully." . 
                            ($errorCount > 0 ? " $errorCount rows had errors and were skipped." : ""),
                'imported_count' => $importedCount,
                'error_count' => $errorCount
            ]));

        } catch (\Exception $e) {
            error_log("Import error: " . $e->getMessage());
            
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ]));
        }
    }

    // ajaxImportPreview
    public function ajaxImportPreview()
    {
        $this->request->allowMethod(['post']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');
        
        try {
            $userId = $this->Authentication->getIdentity()->get('id');
            $file = $this->request->getData('file');
            $cashbookId = $this->request->getData('cashbook_id');

            if (!$file || !$cashbookId) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'File or cashbook missing'
                ]));
            }

            $decodedId = $this->decodeCashbookId($cashbookId);
            if (!$decodedId) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Invalid cashbook reference'
                ]));
            }
            $cashbookId = $decodedId;
            
            // Permission checks
            if (!$this->canAccessCashbook($cashbookId)) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'You do not have access to this cashbook'
                ]));
            }

            if (!$this->canPerformAction($cashbookId, 'import')) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'You do not have permission to import transactions'
                ]));
            }

            // Validate CSV extension
            $fileInfo = pathinfo($file->getClientFilename());
            if (!isset($fileInfo['extension']) || strtolower($fileInfo['extension']) !== 'csv') {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'has_format_error' => true,
                    'message' => 'Invalid file format. Please upload a CSV file.'
                ]));
            }

            // Get cashbook
            $cashbook = $this->Transactions->Cashbooks->find()
                ->where(['id' => $cashbookId])
                ->first();

            if (!$cashbook) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Cashbook not found'
                ]));
            }

            // Read CSV
            $handle = fopen($file->getStream()->getMetadata('uri'), 'r');
            if ($handle === false) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Cannot read CSV file'
                ]));
            }

            // Get headers
            $headers = fgetcsv($handle);
            if ($headers === false || empty($headers)) {
                fclose($handle);
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'has_format_error' => true,
                    'message' => 'Empty CSV file or cannot read headers'
                ]));
            }

            // Validate headers using ImportService
            $headerValidation = $this->importService->validateHeaders($headers);
            if (!$headerValidation['is_valid']) {
                fclose($handle);
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'has_format_error' => true,
                    'message' => 'Invalid CSV format. Please download the template.',
                    'validation_details' => [
                        'missing_headers' => array_values($headerValidation['missing_headers']),
                        'extra_headers' => array_values($headerValidation['extra_headers']),
                        'original_headers' => $headerValidation['original_headers'],
                        'required_headers' => $headerValidation['required_headers']
                    ]
                ]));
            }

            // Normalize headers
            $headers = array_map(fn($h) => strtolower(trim(str_replace("\xEF\xBB\xBF", '', $h))), $headers);

            // Parse CSV rows using ImportService
            $parsedRows = $this->importService->parseCSV($handle, $headers);
            fclose($handle);

            // Get cashbook members for validation
            $cashbookMembers = $this->getCashbookMembers($cashbookId);

            // Preview array
            $preview = [
                'summary' => [
                    'total_rows' => 0,
                    'valid_rows' => 0,
                    'invalid_rows' => 0,
                    'has_negative_balance' => false
                ],
                'rows' => []
            ];

            // Validate each row using ImportService
            foreach ($parsedRows as $parsedRow) {
                $preview['summary']['total_rows']++;
                
                $validationResult = $this->importService->validateRow(
                    $parsedRow['data'],
                    $cashbookId,
                    $userId,
                    $cashbookMembers
                );

                $rowData = [
                    'row_number' => $parsedRow['row_number'],
                    'type' => $validationResult['type'],
                    'amount' => $validationResult['amount'],
                    'transaction_date' => $validationResult['transaction_date'],
                    'transaction_time' => $validationResult['transaction_time'],
                    'remarks' => $validationResult['remarks'],
                    'cashbook_id' => $cashbookId,
                    'errors' => $validationResult['errors'],
                    'is_valid' => $validationResult['is_valid'],
                    'original_date' => $validationResult['original_date'],
                    'original_time' => $validationResult['original_time'],
                    'entry_by' => $validationResult['entry_by'],
                    'creator_id' => $validationResult['creator_id'],
                    'cash_in' => $validationResult['cash_in'],
                    'cash_out' => $validationResult['cash_out']
                ];

                if ($validationResult['is_valid']) {
                    $preview['summary']['valid_rows']++;
                } else {
                    $preview['summary']['invalid_rows']++;
                }

                $preview['rows'][] = $rowData;
            }

            if ($preview['summary']['total_rows'] === 0) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'CSV file is empty or contains no data.'
                ]));
            }

            // Get valid rows for balance calculation
            $validRows = array_filter($preview['rows'], fn($r) => $r['is_valid']);

            // Get starting balance
            $latestTransaction = $this->Transactions->find()
                ->where(['cashbook_id' => $cashbookId, 'deleted_at IS NULL'])
                ->order(['transaction_date' => 'DESC', 'transaction_time' => 'DESC', 'id' => 'DESC'])
                ->first();

            $startingBalance = $latestTransaction ? (float)$latestTransaction->balance : 0;

            // Calculate preview balances using ImportService
            $balanceResult = $this->importService->calculatePreviewBalances($validRows, $startingBalance);

            // Update preview rows with calculated balances
            foreach ($preview['rows'] as &$row) {
                foreach ($balanceResult['rows'] as $validRow) {
                    if ($row['row_number'] === $validRow['row_number']) {
                        $row['preview_balance'] = $validRow['preview_balance'];
                        break;
                    }
                }
            }

            $preview['summary']['has_negative_balance'] = $balanceResult['has_negative_balance'];

            return $this->response->withStringBody(json_encode([
                'success' => true,
                'preview' => $preview
            ]));
            
        } catch (\Exception $e) {
            Log::error("Import preview error: " . $e->getMessage());
            
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'has_format_error' => false,
                'message' => 'An error occurred while processing the file.'
            ]));
        }
    }

    /**
     * Download CSV format template
     * 
     * @return \Cake\Http\Response
     */
    public function downloadCsvTemplate()
    {
        $this->request->allowMethod(['get']);
        
        $this->autoRender = false;
        
        // CSV headers according to your format
        $headers = [
            'Date',           
            'Time',           
            'Remark',        
            'Entry By',       
            'Cash In',        
            'Cash Out',       
            'Balance'         
        ];
        
        // Example data rows
        $data = [
            [
                '26-02-2026',
                '16:16',
                'Other Income',
                'username',
                '2000',    
                '',          
                '2000'        
            ],
            [
                '26-02-2026',
                '17:25',
                'Travelling',
                'username',
                '',          
                '200',        
                '1800'         
            ]
        ];
        
        $output = fopen('php://temp', 'w');
        
        fwrite($output, "\xEF\xBB\xBF");
        
        fputcsv($output, $headers);
        
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        
        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);
        
        $response = $this->response
            ->withType('csv')
            ->withHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->withHeader('Content-Disposition', 'attachment; filename="transaction_import_template.csv"')
            ->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->withHeader('Pragma', 'no-cache')
            ->withStringBody($csvContent);
        
        return $response;
    }

    private function arrayToCsv(array $headers, array $data): string
    {
        $output = fopen('php://temp', 'r+');
        
        fputcsv($output, $headers);
        
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        return $csv;
    }

    public function ajaxImportConfirm()
    {
        $this->request->allowMethod(['post']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');

        $session = $this->request->getSession();
        $userId = $this->Authentication->getIdentity()->get('id');
        
        $preview = $session->read('TransactionImportPreview');
        $selectedRows = $this->request->getData('selected_rows');

        if (empty($preview) || empty($preview['rows'])) {
            $session->delete('TransactionImportPreview');
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'No import preview found'
            ]));
        }

        // Get cashbook ID from preview
        $cashbookIds = array_unique(array_column($preview['rows'], 'cashbook_id'));
        
        if (empty($cashbookIds)) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'No cashbook found in import preview'
            ]));
        }
        
        $cashbookId = (int)$cashbookIds[0];
        
        // Permission checks
        if (!$this->canAccessCashbook($cashbookId)) {
            $session->delete('TransactionImportPreview');
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'You do not have access to this cashbook'
            ]));
        }

        if (!$this->canPerformAction($cashbookId, 'import')) {
            $session->delete('TransactionImportPreview');
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'You do not have permission to import transactions'
            ]));
        }

        // Get cashbook members for validation
        $cashbookMembers = $this->getCashbookMembers($cashbookId);
        
        // Re-validate entry by for each row
        foreach ($preview['rows'] as &$row) {
            if (!empty($row['entry_by'])) {
                $entryBy = trim($row['entry_by']);
                $isValidMember = false;
                
                foreach ($cashbookMembers as $member) {
                    $memberName = $member['username'] ?? '';
                    $memberEmail = $member['email'] ?? '';
                    
                    if (strcasecmp($entryBy, $memberName) === 0 || 
                        strcasecmp($entryBy, $memberEmail) === 0) {
                        $isValidMember = true;
                        $row['creator_id'] = (int)$member['id'];
                        break;
                    }
                }
                
                if (!$isValidMember) {
                    $row['is_valid'] = false;
                }
            }
        }

        // Save transactions using ImportService
        $result = $this->importService->saveImportedTransactions(
            $preview['rows'],
            $selectedRows ?? [],
            $userId
        );

        if ($result['imported_count'] > 0) {
            // Recalculate balances for all affected cashbooks
            foreach ($cashbookIds as $id) {
                $this->recalculateBalanceInternal((int)$id);
            }
        }

        // Clear session preview
        $session->delete('TransactionImportPreview');

        return $this->response->withStringBody(json_encode([
            'success' => true,
            'imported_count' => $result['imported_count'],
            'skipped_count' => $result['skipped_count'],
            'message' => 'Successfully imported ' . $result['imported_count'] . ' transactions.'
        ]));
    }

    // Export method to download transactions as CSV
    public function export()
    {
        $this->request->allowMethod(['get']);
        
        $userId = $this->Authentication->getIdentity()->id;
        $encodedId = $this->request->getQuery('cashbook_id');
        $cashbookId = $encodedId ? $this->decodeCashbookId($encodedId) : null;
        
        if (!$cashbookId) {
            $this->Flash->error('Please select a cashbook to export.');
            return $this->redirect(['action' => 'index']);
        }
        
        $cashbookId = (int)$cashbookId;
        
        // Check permissions
        if (!$this->canAccessCashbook($cashbookId)) {
            if ($this->request->is('ajax')) {
                $this->autoRender = false;
                $this->response = $this->response->withType('application/json');
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'You do not have access to this cashbook.'
                ]));
            }
            $this->Flash->error('You do not have access to this cashbook.');
            return $this->redirect(['action' => 'index']);
        }

        if (!$this->canPerformAction($cashbookId, 'export')) {
            if ($this->request->is('ajax')) {
                $this->autoRender = false;
                $this->response = $this->response->withType('application/json');
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'You do not have permission to export transactions.'
                ]));
            }
            $this->Flash->error('You do not have permission to export transactions.');
            return $this->redirect(['action' => 'index']);
        }
        
        // Get filter parameters
        $filters = [
            'types' => $this->request->getQuery('type'),
            'categories' => $this->request->getQuery('category'),
            'search' => $this->request->getQuery('search'),
            'duration' => $this->request->getQuery('duration'),
            'startDate' => $this->request->getQuery('start_date'),
            'endDate' => $this->request->getQuery('end_date'),
            // ========== NEW: Add amount filter ==========
            'amount_operator' => $this->request->getQuery('amount_operator'),
            'amount_value' => $this->request->getQuery('amount_value')
        ];

        // Ensure search is a string
        if ($filters['search'] !== null && !is_string($filters['search'])) {
            $filters['search'] = (string)$filters['search'];
        }

        // Ensure amount_value is numeric if provided
        if (!empty($filters['amount_value']) && is_numeric($filters['amount_value'])) {
            $filters['amount_value'] = (float)$filters['amount_value'];
        }

        // Build query
        $query = $this->Transactions->buildFilteredQuery((int)$cashbookId, $filters)
            ->contain(['CreatedByUser', 'Categories']);
        
        $transactions = $query->all();
        
        if ($transactions->count() === 0) {
            if ($this->request->is('ajax')) {
                $this->autoRender = false;
                $this->response = $this->response->withType('application/json');
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'No transactions found to export with current filters.'
                ]));
            }
            $this->Flash->error('No transactions found to export with current filters.');
            return $this->redirect(['action' => 'index']);
        }
        
        // Generate CSV using ExportService
        $this->autoRender = false;
        
        try {
            $cashbook = $this->fetchTable('Cashbooks')->get($cashbookId);
            $csvContent = $this->exportService->generateCSV($transactions);
            $filename = $this->exportService->generateFilename($cashbook->name, $filters);
            
            return $this->response
                ->withType('csv')
                ->withHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
                ->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->withHeader('Pragma', 'no-cache')
                ->withStringBody($csvContent);
                
        } catch (\Exception $e) {
            Log::error("Export error: " . $e->getMessage());
            
            if ($this->request->is('ajax')) {
                $this->autoRender = false;
                $this->response = $this->response->withType('application/json');
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Export failed: ' . $e->getMessage()
                ]));
            }
            
            $this->Flash->error('Export failed: ' . $e->getMessage());
            return $this->redirect(['action' => 'index']);
        }
    }

    public function storePreviewSession()
    {
        $this->request->allowMethod(['post']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');
        
        try {
            $previewData = $this->request->getData('preview');
            
            if (!$previewData) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'No preview data received'
                ]));
            }
            
            $session = $this->request->getSession();
            $session->write('TransactionImportPreview', $previewData);
            
            return $this->response->withStringBody(json_encode([
                'success' => true,
                'message' => 'Preview stored in session'
            ]));
            
        } catch (\Exception $e) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Error storing preview: ' . $e->getMessage()
            ]));
        }
    }

    private function recalculateBalanceInternal(int $cashbookId): void
    {
        try {
            $result = $this->balanceCalculator->recalculateAll($cashbookId);
        } catch (\Exception $e) {
            error_log("Balance recalculation error for cashbook $cashbookId: " . $e->getMessage());
        }
    }

    private function forceFullRecalculation(int $cashbookId): void
    {
        try {
            $result = $this->balanceCalculator->recalculateAll($cashbookId);
        } catch (\Exception $e) {
            error_log("Force full recalculation error for cashbook $cashbookId: " . $e->getMessage());
            throw $e;
        }
    }

    private function validateCsvHeaders(array $headers): array
    {
        $requiredHeaders = ['amount', 'type', 'transaction_date', 'remarks'];
        $originalHeaders = $headers; 
        $normalizedHeaders = array_map(fn($h) => strtolower(trim($h)), $headers);
        
        $missingHeaders = array_diff($requiredHeaders, $normalizedHeaders);
        $extraHeaders = array_diff($normalizedHeaders, $requiredHeaders);
        
        return [
            'is_valid' => empty($missingHeaders),
            'missing_headers' => $missingHeaders,
            'extra_headers' => $extraHeaders,
            'original_headers' => $originalHeaders,
            'normalized_headers' => $normalizedHeaders,
            'required_headers' => $requiredHeaders
        ];
    }

    // Method to leave the cashbook 
    public function leave($id = null)
    {
        $this->request->allowMethod(['post']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');
        
        $userId = $this->Authentication->getIdentity()->id;
        $cashbookId = (int)$id;
        
        if (!$cashbookId) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Invalid cashbook ID'
            ]));
        }
        
        if (!$this->canAccessCashbook($cashbookId)) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'You do not have access to this cashbook'
            ]));
        }
        
        $cashbook = $this->fetchTable('Cashbooks')->find()
            ->where(['id' => $cashbookId])
            ->first();
            
        if ($cashbook && $cashbook->user_id == $userId) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'You are the owner of this cashbook. Use delete option instead.'
            ]));
        }
        
        // Load CashbookMembers table
        $cashbookMembers = $this->fetchTable('CashbookMembers');
        
        // Find the membership record
        $membership = $cashbookMembers->find()
            ->where([
                'cashbook_id' => $cashbookId,
                'user_id' => $userId
            ])
            ->first();
        
        if (!$membership) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'You are not a member of this cashbook.'
            ]));
        }
        
        // Delete the membership
        if ($cashbookMembers->delete($membership)) {
            
            return $this->response->withStringBody(json_encode([
                'success' => true,
                'message' => 'You have left the cashbook.'
            ]));
        }
        
        return $this->response->withStringBody(json_encode([
            'success' => false,
            'message' => 'Failed to leave cashbook. Please try again.'
        ]));
    }
}
