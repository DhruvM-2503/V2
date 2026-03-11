<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Log\Log;

/**
 * Cashbooks Controller
 *
 * @property \App\Model\Table\CashbooksTable $Cashbooks
 */
class CashbooksController extends AppController
{
    /**
     * AJAX - Add Cashbook
     */
    public function addCashbook()
    {
        $this->request->allowMethod(['post']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');
        
        $userId = $this->Authentication->getIdentity()->id;
        $data = $this->request->getData();
        
        // Validate cashbook name
        if (empty($data['name'])) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'field' => 'name',
                'message' => 'Cashbook name is required'
            ]));
        }
        
        $Cashbooks = $this->fetchTable('Cashbooks');
        $CashbookMembers = $this->fetchTable('CashbookMembers');
        $Users = $this->fetchTable('Users');
        
        // Prepare cashbook data
        $cashbookData = [
            'name' => trim($data['name']),
            'user_id' => $userId
        ];
        
        $cashbook = $Cashbooks->newEmptyEntity();
        $cashbook = $Cashbooks->patchEntity($cashbook, $cashbookData);
        
        // Begin transaction
        $connection = $Cashbooks->getConnection();
        $connection->begin();
        
        try {
            // Save cashbook
            if (!$Cashbooks->save($cashbook)) {
                throw new \Exception('Failed to create cashbook');
            }
            
            $invitedCount = 0;
            $skippedCount = 0;
            
            // Check if there are members to invite
            if (isset($data['members']) && is_array($data['members']) && !empty($data['members'])) {
                foreach ($data['members'] as $memberId) {
                    $memberId = (int)$memberId;
                    
                    if ($memberId === (int)$userId) {
                        $skippedCount++;
                        continue;
                    }
                    
                    // Check if user exists
                    $userExists = $Users->exists(['id' => $memberId]);
                    if (!$userExists) {
                        $skippedCount++;
                        continue;
                    }
                    
                    // Check if already a member
                    $existingMembership = $CashbookMembers->find()
                        ->where([
                            'cashbook_id' => $cashbook->id,
                            'user_id' => $memberId
                        ])
                        ->first();
                    
                    if ($existingMembership) {
                        $skippedCount++;
                        continue;
                    }
                    
                    // Create membership for invited user
                    $invitedMembership = $CashbookMembers->newEmptyEntity();
                    $invitedMembershipData = [
                        'cashbook_id' => $cashbook->id,
                        'user_id' => $memberId,
                        'status' => 'pending',
                        'invited_by' => $userId,
                        'invited_at' => new \Cake\I18n\FrozenTime(),
                        'joined_at' => null,
                        'can_view' => true,
                        'can_add' => false,
                        'can_edit' => false,
                        'can_delete' => false,
                        'can_import' => false,
                        'can_export' => true,
                        'can_view_trash' => false,
                        'can_restore' => false,
                        'can_delete_permanently' => false
                    ];
                    
                    $invitedMembership = $CashbookMembers->patchEntity($invitedMembership, $invitedMembershipData);
                    
                    if ($CashbookMembers->save($invitedMembership)) {
                        $invitedCount++;
                        
                        // Create notification for invited user
                        $inviterName = $this->Authentication->getIdentity()->username ?: $this->Authentication->getIdentity()->email;
                        $this->createNotification(
                            $memberId,
                            'invitation',
                            "{$inviterName} invited you to join cashbook: {$cashbook->name}",
                            ['controller' => 'Collaboration', 'action' => 'invitations']
                        );
                    } else {
                        $skippedCount++;
                    }
                }
            }
            
            // Check if this is the user's first cashbook - make it default
            $cashbookCount = $Cashbooks->find()
                ->where(['user_id' => $userId])
                ->count();
                
            $connection->commit();
            
            $message = 'Cashbook created successfully';
            if ($invitedCount > 0) {
                $message .= " and {$invitedCount} member(s) invited";
            }
            if ($skippedCount > 0) {
                $message .= ". {$skippedCount} member(s) were skipped (invalid or already members)";
            }
            
            return $this->response->withStringBody(json_encode([
                'success' => true,
                'message' => $message,
                'cashbook' => [
                    'id' => $cashbook->id,
                    'name' => $cashbook->name,
                    'is_owner' => true,
                    'invited_count' => $invitedCount,
                    'skipped_count' => $skippedCount
                ]
            ]));
            
        } catch (\Exception $e) {
            $connection->rollback();
            
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Failed to create cashbook: ' . $e->getMessage()
            ]));
        }
    }

    /**
     * AJAX - Edit Cashbook
     */
    public function editCashbook($id = null)
    {
        $this->request->allowMethod(['post', 'put']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');
        
        $userId = $this->Authentication->getIdentity()->id;
        $cashbookId = (int)$id;
        
        // Load Cashbooks table
        $Cashbooks = $this->fetchTable('Cashbooks');
        
        // Check if cashbook exists
        try {
            $cashbook = $Cashbooks->get($cashbookId);
        } catch (\Exception $e) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Cashbook not found'
            ]));
        }
        
        // Check ownership - ONLY OWNER CAN EDIT
        if ($cashbook->user_id != $userId) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Only the owner can edit this cashbook'
            ]));
        }
        
        $data = $this->request->getData();
        
        // Validate cashbook name
        if (empty($data['name'])) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'field' => 'name',
                'message' => 'Cashbook name is required'
            ]));
        }
        
        // Prepare update data
        $updateData = [
            'name' => trim($data['name'])
        ];
        
        $cashbook = $Cashbooks->patchEntity($cashbook, $updateData);
        
        if ($Cashbooks->save($cashbook)) {        
            return $this->response->withStringBody(json_encode([
                'success' => true,
                'message' => 'Cashbook updated successfully',
                'cashbook' => [
                    'id' => $cashbook->id,
                    'name' => $cashbook->name
                ]
            ]));
        }
        
        return $this->response->withStringBody(json_encode([
            'success' => false,
            'message' => 'Failed to update cashbook'
        ]));
    }

    /**
     * AJAX - Archive Cashbook (Soft Delete)
     */
    public function deleteCashbook($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');
        
        $userId = $this->Authentication->getIdentity()->id;
        $cashbookId = (int)$id;
        
        $Cashbooks = $this->fetchTable('Cashbooks');
        
        try {
            $cashbook = $Cashbooks->get($cashbookId);
        } catch (\Exception $e) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Cashbook not found'
            ]));
        }
        
        if ($cashbook->user_id != $userId) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Only the owner can archive this cashbook'
            ]));
        }
        
        $cashbookName = $cashbook->name;
        
        $connection = $Cashbooks->getConnection();
        $connection->begin();
        
        try {
            $cashbook->is_archived = 1;
            
            if (!$Cashbooks->save($cashbook)) {
                throw new \Exception('Failed to archive cashbook');
            }
            
            $connection->commit();
                    
            return $this->response->withStringBody(json_encode([
                'success' => true,
                'message' => 'Cashbook archived successfully',
                'cashbook_name' => $cashbookName
            ]));
            
        } catch (\Exception $e) {
            $connection->rollback();
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Failed to archive cashbook: ' . $e->getMessage()
            ]));
        }
    }

    /**
     * AJAX - Get Cashbook Details
     */
    public function getCashbookDetails($id = null)
    {
        $this->request->allowMethod(['get']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');
        
        $userId = $this->Authentication->getIdentity()->id;
        $cashbookId = $this->decodeCashbookId($id);
            if (!$cashbookId) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Invalid cashbook reference'
                ]));
            }
        
        // Load Cashbooks table
        $Cashbooks = $this->fetchTable('Cashbooks');
        
        try {
            $cashbook = $Cashbooks->get($cashbookId);
            
            // Check if user can view this cashbook
            if (!$this->canAccessCashbook($cashbookId)) {
                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'You do not have access to this cashbook'
                ]));
            }
            
            return $this->response->withStringBody(json_encode([
                'success' => true,
                'cashbook' => [
                    'id' => $cashbook->id,
                    'name' => $cashbook->name,
                    'is_owner' => ($cashbook->user_id == $userId)
                ]
            ]));
            
        } catch (\Exception $e) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Cashbook not found'
            ]));
        }
    }

    /**
     * View archived cashbooks
     *
     * @return \Cake\Http\Response|null|void
     */
    public function archived()
    {
        $userId = $this->Authentication->getIdentity()->id;
        
        $cashbooksTable = $this->fetchTable('Cashbooks');
        $transactionsTable = $this->fetchTable('Transactions');
        
        // Get all archived cashbooks where user is owner
        $archivedCashbooks = $cashbooksTable->find()
            ->where([
                'user_id' => $userId,
                'is_archived' => 1
            ])
            ->order(['modified' => 'DESC'])
            ->all();
        
        // Get transaction counts for each cashbook
        $transactionCounts = [];
        foreach ($archivedCashbooks as $cashbook) {
            $count = $transactionsTable->find()
                ->where(['cashbook_id' => $cashbook->id])
                ->count();
            $transactionCounts[$cashbook->id] = $count;
        }
        
        $this->set(compact('archivedCashbooks', 'transactionCounts'));
    }

    /**
     * Get transaction count for a cashbook (AJAX)
     */
    public function getTransactionCount($id = null)
    {
        $this->request->allowMethod(['get']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');
        
        $cashbookId = (int)$id;
        $userId = $this->Authentication->getIdentity()->id;
        
        // Check if cashbook exists and user is owner
        $cashbook = $this->fetchTable('Cashbooks')->find()
            ->where([
                'id' => $cashbookId,
                'user_id' => $userId,
                'is_archived' => 1
            ])
            ->first();
        
        if (!$cashbook) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'count' => 0
            ]));
        }
        
        $count = $this->fetchTable('Transactions')->find()
            ->where(['cashbook_id' => $cashbookId])
            ->count();
        
        return $this->response->withStringBody(json_encode([
            'success' => true,
            'count' => $count
        ]));
    }

    /**
     * Restore an archived cashbook
     */
    public function restore($id = null)
    {
        $this->request->allowMethod(['post']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');
        
        $cashbookId = (int)$id;
        $userId = $this->Authentication->getIdentity()->id;
        
        $cashbooksTable = $this->fetchTable('Cashbooks');
        
        // Find the archived cashbook
        $cashbook = $cashbooksTable->find()
            ->where([
                'id' => $cashbookId,
                'user_id' => $userId,
                'is_archived' => 1
            ])
            ->first();
        
        if (!$cashbook) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Archived cashbook not found'
            ]));
        }
        
        // Restore by setting is_archived back to 0
        $cashbook->is_archived = 0;
        
        if ($cashbooksTable->save($cashbook)) {
            try {
                $balanceCalculator = new \App\Service\BalanceCalculator();
                $balanceCalculator->recalculateAll($cashbookId);
            } catch (\Exception $e) {
                error_log("Balance recalculation error after restore: " . $e->getMessage());
            }
            
            return $this->response->withStringBody(json_encode([
                'success' => true,
                'message' => 'Cashbook restored successfully'
            ]));
        }
        
        return $this->response->withStringBody(json_encode([
            'success' => false,
            'message' => 'Failed to restore cashbook'
        ]));
    }

    /**
     * Permanently delete an archived cashbook and all its transactions
     */
    public function permanentDelete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');
        
        $cashbookId = (int)$id;
        $userId = $this->Authentication->getIdentity()->id;
        
        $cashbooksTable = $this->fetchTable('Cashbooks');
        $transactionsTable = $this->fetchTable('Transactions');
        $cashbookMembersTable = $this->fetchTable('CashbookMembers');
        
        // Find the archived cashbook
        $cashbook = $cashbooksTable->find()
            ->where([
                'id' => $cashbookId,
                'user_id' => $userId,
                'is_archived' => 1
            ])
            ->first();
        
        if (!$cashbook) {
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Archived cashbook not found'
            ]));
        }
        
        $cashbookName = $cashbook->name;
        
        // Begin transaction
        $connection = $cashbooksTable->getConnection();
        $connection->begin();
        
        try {
            $transactionsTable->deleteAll(['cashbook_id' => $cashbookId]);
            
            $cashbookMembersTable->deleteAll(['cashbook_id' => $cashbookId]);
            
            if (!$cashbooksTable->delete($cashbook)) {
                throw new \Exception('Failed to delete cashbook');
            }
            
            $connection->commit();
                    
            return $this->response->withStringBody(json_encode([
                'success' => true,
                'message' => 'Cashbook and all its transactions permanently deleted',
                'cashbook_name' => $cashbookName
            ]));
            
        } catch (\Exception $e) {
            $connection->rollback();
            return $this->response->withStringBody(json_encode([
                'success' => false,
                'message' => 'Failed to delete cashbook: ' . $e->getMessage()
            ]));
        }
    }
}