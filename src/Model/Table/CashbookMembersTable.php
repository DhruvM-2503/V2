<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class CashbookMembersTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('cashbook_members');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Cashbooks', [
            'foreignKey' => 'cashbook_id',
            'joinType' => 'INNER',
        ]);

        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
            'joinType' => 'INNER',
        ]);

        $this->belongsTo('InvitedBy', [
            'className' => 'Users',
            'foreignKey' => 'invited_by',
            'propertyName' => 'invited_by_user',
        ]);

        $this->belongsTo('CashbookRoles', [
            'foreignKey' => 'role_id',
            'joinType' => 'LEFT',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('cashbook_id')
            ->requirePresence('cashbook_id', 'create')
            ->notEmptyString('cashbook_id');

        $validator
            ->integer('user_id')
            ->requirePresence('user_id', 'create')
            ->notEmptyString('user_id');

        $validator
            ->integer('role_id')
            ->requirePresence('role_id', 'create')
            ->notEmptyString('role_id');

        $validator
            ->scalar('status')
            ->maxLength('status', 50)
            ->requirePresence('status', 'create')
            ->notEmptyString('status')
            ->inList('status', ['pending', 'active', 'declined', 'removed', 'expired']);

        $validator
            ->integer('invited_by')
            ->allowEmptyString('invited_by');

        $validator
            ->dateTime('invited_at')
            ->allowEmptyDateTime('invited_at');

        $validator
            ->dateTime('joined_at')
            ->allowEmptyDateTime('joined_at');

        $validator
            ->dateTime('removed_at')
            ->allowEmptyDateTime('removed_at');

        return $validator;
    }

    // public function getPermissionsForMember($membershipId)
    // {
    //     $membership = $this->find()
    //         ->contain(['CashbookRoles'])
    //         ->where(['CashbookMembers.id' => $membershipId])
    //         ->first();
            
    //     if ($membership && $membership->cashbook_role) {
    //         return json_decode($membership->cashbook_role->permissions, true);
    //     }
        
    //     return [];
    // }


}