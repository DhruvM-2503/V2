<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\ORM\TableRegistry;

class CollaborationController extends AppController
{
    /**
     * Initialization hook method.
     */
    public function initialize(): void
    {
        parent::initialize();
    }

    /**
     * Collaboration Hub - Single page for all collaboration actions
     */
    public function index()
    {
        $userId = $this->Authentication->getIdentity()->id;
        
        // Get table instances
        $cashbooksTable = TableRegistry::getTableLocator()->get('Cashbooks');
        $membersTable = TableRegistry::getTableLocator()->get('CashbookMembers');
        $usersTable = TableRegistry::getTableLocator()->get('Users');
        
        // ===== 1. Get user's own cashbooks (where user is owner) =====
        $myCashbooks = $cashbooksTable->find()
            ->where(['user_id' => $userId, 'is_archived' => 0])
            ->order(['name' => 'ASC'])
            ->toArray();
        
        // ===== 2. Get members for each of my cashbooks =====
        $cashbookMembers = [];
        foreach ($myCashbooks as $cashbook) {
            $members = $membersTable->find()
                ->contain(['Users', 'CashbookRoles'])
                ->where([
                    'CashbookMembers.cashbook_id' => $cashbook->id,
                    'CashbookMembers.status IN' => ['active', 'accepted'],
                    'CashbookMembers.user_id !=' => $userId // Exclude owner
                ])
                ->order(['CashbookMembers.joined_at' => 'ASC'])
                ->toArray();
            
            $cashbookMembers[$cashbook->id] = $members;
        }
        
        // ===== 3. Get cashbooks shared with me (where user is member) =====
        $sharedCashbooks = $this->getAvailableCashbooks();
        // Filter out own cashbooks
        $sharedCashbooks = array_filter($sharedCashbooks, function($cashbook) use ($userId) {
            return $cashbook->user_id != $userId;
        });
        
        // Add member count and owner info to shared cashbooks
        foreach ($sharedCashbooks as &$cashbook) {
            // Get owner info
            $cashbook->user = $usersTable->get($cashbook->user_id, [
                'fields' => ['id', 'username', 'email']
            ]);
            
            // Get member count
            $cashbook->member_count = $membersTable->find()
                ->where([
                    'cashbook_id' => $cashbook->id,
                    'status IN' => ['active', 'accepted']
                ])
                ->count();
        }
        
        // ===== 4. Get PENDING invitations only =====
        // Received pending invitations
        $receivedInvitations = $membersTable->find()
            ->contain([
                'Cashbooks', 
                'InvitedBy' => function ($q) {
                    return $q->select(['id', 'username', 'email']);
                },
                'CashbookRoles'
            ])
            ->where([
                'CashbookMembers.user_id' => $userId,
                'CashbookMembers.status' => 'pending'
            ])
            ->order(['CashbookMembers.invited_at' => 'DESC'])
            ->toArray();
        
        // Sent pending invitations
        $sentInvitations = $membersTable->find()
            ->contain([
                'Cashbooks', 
                'Users' => function ($q) {
                    return $q->select(['id', 'username', 'email']);
                },
                'CashbookRoles'
            ])
            ->where([
                'CashbookMembers.invited_by' => $userId,
                'CashbookMembers.status' => 'pending'
            ])
            ->order(['CashbookMembers.invited_at' => 'DESC'])
            ->toArray();
        
        // ===== 5. Get all users for invitation dropdown (excluding self) =====
        $allUsers = $usersTable->find('list', [
            'keyField' => 'id',
            'valueField' => function ($user) {
                return $user->username . ' (' . $user->email . ')';
            }
        ])
        ->where(['id !=' => $userId])
        ->order(['username' => 'ASC'])
        ->toArray();
        
        // Mark notification as read when viewing
        $this->markInvitationNotificationsRead($userId);
        
        // Set all data to view
        $this->set(compact(
            'myCashbooks',
            'cashbookMembers',
            'sharedCashbooks',
            'receivedInvitations',
            'sentInvitations',
            'allUsers'
        ));
    }

