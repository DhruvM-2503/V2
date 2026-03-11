<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\ORM\TableRegistry;
use Cake\I18n\FrozenTime;

/**
 * Settings Controller
 */
class SettingsController extends AppController
{
    public function index()
    {
        $identity = $this->Authentication->getIdentity();
        if (!$identity) {
            return;
        }

        $BackupLogs = TableRegistry::getTableLocator()->get('BackupLogs');

        $lastBackup = $BackupLogs->find()
            ->where(['user_id' => $identity->id])
            ->order(['created' => 'DESC'])
            ->first();

        $this->set(compact('lastBackup'));
    }

    public function backupRestore()
    {
        $this->set('pageTitle', 'Data Backup & Restore');
    }

    /**
     * Download complete backup including all user data
     */
    public function downloadBackup()
    {
        $this->request->allowMethod(['get']);
        $this->autoRender = false;

        try {
            $identity = $this->Authentication->getIdentity();
            if (!$identity) {
                throw new \Exception('Unauthorized');
            }

            $authUserId = $identity->id;
            $BackupLogs = $this->fetchTable('BackupLogs');

            // Get all cashbooks owned by user
            $Cashbooks = $this->fetchTable('Cashbooks')
                ->find()
                ->where(['user_id' => $authUserId])
                ->toArray();
            
            $cashbookIds = array_column($Cashbooks, 'id');

            // Get cashbook members
            $CashbookMembers = [];
            if (!empty($cashbookIds)) {
                $CashbookMembers = $this->fetchTable('CashbookMembers')
                    ->find()
                    ->where(['cashbook_id IN' => $cashbookIds])
                    ->toArray();
            }

            // FIX: Categories don't have user_id - get all categories or handle differently
            // Option 1: Get categories that are used in user's transactions
            $Categories = [];
            $categoryIds = [];
            
            // Get transactions first to find used categories
            $Transactions = [];
            if (!empty($cashbookIds)) {
                $Transactions = $this->fetchTable('Transactions')
                    ->find()
                    ->where(['cashbook_id IN' => $cashbookIds])
                    ->order(['transaction_date' => 'ASC'])
                    ->toArray();
                
                // Extract category IDs from transactions
                foreach ($Transactions as $transaction) {
                    if ($transaction->category_id) {
                        $categoryIds[] = $transaction->category_id;
                    }
                }
                
                // Get unique category IDs
                $categoryIds = array_unique($categoryIds);
                
                // Fetch categories if any IDs found
                if (!empty($categoryIds)) {
                    $Categories = $this->fetchTable('Categories')
                        ->find()
                        ->where(['id IN' => $categoryIds])
                        ->toArray();
                }
            }

            // Build backup data
            $backupData = [
                'meta' => [
                    'generated_at' => date('Y-m-d H:i:s'),
                    'app' => 'Cashbook',
                    'version' => '2.0',
                    'user_id' => $authUserId,
                    'user_email' => $identity->email
                ],
                'cashbooks' => $Cashbooks,
                'cashbook_members' => $CashbookMembers,
                'categories' => $Categories,
                'transactions' => $Transactions
            ];

            $fileName = 'cashbook_backup_' . date('Y_m_d_H_i_s') . '.json';
            $fileContent = json_encode($backupData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

            // Log the backup
            $log = $BackupLogs->newEntity([
                'user_id' => $authUserId,
                'file_name' => $fileName,
                'status' => 'success'
            ]);
            $BackupLogs->save($log);

            // Clear any output buffers
            while (ob_get_level()) {
                ob_end_clean();
            }

            // Set headers for download
            $this->response = $this->response->withHeader('Content-Type', 'application/json')
                ->withHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"')
                ->withHeader('Content-Length', strlen($fileContent))
                ->withHeader('Cache-Control', 'no-cache, no-store, must-revalidate')
                ->withHeader('Pragma', 'no-cache')
                ->withHeader('Expires', '0');

            // Write the content
            $this->response = $this->response->withStringBody($fileContent);

            return $this->response;

        } catch (\Exception $e) {
            // Log failure
            if (!empty($authUserId)) {
                $log = $BackupLogs->newEntity([
                    'user_id' => $authUserId,
                    'file_name' => null,
                    'status' => 'failed'
                ]);
                $BackupLogs->save($log);
            }

            $this->Flash->error('Backup failed: ' . $e->getMessage());
            return $this->redirect(['action' => 'index']);
        }
    }

    /**
     * Restore complete backup including all data
     */
    public function restoreBackup()
    {
        $this->request->allowMethod(['post']);

        $file = $this->request->getData('backup_file');

        $identity = $this->Authentication->getIdentity();
        if (!$identity) {
            $this->getRequest()->getSession()->write('jgrowl.error', 'Unauthorized. Please login and try again.');
            return $this->redirect(['action' => 'index']);
        }

        $authUserId = $identity->id;

        if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
            $this->getRequest()->getSession()->write('jgrowl.error', 'Please select a valid backup file.');
            return $this->redirect(['action' => 'index']);
        }

        $backupData = json_decode(
            file_get_contents($file->getStream()->getMetadata('uri')),
            true
        );

        // Validate backup structure
        if (
            empty($backupData['cashbooks']) ||
            !isset($backupData['transactions']) ||
            !isset($backupData['meta'])
        ) {
            $this->getRequest()->getSession()->write('jgrowl.error', 'Invalid backup file format.');
            return $this->redirect(['action' => 'index']);
        }

        // Verify backup belongs to this user
        if (!isset($backupData['meta']['user_id']) || (int)$backupData['meta']['user_id'] !== (int)$authUserId) {
            $this->getRequest()->getSession()->write(
                'jgrowl.error',
                'This backup file does not belong to your account.'
            );
            return $this->redirect(['action' => 'index']);
        }

        $connection = $this->fetchTable('Cashbooks')->getConnection();
        $connection->begin();

        try {
            // ===== 1. Clear existing data =====
            
            // Get all cashbooks owned by user
            $existingCashbooks = $this->fetchTable('Cashbooks')
                ->find()
                ->select(['id'])
                ->where(['user_id' => $authUserId])
                ->toArray();

            $existingCashbookIds = array_column($existingCashbooks, 'id');

            if (!empty($existingCashbookIds)) {
                // Delete cashbook members first (foreign key constraints)
                $this->fetchTable('CashbookMembers')
                    ->deleteAll(['cashbook_id IN' => $existingCashbookIds]);
                
                // Hard delete transactions (including soft deleted ones)
                $this->fetchTable('Transactions')
                    ->deleteAll(['cashbook_id IN' => $existingCashbookIds]);
                
                // Delete cashbooks
                $this->fetchTable('Cashbooks')
                    ->deleteAll(['user_id' => $authUserId]);
            }

            // FIX: Don't delete categories as they might be shared
            // Categories are likely global, so we shouldn't delete them
            // Just keep track of existing ones

            // ===== 2. Restore cashbooks =====
            $cashbookIdMap = [];
            
            foreach ($backupData['cashbooks'] as $row) {
                $oldId = $row['id'];
                unset($row['id'], $row['created'], $row['modified']);
                
                $row['user_id'] = $authUserId;
                
                $entity = $this->fetchTable('Cashbooks')->newEntity($row);
                $this->fetchTable('Cashbooks')->saveOrFail($entity);
                
                $cashbookIdMap[$oldId] = $entity->id;
            }

            // ===== 3. Handle categories =====
            $categoryIdMap = [];
            
            if (!empty($backupData['categories'])) {
                foreach ($backupData['categories'] as $row) {
                    $oldId = $row['id'];
                    
                    // Check if category already exists by name and type
                    $existingCategory = $this->fetchTable('Categories')
                        ->find()
                        ->where([
                            'name' => $row['name'],
                            'type' => $row['type']
                        ])
                        ->first();
                    
                    if ($existingCategory) {
                        // Use existing category
                        $categoryIdMap[$oldId] = $existingCategory->id;
                    } else {
                        // Create new category
                        unset($row['id'], $row['created'], $row['modified']);
                        $entity = $this->fetchTable('Categories')->newEntity($row);
                        $this->fetchTable('Categories')->saveOrFail($entity);
                        $categoryIdMap[$oldId] = $entity->id;
                    }
                }
            }

            // ===== 4. Restore transactions =====
            if (!empty($backupData['transactions'])) {
                foreach ($backupData['transactions'] as $row) {
                    $oldCashbookId = $row['cashbook_id'];
                    $oldCategoryId = $row['category_id'] ?? null;
                    
                    unset($row['id'], $row['created'], $row['modified']);
                    
                    // Map new IDs
                    $row['cashbook_id'] = $cashbookIdMap[$oldCashbookId] ?? null;
                    $row['category_id'] = $oldCategoryId ? ($categoryIdMap[$oldCategoryId] ?? null) : null;
                    
                    if (!$row['cashbook_id']) {
                        continue; // Skip orphaned transactions
                    }
                    
                    // Handle soft delete
                    if (isset($row['deleted_at']) && $row['deleted_at']) {
                        $row['deleted_at'] = new FrozenTime($row['deleted_at']['date'] ?? $row['deleted_at']);
                    }
                    
                    // Handle datetime fields
                    if (isset($row['transaction_date'])) {
                        $row['transaction_date'] = new FrozenTime($row['transaction_date']);
                    }
                    
                    if (isset($row['transaction_time']) && $row['transaction_time']) {
                        if (is_array($row['transaction_time'])) {
                            $row['transaction_time'] = $row['transaction_time']['date'] ?? null;
                        }
                    }
                    
                    // Set audit trail to current user
                    $row['created_by'] = $authUserId;
                    $row['modified_by'] = $authUserId;
                    
                    $entity = $this->fetchTable('Transactions')->newEntity($row);
                    $this->fetchTable('Transactions')->saveOrFail($entity);
                }
            }

            // ===== 5. Restore cashbook members =====
            if (!empty($backupData['cashbook_members'])) {
                foreach ($backupData['cashbook_members'] as $row) {
                    $oldCashbookId = $row['cashbook_id'];
                    
                    unset($row['id'], $row['created'], $row['modified']);
                    
                    $row['cashbook_id'] = $cashbookIdMap[$oldCashbookId] ?? null;
                    
                    if (!$row['cashbook_id']) {
                        continue;
                    }
                    
                    if ($row['user_id'] == $authUserId) {
                        continue; // Skip owner entries
                    }
                    
                    // Handle datetime fields
                    if (isset($row['invited_at']) && $row['invited_at']) {
                        $row['invited_at'] = new FrozenTime($row['invited_at']['date'] ?? $row['invited_at']);
                    }
                    
                    if (isset($row['joined_at']) && $row['joined_at']) {
                        $row['joined_at'] = new FrozenTime($row['joined_at']['date'] ?? $row['joined_at']);
                    }
                    
                    if (isset($row['removed_at']) && $row['removed_at']) {
                        $row['removed_at'] = new FrozenTime($row['removed_at']['date'] ?? $row['removed_at']);
                    }
                    
                    $entity = $this->fetchTable('CashbookMembers')->newEntity($row);
                    $this->fetchTable('CashbookMembers')->saveOrFail($entity);
                }
            }

            $connection->commit();

            $this->getRequest()->getSession()->write(
                'jgrowl.success',
                sprintf(
                    'Backup restored successfully! Restored %d cashbooks, %d categories, %d transactions, and %d members.',
                    count($backupData['cashbooks']),
                    count($backupData['categories'] ?? []),
                    count($backupData['transactions'] ?? []),
                    count($backupData['cashbook_members'] ?? [])
                )
            );

        } catch (\Exception $e) {
            $connection->rollback();
            
            $this->getRequest()->getSession()->write(
                'jgrowl.error',
                'Restore failed: ' . $e->getMessage()
            );
            
            // Log the error for debugging
            $this->log('Restore failed: ' . $e->getMessage(), 'error');
            $this->log('Trace: ' . $e->getTraceAsString(), 'error');
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * AJAX: Get backup summary (optional)
     */
    public function ajaxBackupSummary()
    {
        $this->request->allowMethod(['post']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');

        try {
            $identity = $this->Authentication->getIdentity();
            if (!$identity) {
                throw new \Exception('Unauthorized');
            }

            $authUserId = $identity->id;

            // Get counts
            $cashbookCount = $this->fetchTable('Cashbooks')
                ->find()
                ->where(['user_id' => $authUserId])
                ->count();

            $cashbookIds = $this->fetchTable('Cashbooks')
                ->find()
                ->select(['id'])
                ->where(['user_id' => $authUserId])
                ->toArray();
            
            $ids = array_column($cashbookIds, 'id');

            $transactionCount = 0;
            $memberCount = 0;
            
            if (!empty($ids)) {
                $transactionCount = $this->fetchTable('Transactions')
                    ->find()
                    ->where(['cashbook_id IN' => $ids])
                    ->count();
                
                $memberCount = $this->fetchTable('CashbookMembers')
                    ->find()
                    ->where(['cashbook_id IN' => $ids])
                    ->count();
            }

            $categoryCount = $this->fetchTable('Categories')
                ->find()
                ->where(['user_id' => $authUserId])
                ->count();

            return $this->response->withStringBody(json_encode([
                'success' => true,
                'data' => [
                    'cashbooks' => $cashbookCount,
                    'categories' => $categoryCount,
                    'transactions' => $transactionCount,
                    'members' => $memberCount,
                    'total_records' => $cashbookCount + $categoryCount + $transactionCount + $memberCount
                ]
            ]));

        } catch (\Exception $e) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]));
        }
    }
}