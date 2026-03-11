<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class CashbookMember extends Entity
{
    protected array $_accessible = [
        'cashbook_id' => true,
        'user_id' => true,
        'role_id' => true,
        'status' => true,
        'invited_by' => true,
        'invited_at' => true,
        'joined_at' => true,
        'removed_at' => true,
        'created' => true,
        'modified' => true,
        
        'cashbook' => true,
        'user' => true,
        'invited_by_user' => true,
        'cashbook_role' => true,
    ];

    /**
     * Check if member has a specific permission via their role
     *
     * @param string $permission
     * @return bool
     */
    public function hasPermission(string $permission): bool
    {
        $permissionMap = [
            'view' => 'can_view',
            'add' => 'can_add',
            'edit' => 'can_edit',
            'delete' => 'can_delete',
            'import' => 'can_import',
            'export' => 'can_export',
            'view_trash' => 'can_view_trash',
            'restore' => 'can_restore',
            'delete_permanently' => 'can_delete_permanently',
        ];
        
        if (!isset($permissionMap[$permission])) {
            return false;
        }
        
        $field = $permissionMap[$permission];
        
        // Get permissions from associated role
        if ($this->cashbook_role && $this->cashbook_role->permissions) {
            $permissions = is_string($this->cashbook_role->permissions) 
                ? json_decode($this->cashbook_role->permissions, true) 
                : $this->cashbook_role->permissions;
                
            return isset($permissions[$field]) && $permissions[$field] === true;
        }
        
        return false;
    }

    /**
     * Get all permissions as array from the associated role
     *
     * @return array
     */
    public function getPermissionsArray(): array
    {
        $defaultPermissions = [
            'view' => false,
            'add' => false,
            'edit' => false,
            'delete' => false,
            'import' => false,
            'export' => false,
            'view_trash' => false,
            'restore' => false,
            'delete_permanently' => false,
        ];
        
        if ($this->cashbook_role && $this->cashbook_role->permissions) {
            $permissions = is_string($this->cashbook_role->permissions) 
                ? json_decode($this->cashbook_role->permissions, true) 
                : $this->cashbook_role->permissions;
                
            // Map from can_* format to simple keys
            return [
                'view' => $permissions['can_view'] ?? false,
                'add' => $permissions['can_add'] ?? false,
                'edit' => $permissions['can_edit'] ?? false,
                'delete' => $permissions['can_delete'] ?? false,
                'import' => $permissions['can_import'] ?? false,
                'export' => $permissions['can_export'] ?? false,
                'view_trash' => $permissions['can_view_trash'] ?? false,
                'restore' => $permissions['can_restore'] ?? false,
                'delete_permanently' => $permissions['can_delete_permanently'] ?? false,
            ];
        }
        
        return $defaultPermissions;
    }
}