    /**
     * Shared Cashbooks with current user
     */
    public function sharedWithMe()
    {
        $userId = $this->Authentication->getIdentity()->id;
        
        $cashbooksTable = TableRegistry::getTableLocator()->get('Cashbooks');
        
        $allCashbooks = $this->getAvailableCashbooks();
        
        $myCashbooks = [];
        $sharedWithMe = [];
        
        foreach ($allCashbooks as $cashbook) {
            if ($cashbook->user_id == $userId) {
                $myCashbooks[] = $cashbook;
            } else {
                $sharedWithMe[] = $cashbook;
            }
        }
        
        foreach ($sharedWithMe as &$cashbook) {
            $membersTable = TableRegistry::getTableLocator()->get('CashbookMembers');
            
            $membership = $membersTable->find()
                ->contain(['Users', 'CashbookRoles'])
                ->where([
                    'CashbookMembers.user_id' => $userId,
                    'CashbookMembers.cashbook_id' => $cashbook->id,
                    'CashbookMembers.status IN' => ['active', 'accepted']
                ])
                ->first();
            
            $cashbook->membership = $membership;
            
            // Get owner info
            $cashbook->user = $cashbooksTable->Users->find()
                ->where(['id' => $cashbook->user_id])
                ->select(['id', 'username', 'email'])
                ->first();
                
            // Get member count
            $cashbook->member_count = $membersTable->find()
                ->where([
                    'cashbook_id' => $cashbook->id,
                    'status IN' => ['active', 'accepted']
                ])
                ->count();
        }
        
        $this->set(compact('myCashbooks', 'sharedWithMe'));
    }

    /**
     * Manage members for a cashbook
     */
    public function members($cashbookId = null)
    {
        $this->set('cashbookId', $cashbookId);
        if (!$cashbookId) {
            $cashbooksTable = TableRegistry::getTableLocator()->get('Cashbooks');
            
            // Get all user's cashbooks for the dropdown
            $userCashbooks = $cashbooksTable->find()
                ->where(['user_id' => $this->Authentication->getIdentity()->id])
                ->order(['name' => 'ASC'])
                ->toArray();
            
            $this->set(compact('userCashbooks'));
            return;
        }
        
        // Must be owner to manage members
        if (!$this->isCashbookOwner((int)$cashbookId)) {
            $this->Flash->error('Only cashbook owners can manage members.');
            return $this->redirect(['action' => 'sharedWithMe']);
        }
        
        $cashbooksTable = TableRegistry::getTableLocator()->get('Cashbooks');
        $cashbook = $cashbooksTable->get($cashbookId, ['contain' => ['Users']]);
        
        // Get members EXCLUDING the owner
        $membersTable = TableRegistry::getTableLocator()->get('CashbookMembers');
        $members = $membersTable->find()
            ->contain(['Users', 'InvitedBy', 'CashbookRoles'])
            ->where([
                'CashbookMembers.cashbook_id' => $cashbookId,
                'CashbookMembers.status IN' => ['active', 'accepted'],
                'CashbookMembers.user_id !=' => $cashbook->user_id
            ])
            ->order(['CashbookMembers.joined_at' => 'ASC'])
            ->toArray();
        
        $userCashbooks = $cashbooksTable->find()
            ->where(['user_id' => $this->Authentication->getIdentity()->id])
            ->order(['name' => 'ASC'])
            ->toArray();
        
        $this->set(compact('cashbook', 'members', 'userCashbooks', 'cashbookId'));
    }

    /**
     * Send invitation to join cashbook
     */
    public function invite($cashbookId = null)
    {
        if ($this->request->is('post')) {
            $data = $this->request->getData();
            
            // Get cashbook_id from POST data if not in URL
            if (!$cashbookId) {
                $cashbookId = $data['cashbook_id'] ?? null;
            }
            
            $userId = $data['user_id'] ?? null;
            
            if (!$cashbookId || !$userId) {
                $this->Flash->error('Invalid request. Missing cashbook or user.');
                return $this->redirect(['action' => 'index']);
            }
            
            // Check if user is owner of this cashbook
            if (!$this->isCashbookOwner((int)$cashbookId)) {
                $this->Flash->error('Only cashbook owners can invite members.');
                return $this->redirect(['action' => 'index']);
            }
            
            if ($userId == $this->Authentication->getIdentity()->id) {
                $this->Flash->error('You cannot invite yourself.');
                return $this->redirect(['action' => 'index']);
            }
            
            // Check if user exists
            $usersTable = TableRegistry::getTableLocator()->get('Users');
            $user = $usersTable->get($userId);
            
            if (!$user) {
                $this->Flash->error('Selected user does not exist.');
                return $this->redirect(['action' => 'index']);
            }
            
            // Check if already a member
            $membersTable = TableRegistry::getTableLocator()->get('CashbookMembers');
            $existing = $membersTable->find()
                ->where([
                    'cashbook_id' => $cashbookId,
                    'user_id' => $userId,
                    'status IN' => ['active', 'pending', 'accepted']
                ])
                ->first();
                
            if ($existing) {
                $this->Flash->error('This user is already invited or is already a member.');
                return $this->redirect(['action' => 'index']);
            }
            
            // Get member role ID
            $rolesTable = TableRegistry::getTableLocator()->get('CashbookRoles');
            $memberRole = $rolesTable->find()
                ->where(['role_name' => 'member'])
                ->first();
                
            if (!$memberRole) {
                $this->Flash->error('Member role not found in system.');
                return $this->redirect(['action' => 'index']);
            }
            
            // Create invitation
            $invitation = $membersTable->newEmptyEntity();
            $invitation->cashbook_id = $cashbookId;
            $invitation->user_id = $userId;
            $invitation->role_id = $memberRole->id;
            $invitation->status = 'pending';
            $invitation->invited_by = $this->Authentication->getIdentity()->id;
            $invitation->invited_at = new \DateTime();
            
            if ($membersTable->save($invitation)) {
                // Get cashbook for notification
                $cashbook = TableRegistry::getTableLocator()->get('Cashbooks')->get($cashbookId);
                
                // Create notification for the invited user
                $inviterName = $this->Authentication->getIdentity()->username ?: $this->Authentication->getIdentity()->email;
                $this->createNotification(
                    (int)$userId,
                    'invitation',
                    "{$inviterName} invited you to join cashbook: {$cashbook->name}",
                    ['controller' => 'Collaboration', 'action' => 'index'] // Changed to index
                );
                
                $this->Flash->success('Invitation sent successfully.');
                return $this->redirect(['action' => 'index']); // Changed to index
            } else {
                $this->Flash->error('Failed to send invitation. Please try again.');
                return $this->redirect(['action' => 'index']); // Changed to index
            }
        }
        
        // If not POST, redirect to index
        return $this->redirect(['action' => 'index']);
    }

