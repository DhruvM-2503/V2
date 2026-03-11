<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class CashbooksTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('cashbooks');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
            'joinType' => 'INNER',
        ]);

        $this->hasMany('Transactions', [
            'foreignKey' => 'cashbook_id',
            'dependent' => true,
            'cascadeCallbacks' => true,
        ]);

        $this->hasMany('CashbookMembers', [
            'foreignKey' => 'cashbook_id',
            'dependent' => true,
            'cascadeCallbacks' => true,
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('name')
            ->maxLength('name', 100)
            ->requirePresence('name', 'create')
            ->notEmptyString('name', 'Cashbook name is required');

        $validator
            ->boolean('is_archived')
            ->notEmptyString('is_archived');

        return $validator;
    }
}
