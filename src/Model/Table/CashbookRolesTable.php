<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * CashbookRoles Model
 *
 * @property \App\Model\Table\CashbookMembersTable&\Cake\ORM\Association\HasMany $CashbookMembers
 *
 * @method \App\Model\Entity\CashbookRole newEmptyEntity()
 * @method \App\Model\Entity\CashbookRole newEntity(array $data, array $options = [])
 * @method \App\Model\Entity\CashbookRole[] newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\CashbookRole get($primaryKey, $options = [])
 * @method \App\Model\Entity\CashbookRole findOrCreate($search, ?callable $callback = null, $options = [])
 * @method \App\Model\Entity\CashbookRole patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method \App\Model\Entity\CashbookRole[] patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\CashbookRole|false save(\Cake\Datasource\EntityInterface $entity, $options = [])
 * @method \App\Model\Entity\CashbookRole saveOrFail(\Cake\Datasource\EntityInterface $entity, $options = [])
 * @method \App\Model\Entity\CashbookRole[]|\Cake\Datasource\ResultSetInterface|false saveMany(iterable $entities, $options = [])
 * @method \App\Model\Entity\CashbookRole[]|\Cake\Datasource\ResultSetInterface saveManyOrFail(iterable $entities, $options = [])
 * @method \App\Model\Entity\CashbookRole[]|\Cake\Datasource\ResultSetInterface|false deleteMany(iterable $entities, $options = [])
 * @method \App\Model\Entity\CashbookRole[]|\Cake\Datasource\ResultSetInterface deleteManyOrFail(iterable $entities, $options = [])
 */
class CashbookRolesTable extends Table
{
    /**
     * Initialize method
     *
     * @param array $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('cashbook_roles');
        $this->setDisplayField('role_name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->hasMany('CashbookMembers', [
            'foreignKey' => 'role_id',
            'joinType' => 'INNER',
        ]);
    }

    /**
     * Default validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('id')
            ->allowEmptyString('id', null, 'create');

        $validator
            ->scalar('role_name')
            ->maxLength('role_name', 50)
            ->requirePresence('role_name', 'create')
            ->notEmptyString('role_name')
            ->add('role_name', 'unique', [
                'rule' => 'validateUnique',
                'provider' => 'table',
                'message' => 'This role name already exists.'
            ]);

        $validator
            ->requirePresence('permissions', 'create')
            ->notEmptyString('permissions');

        return $validator;
    }

    /**
     * Returns the default owner role
     *
     * @return \App\Model\Entity\CashbookRole|null
     */
    public function getOwnerRole()
    {
        return $this->find()
            ->where(['role_name' => 'owner'])
            ->first();
    }

    /**
     * Returns the default member role
     *
     * @return \App\Model\Entity\CashbookRole|null
     */
    public function getMemberRole()
    {
        return $this->find()
            ->where(['role_name' => 'member'])
            ->first();
    }

    /**
     * Get role by name
     *
     * @param string $roleName
     * @return \App\Model\Entity\CashbookRole|null
     */
    public function getRoleByName(string $roleName)
    {
        return $this->find()
            ->where(['role_name' => $roleName])
            ->first();
    }

    /**
     * Get all permissions for a role
     *
     * @param int $roleId
     * @return array
     */
    public function getPermissions(int $roleId): array
    {
        $role = $this->get($roleId);
        return json_decode($role->permissions, true) ?? [];
    }

    /**
     * Check if role has specific permission
     *
     * @param int $roleId
     * @param string $permission
     * @return bool
     */
    public function roleHasPermission(int $roleId, string $permission): bool
    {
        $permissions = $this->getPermissions($roleId);
        return isset($permissions[$permission]) && $permissions[$permission] === true;
    }
}