    /**
     * View and manage invitations
     */
    public function invitations()
    {
        $userId = $this->Authentication->getIdentity()->id;
        
        $membersTable = TableRegistry::getTableLocator()->get('CashbookMembers');
        
        $received = $membersTable->find()
            ->contain([
                'Cashbooks', 
                'InvitedBy' => function ($q) {
                    return $q->select(['id', 'username', 'email']);
                },
                'CashbookRoles'
            ])
            ->where([
                'CashbookMembers.user_id' => $userId
            ])
            ->order(['CashbookMembers.invited_at' => 'DESC'])
            ->toArray();
        
        $sent = $membersTable->find()
            ->contain([
                'Cashbooks', 
                'Users' => function ($q) {
                    return $q->select(['id', 'username', 'email']);
                },
                'CashbookRoles'
            ])
            ->where([
                'CashbookMembers.invited_by' => $userId
            ])
            ->order(['CashbookMembers.invited_at' => 'DESC'])
            ->toArray();

        $this->markInvitationNotificationsRead((int)$userId);
        
        $this->set(compact('received', 'sent'));
    }

    /**
     * Accept an invitation
     */
    public function acceptInvitation($membershipId)
    {
        $membersTable = TableRegistry::getTableLocator()->get('CashbookMembers');
        
        $invitation = $membersTable->find()
            ->contain(['Cashbooks', 'InvitedBy'])
            ->where([
                'CashbookMembers.id' => $membershipId,
                'CashbookMembers.user_id' => $this->Authentication->getIdentity()->id,
                'CashbookMembers.status' => 'pending'
            ])
            ->first();
        
        if (!$invitation) {
            $this->Flash->error('Invalid invitation.');
            return $this->redirect(['action' => 'index']);
        }
        
        // Double-check the user is not the owner
        $cashbooksTable = TableRegistry::getTableLocator()->get('Cashbooks');
        $cashbook = $cashbooksTable->get($invitation->cashbook_id);
        
        if ($cashbook->user_id == $this->Authentication->getIdentity()->id) {
            $this->Flash->error('You cannot accept an invitation to your own cashbook.');
            return $this->redirect(['action' => 'index']);
        }
        
        $invitation->status = 'accepted';
        $invitation->joined_at = new \DateTime();
        
        if ($membersTable->save($invitation)) {
            // Create notification for inviter
            $accepterName = $this->Authentication->getIdentity()->username ?: $this->Authentication->getIdentity()->email;
            $this->createNotification(
                $invitation->invited_by,
                'invitation_accepted',
                "{$accepterName} accepted your invitation to join: {$invitation->cashbook->name}",
                ['controller' => 'Collaboration', 'action' => 'index']
            );

            $this->markInvitationNotificationsRead($this->Authentication->getIdentity()->id, (int)$membershipId);
            $this->markInvitationNotificationsRead($invitation->invited_by, (int)$membershipId);
            
            $this->Flash->success('You have successfully joined the cashbook: ' . $invitation->cashbook->name);
            
            return $this->redirect(['action' => 'index']);
        }
        
        $this->Flash->error('Failed to accept invitation.');
        return $this->redirect(['action' => 'index']);
    }

