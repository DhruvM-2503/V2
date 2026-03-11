<?php
declare(strict_types=1);

namespace App\Controller\Trait;
use Cake\ORM\TableRegistry;

/**
 * Permission Trait
 * 
 * Provides permission checking methods for controllers
 */
trait PermissionTrait
{
    protected function canAccessCashbook(int $cashbookId): bool
    {
        $userId = $this->Authentication->getIdentity()->id;
        
        $cashbooksTable = TableRegistry::getTableLocator()->get('Cashbooks');
        $cashbook = $cashbooksTable->find()
            ->where([
                'id' => $cashbookId,
                'is_archived' => 0  
            ])
            ->first();
        
        if (!$cashbook) {
            return false;
        }
        
        // Check ownership
        if ($this->isCashbookOwner($cashbookId)) {
            return true;
        }
        
        // Check membership with role
        $membersTable = TableRegistry::getTableLocator()->get('CashbookMembers');
        $membership = $membersTable->find()
            ->contain(['CashbookRoles'])
            ->where([
                'cashbook_id' => $cashbookId,
                'user_id' => $userId,
                'status IN' => ['active', 'accepted']
            ])
            ->first();
        
        if (!$membership || !$membership->cashbook_role) {
            return false;
        }
        
        // Get permissions - already decoded by entity
        $permissions = $membership->cashbook_role->permissions;
        return isset($permissions['can_view']) && $permissions['can_view'] === true;
    }

    /**
     * Check if user can perform specific action on a cashbook
     */
    protected function canPerformAction(int $cashbookId, string $action): bool
    {
        $userId = $this->Authentication->getIdentity()->id;
        
        // Owner can do everything
        if ($this->isCashbookOwner($cashbookId)) {
            return true;
        }
        
        $permissionMap = [
            'add' => 'can_add',
            'edit' => 'can_edit',
            'delete' => 'can_delete',
            'import' => 'can_import',
            'export' => 'can_export',
            'view_trash' => 'can_view_trash',
            'restore' => 'can_restore',
            'delete_permanently' => 'can_delete_permanently'
        ];
        
        $field = $permissionMap[$action] ?? null;
        if (!$field) {
            return false;
        }
        
        $membersTable = TableRegistry::getTableLocator()->get('CashbookMembers');
        $membership = $membersTable->find()
            ->contain(['CashbookRoles'])
            ->where([
                'cashbook_id' => $cashbookId,
                'user_id' => $userId,
                'status IN' => ['active', 'accepted']
            ])
            ->first();
        
        if (!$membership || !$membership->cashbook_role) {
            return false;
        }
        
        // Get permissions - already decoded by entity
        $permissions = $membership->cashbook_role->permissions;
        return isset($permissions[$field]) && $permissions[$field] === true;
    }

    /**
     * Get current user's permissions for a cashbook
     */
    protected function getCurrentPermissions(int $cashbookId)
    {
        $userId = $this->Authentication->getIdentity()->id;
        
        // Check if user is owner
        $cashbooksTable = TableRegistry::getTableLocator()->get('Cashbooks');
        $cashbook = $cashbooksTable->find()
            ->where(['id' => $cashbookId])
            ->first();
        
        if ($cashbook && $cashbook->user_id == $userId) {
            return [
                'can_view' => true,
                'can_add' => true,
                'can_edit' => true,
                'can_delete' => true,
                'can_import' => true,
                'can_export' => true,
                'can_view_trash' => true,
                'can_restore' => true,
                'can_delete_permanently' => true
            ];
        }
        
        $membersTable = TableRegistry::getTableLocator()->get('CashbookMembers');
        $membership = $membersTable->find()
            ->contain(['CashbookRoles'])
            ->where([
                'cashbook_id' => $cashbookId,
                'user_id' => $userId,
                'status IN' => ['active', 'accepted']
            ])
            ->first();
        
        if ($membership && $membership->cashbook_role) {
            // Get permissions - already decoded by entity
            $permissions = $membership->cashbook_role->permissions;
            return [
                'can_view' => $permissions['can_view'] ?? false,
                'can_add' => $permissions['can_add'] ?? false,
                'can_edit' => $permissions['can_edit'] ?? false,
                'can_delete' => $permissions['can_delete'] ?? false,
                'can_import' => $permissions['can_import'] ?? false,
                'can_export' => $permissions['can_export'] ?? false,
                'can_view_trash' => $permissions['can_view_trash'] ?? false,
                'can_restore' => $permissions['can_restore'] ?? false,
                'can_delete_permanently' => $permissions['can_delete_permanently'] ?? false
            ];
        }
        
        // Default - no permissions
        return [
            'can_view' => false,
            'can_add' => false,
            'can_edit' => false,
            'can_delete' => false,
            'can_import' => false,
            'can_export' => false,
            'can_view_trash' => false,
            'can_restore' => false,
            'can_delete_permanently' => false
        ];
    }

    /**
     * Get all cashbooks accessible to user (owned + shared)
     */
    protected function getAvailableCashbooks(): array
    {
        $userId = $this->Authentication->getIdentity()->id;
        
        $cashbooksTable = TableRegistry::getTableLocator()->get('Cashbooks');
        
        return $cashbooksTable->find()
            ->select(['Cashbooks.id', 'Cashbooks.name', 'Cashbooks.user_id', 'Cashbooks.is_archived'])
            ->contain(['Users'])
            ->leftJoinWith('CashbookMembers', function ($q) {
                return $q->contain(['CashbookRoles']);
            })
            ->where([
                'Cashbooks.is_archived' => 0,
                'OR' => [
                    'Cashbooks.user_id' => $userId,
                    [
                        'CashbookMembers.user_id' => $userId,
                        'CashbookMembers.status IN' => ['active', 'accepted'],
                        'Cashbooks.user_id !=' => $userId
                    ]
                ]
            ])
            ->groupBy(['Cashbooks.id'])
            ->order(['Cashbooks.name' => 'ASC'])
            ->toArray();
    }

    /**
     * Get complete membership information for a cashbook
     */
    protected function getCashbookMembership(int $cashbookId): ?array
    {
        $userId = $this->Authentication->getIdentity()->id;
        
        if ($this->isCashbookOwner($cashbookId)) {
            return [
                'is_owner' => true,
                'status' => 'active',
                'permissions' => [
                    'can_view' => true,
                    'can_add' => true,
                    'can_edit' => true,
                    'can_delete' => true,
                    'can_import' => true,
                    'can_export' => true,
                    'can_view_trash' => true,
                    'can_restore' => true,
                    'can_delete_permanently' => true,
                ]
            ];
        }
        
        $membersTable = TableRegistry::getTableLocator()->get('CashbookMembers');
        $membership = $membersTable->find()
            ->contain(['CashbookRoles'])
            ->where([
                'user_id' => $userId,
                'cashbook_id' => $cashbookId,
                'status IN' => ['active', 'accepted']
            ])
            ->first();
        
        if (!$membership) {
            return null;
        }
        
        $permissions = [];
        if ($membership->cashbook_role) {
            $permissions = json_decode($membership->cashbook_role->permissions, true);
        }
        
        return [
            'is_owner' => false,
            'status' => $membership->status,
            'membership' => $membership,
            'permissions' => $permissions
        ];
    }
}