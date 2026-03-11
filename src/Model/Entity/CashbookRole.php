<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * CashbookRole Entity
 *
 * @property int $id
 * @property string $role_name
 * @property string|array $permissions
 * @property \Cake\I18n\FrozenTime $created
 * @property \Cake\I18n\FrozenTime $modified
 *
 * @property \App\Model\Entity\CashbookMember[] $cashbook_members
 */
class CashbookRole extends Entity
{
    /**
     * Fields that can be mass assigned.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'role_name' => true,
        'permissions' => true,
        'created' => true,
        'modified' => true,
        'cashbook_members' => true,
    ];

    /**
     * Get permissions as array (automatically decodes JSON)
     *
     * @return array
     */
    protected function _getPermissions()
    {
        if (is_string($this->_fields['permissions'] ?? null)) {
            return json_decode($this->_fields['permissions'], true);
        }
        return $this->_fields['permissions'] ?? [];
    }

    /**
     * Set permissions as JSON (automatically encodes array to JSON)
     *
     * @param array|string $value
     * @return string
     */
    protected function _setPermissions($value)
    {
        if (is_array($value)) {
            return json_encode($value);
        }
        return $value;
    }

    /**
     * Check if role has a specific permission
     *
     * @param string $permission The permission field name (e.g., 'can_view', 'can_add')
     * @return bool
     */
    public function hasPermission(string $permission): bool
    {
        $permissions = $this->permissions;
        return isset($permissions[$permission]) && $permissions[$permission] === true;
    }

    /**
     * Check if role has multiple permissions (all required)
     *
     * @param array $permissions List of permission field names
     * @return bool
     */
    public function hasAllPermissions(array $permissions): bool
    {
        $rolePermissions = $this->permissions;
        
        foreach ($permissions as $permission) {
            if (!isset($rolePermissions[$permission]) || $rolePermissions[$permission] !== true) {
                return false;
            }
        }
        
        return true;
    }

    /**
     * Check if role has any of the specified permissions
     *
     * @param array $permissions List of permission field names
     * @return bool
     */
    public function hasAnyPermission(array $permissions): bool
    {
        $rolePermissions = $this->permissions;
        
        foreach ($permissions as $permission) {
            if (isset($rolePermissions[$permission]) && $rolePermissions[$permission] === true) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Get all permissions as array
     *
     * @return array
     */
    public function getAllPermissions(): array
    {
        return $this->permissions;
    }

    /**
     * Get permission value for specific field
     *
     * @param string $permission
     * @param mixed $default
     * @return mixed
     */
    public function getPermission(string $permission, $default = false)
    {
        $permissions = $this->permissions;
        return $permissions[$permission] ?? $default;
    }
}