    /**
     * Decline an invitation
     */
    public function declineInvitation($membershipId)
    {
        $membersTable = TableRegistry::getTableLocator()->get('CashbookMembers');
        
        $invitation = $membersTable->find()
            ->contain(['Cashbooks'])
            ->where([
                'CashbookMembers.id' => $membershipId,
                'CashbookMembers.user_id' => $this->Authentication->getIdentity()->id,
                'CashbookMembers.status' => 'pending'
            ])
            ->first();
        
        if (!$invitation) {
            $this->Flash->error('Invalid invitation.');
            return $this->redirect(['action' => 'index']);
        }
        
        $invitation->status = 'declined';
        
        if ($membersTable->save($invitation)) {
            $declinerName = $this->Authentication->getIdentity()->username ?: $this->Authentication->getIdentity()->email;
            $this->createNotification(
                $invitation->invited_by,
                'invitation_declined',
                "{$declinerName} declined your invitation to join: {$invitation->cashbook->name}",
                ['controller' => 'Collaboration', 'action' => 'index']
            );
            
            $this->markInvitationNotificationsRead($this->Authentication->getIdentity()->id, (int)$membershipId);
            $this->markInvitationNotificationsRead($invitation->invited_by, (int)$membershipId);
            
            $this->Flash->success('Invitation declined.');
        } else {
            $this->Flash->error('Failed to decline invitation.');
        }
        
        return $this->redirect(['action' => 'index']);
    }

    /**
     * Cancel a sent invitation
     */
    public function cancelInvitation($id)
    {
        $membersTable = TableRegistry::getTableLocator()->get('CashbookMembers');
        
        $invitation = $membersTable->get($id);
        
        // Check if user is the one who sent the invitation
        if ($invitation->invited_by != $this->Authentication->getIdentity()->id) {
            $this->Flash->error('You can only cancel invitations you sent.');
            return $this->redirect(['action' => 'index']);
        }
        
        if ($invitation->status != 'pending') {
            $this->Flash->error('Only pending invitations can be cancelled.');
            return $this->redirect(['action' => 'index']);
        }
        
        $invitation->status = 'cancelled';
        
        if ($membersTable->save($invitation)) {
            $this->markInvitationNotificationsRead($this->Authentication->getIdentity()->id, (int)$id);
            $this->markInvitationNotificationsRead($invitation->user_id, (int)$id);
            $this->Flash->success('Invitation cancelled.');
        } else {
            $this->Flash->error('Failed to cancel invitation. Please try again.');
        }
        
        return $this->redirect(['action' => 'index']);
    }

    /**
     * Remove a member from cashbook
     */
    public function removeMember($membershipId)
    {
        $membersTable = TableRegistry::getTableLocator()->get('CashbookMembers');
        $membership = $membersTable->get($membershipId, ['contain' => ['Users']]);
        
        // Check if current user is cashbook owner
        if (!$this->isCashbookOwner((int)$membership->cashbook_id)) {
            $this->Flash->error('Only cashbook owners can remove members.');
            return $this->redirect(['action' => 'index']); // Changed to index
        }
        
        // Don't allow removing yourself
        if ($membership->user_id == $this->Authentication->getIdentity()->id) {
            $this->Flash->error('You cannot remove yourself as the owner.');
            return $this->redirect(['action' => 'index']); // Changed to index
        }
        
        $membership->status = 'removed';
        $membership->removed_at = new \DateTime();
        
        if ($membersTable->save($membership)) {
            $this->Flash->success('Member removed successfully.');
        } else {
            $this->Flash->error('Failed to remove member. Please try again.');
        }
        
        return $this->redirect(['action' => 'index']); // Changed to index
    }

    /**
     * Leave a cashbook
     */
    public function leave($cashbookId)
    {
        $userId = $this->Authentication->getIdentity()->id;
        
        // Check if user is owner
        if ($this->isCashbookOwner((int)$cashbookId)) {
            $this->Flash->error('Owners cannot leave their cashbook.');
            return $this->redirect(['action' => 'index']); // Changed to index
        }
        
        $membersTable = TableRegistry::getTableLocator()->get('CashbookMembers');
        $membership = $membersTable->find()
            ->where([
                'cashbook_id' => $cashbookId,
                'user_id' => $userId,
                'status IN' => ['active', 'accepted'] // Fixed: check both statuses
            ])
            ->first();
        
        if (!$membership) {
            $this->Flash->error('You are not a member of this cashbook.');
            return $this->redirect(['action' => 'index']); // Changed to index
        }
        
        $membership->status = 'removed';
        $membership->removed_at = new \DateTime();
        
        if ($membersTable->save($membership)) {
            $this->Flash->success('You have left the cashbook.');
        } else {
            $this->Flash->error('Failed to leave cashbook. Please try again.');
        }
        
        return $this->redirect(['action' => 'index']); // Changed to index
    }
}