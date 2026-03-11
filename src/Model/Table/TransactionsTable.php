<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Transactions Model
 *
 * @property \App\Model\Table\CashbooksTable&\Cake\ORM\Association\BelongsTo $Cashbooks
 *
 * @method \App\Model\Entity\Transaction newEmptyEntity()
 * @method \App\Model\Entity\Transaction newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Transaction> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Transaction get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Transaction findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Transaction patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Transaction> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Transaction|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Transaction saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Transaction>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Transaction>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Transaction>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Transaction> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Transaction>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Transaction>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Transaction>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Transaction> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class TransactionsTable extends Table
{
    /**
     * Initialize method
     *
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('transactions');
        $this->setDisplayField('type');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->addBehavior('Timestamp', [
        'events' => [
            'Model.beforeSave' => [
                'created' => 'new',
                'modified' => 'always',
            ]
        ]
    ]);

        $this->belongsTo('Cashbooks', [
            'foreignKey' => 'cashbook_id',
            'joinType' => 'INNER',
        ]);

        $this->belongsTo('Categories', [
        'foreignKey' => 'category_id',
        'joinType' => 'LEFT', 
        ]);

        $this->belongsTo('CreatedByUser', [
        'className' => 'Users',
        'foreignKey' => 'created_by',
        'joinType' => 'LEFT',
        'propertyName' => 'created_by_user'
        ]);

        $this->belongsTo('ModifiedByUser', [
        'className' => 'Users',
        'foreignKey' => 'modified_by',
        'joinType' => 'LEFT',
        'propertyName' => 'modified_by_user'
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
            ->scalar('type')
            ->maxLength('type', 50)
            ->requirePresence('type', 'create')
            ->notEmptyString('type')
            ->inList('type', ['cashin', 'cashout']); 

        $validator
            ->decimal('amount')
            ->requirePresence('amount', 'create')
            ->notEmptyString('amount')
            ->greaterThan('amount', 0); 

        $validator
            ->date('transaction_date')
            ->requirePresence('transaction_date', 'create')
            ->notEmptyDate('transaction_date');

        $validator
            ->time('transaction_time')
            ->allowEmptyString('transaction_time');

        $validator
            ->scalar('remarks')
            ->allowEmptyString('remarks');

        $validator
            ->integer('cashbook_id')
            ->notEmptyString('cashbook_id');

        $validator
            ->decimal('balance')
            ->allowEmptyString('balance'); 

        $validator
            ->integer('category_id')
            ->allowEmptyString('category_id'); 

        return $validator;
    }

    /**
     * Returns a rules checker object that will be used for validating
     * application integrity.
     *
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function beforeSave($event, $entity, $options)
    {
        if ($entity->isNew() && empty($entity->transaction_time)) {
            $entity->transaction_time = date('H:i:s');
        }
        
        return true;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['cashbook_id'], 'Cashbooks'), ['errorField' => 'cashbook_id']);
        
        $rules->add(function ($entity, $options) {
            if (!empty($entity->category_id)) {
                $category = $this->Categories->find()
                    ->where(['id' => $entity->category_id])
                    ->first();
                return !empty($category);
            }
            return true;
        }, 'categoryExists', [
            'errorField' => 'category_id',
            'message' => 'The category does not exist'
        ]);

        return $rules;
    }

    /**
     * Build a filtered query for transactions
     *
     * @param int $cashbookId
     * @param array $filters
     * @return \Cake\ORM\Query
     */
    public function buildFilteredQuery(int $cashbookId, array $filters = [])
    {
        $query = $this->find()
            ->where([
                'Transactions.cashbook_id' => $cashbookId,
                'Transactions.deleted_at IS NULL'
            ])
            ->contain(['Categories', 'CreatedByUser', 'ModifiedByUser']);
        
        // Apply type filter
        if (!empty($filters['types'])) {
            $types = $filters['types'];
            if (is_array($types)) {
                $query->where(['Transactions.type IN' => $types]);
            } else {
                $query->where(['Transactions.type' => $types]);
            }
        }
        
        // Apply category filter
        if (!empty($filters['categories'])) {
            $categories = $filters['categories'];
            if (is_array($categories)) {
                $query->where(['Transactions.category_id IN' => $categories]);
            } else {
                $query->where(['Transactions.category_id' => $categories]);
            }
        }
        
        // Apply search filter
        if (!empty($filters['search']) && is_string($filters['search'])) {
            $query = $this->applySearchFilter($query, $filters['search']);
        }

        // ===== NEW: Apply amount filter =====
        if (!empty($filters['amount_operator']) && isset($filters['amount_value']) && $filters['amount_value'] !== '') {
            $operator = $filters['amount_operator'];
            $value = (float)$filters['amount_value'];
            
            switch ($operator) {
                case '>=':
                    $query->where(['Transactions.amount >=' => $value]);
                    break;
                case '<=':
                    $query->where(['Transactions.amount <=' => $value]);
                    break;
                case '=':
                    $query->where(['Transactions.amount' => $value]);
                    break;
            }
        }
        
        // Apply duration filter
        if (!empty($filters['duration']) && $filters['duration'] !== 'all') {
            $query = $this->applyDateFilter(
                $query, 
                $filters['duration'], 
                $filters['startDate'] ?? null, 
                $filters['endDate'] ?? null
            );
        }
        
        // Apply ordering
        $query->order([
            'Transactions.transaction_date' => 'DESC',
            'Transactions.transaction_time' => 'DESC',
            'Transactions.id' => 'DESC'
        ]);
        
        return $query;
    }

    /**
     * Apply search filter to query
     *
     * @param \Cake\ORM\Query $query
     * @param string $search
     * @return \Cake\ORM\Query
     */
    private function applySearchFilter($query, string $search)
    {
        $searchTerm = '%' . $search . '%';
        
        // Find category IDs that match the search term
        $categoryIds = $this->Categories->find()
            ->select(['id'])
            ->where(['Categories.name LIKE' => $searchTerm])
            ->all()
            ->extract('id')
            ->toArray();
        
        $conditions = ['OR' => []];
        $conditions['OR']['Transactions.remarks LIKE'] = $searchTerm;
        
        if (!empty($categoryIds)) {
            $conditions['OR']['Transactions.category_id IN'] = $categoryIds;
        }
        
        // Check if search term is numeric for amount matching
        if (is_numeric($search)) {
            // Convert amount to string for LIKE comparison
            // This will match amounts that START WITH the search term
            // e.g., searching "4" will match 4, 40, 400, 410, 45, etc.
            $conditions['OR'][] = "CAST(Transactions.amount AS CHAR) LIKE '" . $search . "%'";
        }
        
        return $query->where($conditions);
    }

    /**
     * Apply date filter to query
     *
     * @param \Cake\ORM\Query $query
     * @param string $duration
     * @param string|null $startDate
     * @param string|null $endDate
     * @return \Cake\ORM\Query
     */
    private function applyDateFilter($query, string $duration, $startDate = null, $endDate = null)
    {
        $now = new \Cake\I18n\FrozenDate();
        
        switch ($duration) {
            case 'today':
                $query->where(['Transactions.transaction_date' => $now->format('Y-m-d')]);
                break;
                
            case 'yesterday':
                $yesterday = $now->modify('-1 day');
                $query->where(['Transactions.transaction_date' => $yesterday->format('Y-m-d')]);
                break;
                
            case 'this_month':
                $query->where([
                    'Transactions.transaction_date >=' => $now->format('Y-m-01'),
                    'Transactions.transaction_date <=' => $now->format('Y-m-t')
                ]);
                break;
                
            case 'last_month':
                $lastMonth = $now->modify('-1 month');
                $query->where([
                    'Transactions.transaction_date >=' => $lastMonth->format('Y-m-01'),
                    'Transactions.transaction_date <=' => $lastMonth->format('Y-m-t')
                ]);
                break;
                
            case 'custom':
                if ($startDate && $endDate) {
                    $query->where([
                        'Transactions.transaction_date >=' => $startDate,
                        'Transactions.transaction_date <=' => $endDate
                    ]);
                } elseif ($startDate) {
                    $query->where(['Transactions.transaction_date' => $startDate]);
                } elseif ($endDate) {
                    $query->where(['Transactions.transaction_date' => $endDate]);
                }
                break;
        }
        
        return $query;
    }

    /**
     * Get summary totals for filtered transactions
     *
     * @param int $cashbookId
     * @param array $filters
     * @return array
     */
    public function getSummaryTotals(int $cashbookId, array $filters = [])
    {
        // Create base query with all filters EXCEPT type
        $baseQuery = $this->find()
            ->where([
                'Transactions.cashbook_id' => $cashbookId,
                'Transactions.deleted_at IS NULL'
            ]);
        
        // Apply category filter
        if (!empty($filters['categories'])) {
            $categories = $filters['categories'];
            if (is_array($categories)) {
                $baseQuery->where(['Transactions.category_id IN' => $categories]);
            } else {
                $baseQuery->where(['Transactions.category_id' => $categories]);
            }
        }
        
        // Apply search filter
        if (!empty($filters['search']) && is_string($filters['search'])) {
            $searchTerm = '%' . $filters['search'] . '%';
            
            $categoryIds = $this->Categories->find()
                ->select(['id'])
                ->where(['Categories.name LIKE' => $searchTerm])
                ->all()
                ->extract('id')
                ->toArray();
            
            $conditions = ['OR' => []];
            $conditions['OR']['Transactions.remarks LIKE'] = $searchTerm;
            
            if (!empty($categoryIds)) {
                $conditions['OR']['Transactions.category_id IN'] = $categoryIds;
            }
            
            // Check if search term is numeric for amount matching
            if (is_numeric($filters['search'])) {
                $conditions['OR'][] = "CAST(Transactions.amount AS CHAR) LIKE '" . $filters['search'] . "%'";
            }
            
            $baseQuery->where($conditions);
        }

        if (!empty($filters['amount_operator']) && isset($filters['amount_value']) && $filters['amount_value'] !== '') {
            $operator = $filters['amount_operator'];
            $value = (float)$filters['amount_value'];
            
            switch ($operator) {
                case '>=':
                    $baseQuery->where(['Transactions.amount >=' => $value]);
                    break;
                case '<=':
                    $baseQuery->where(['Transactions.amount <=' => $value]);
                    break;
                case '=':
                    $baseQuery->where(['Transactions.amount' => $value]);
                    break;
            }
        }
        
        // Apply duration filter
        if (!empty($filters['duration']) && $filters['duration'] !== 'all') {
            $now = new \Cake\I18n\FrozenDate();
            
            switch ($filters['duration']) {
                case 'today':
                    $baseQuery->where(['Transactions.transaction_date' => $now->format('Y-m-d')]);
                    break;
                case 'yesterday':
                    $yesterday = $now->modify('-1 day');
                    $baseQuery->where(['Transactions.transaction_date' => $yesterday->format('Y-m-d')]);
                    break;
                case 'this_month':
                    $baseQuery->where([
                        'Transactions.transaction_date >=' => $now->format('Y-m-01'),
                        'Transactions.transaction_date <=' => $now->format('Y-m-t')
                    ]);
                    break;
                case 'last_month':
                    $lastMonth = $now->modify('-1 month');
                    $baseQuery->where([
                        'Transactions.transaction_date >=' => $lastMonth->format('Y-m-01'),
                        'Transactions.transaction_date <=' => $lastMonth->format('Y-m-t')
                    ]);
                    break;
                case 'custom':
                    if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
                        $baseQuery->where([
                            'Transactions.transaction_date >=' => $filters['startDate'],
                            'Transactions.transaction_date <=' => $filters['endDate']
                        ]);
                    } elseif (!empty($filters['startDate'])) {
                        $baseQuery->where(['Transactions.transaction_date' => $filters['startDate']]);
                    } elseif (!empty($filters['endDate'])) {
                        $baseQuery->where(['Transactions.transaction_date' => $filters['endDate']]);
                    }
                    break;
            }
        }
        
        // Determine which types to show based on type filter
        $showCashIn = true;
        $showCashOut = true;
        
        if (!empty($filters['types'])) {
            if (is_array($filters['types'])) {
                $showCashIn = in_array('cashin', $filters['types']);
                $showCashOut = in_array('cashout', $filters['types']);
            } else {
                $showCashIn = ($filters['types'] === 'cashin');
                $showCashOut = ($filters['types'] === 'cashout');
            }
        }
        
        // Calculate Cash In
        $totalCashIn = 0;
        if ($showCashIn) {
            $cashInQuery = clone $baseQuery;
            $cashInQuery->andWhere(['Transactions.type' => 'cashin']);
            $cashInTransactions = $cashInQuery->all();
            foreach ($cashInTransactions as $transaction) {
                $totalCashIn += $transaction->amount;
            }
        }
        
        // Calculate Cash Out
        $totalCashOut = 0;
        if ($showCashOut) {
            $cashOutQuery = clone $baseQuery;
            $cashOutQuery->andWhere(['Transactions.type' => 'cashout']);
            $cashOutTransactions = $cashOutQuery->all();
            foreach ($cashOutTransactions as $transaction) {
                $totalCashOut += $transaction->amount;
            }
        }
        
        $netBalance = $totalCashIn - $totalCashOut;
        
        return [
            'cashIn' => $totalCashIn,
            'cashOut' => $totalCashOut,
            'netBalance' => $netBalance
        ];
    }

    /**
     * Get opening balance (balance before the filtered date range)
     *
     * @param int $cashbookId
     * @param array $filters
     * @return float
     */
    public function getOpeningBalance(int $cashbookId, array $filters = [])
    {
        // Determine the start date from filters
        $startDate = null;
        
        if (!empty($filters['duration'])) {
            $now = new \Cake\I18n\FrozenDate();
            
            switch ($filters['duration']) {
                case 'today':
                    $startDate = $now->format('Y-m-d');
                    break;
                case 'yesterday':
                    $startDate = $now->modify('-1 day')->format('Y-m-d');
                    break;
                case 'this_month':
                    $startDate = $now->format('Y-m-01');
                    break;
                case 'last_month':
                    $lastMonth = $now->modify('-1 month');
                    $startDate = $lastMonth->format('Y-m-01');
                    break;
                case 'custom':
                    if (!empty($filters['startDate'])) {
                        $startDate = $filters['startDate'];
                    } elseif (!empty($filters['endDate'])) {
                        // If only end date, get transaction before that date
                        $startDate = $filters['endDate'];
                    }
                    break;
            }
        }
        
        if (!$startDate) {
            return 0;
        }
        
        // Find the last transaction before the start date
        $lastTransaction = $this->find()
            ->where([
                'Transactions.cashbook_id' => $cashbookId,
                'Transactions.deleted_at IS NULL',
                'Transactions.transaction_date <' => $startDate
            ])
            ->order([
                'Transactions.transaction_date' => 'DESC',
                'Transactions.transaction_time' => 'DESC',
                'Transactions.id' => 'DESC'
            ])
            ->first();
        
        return $lastTransaction ? (float)$lastTransaction->balance : 0;
    }

    /**
     * Get the last transaction in the filtered dataset
     *
     * @param int $cashbookId
     * @param array $filters
     * @return \App\Model\Entity\Transaction|null
     */
    public function getLastTransactionInFilter(int $cashbookId, array $filters = [])
    {
        $query = $this->find()
            ->where([
                'Transactions.cashbook_id' => $cashbookId,
                'Transactions.deleted_at IS NULL'
            ]);
        
        // Apply all filters (including date filters) to get the filtered dataset
        if (!empty($filters['types'])) {
            $types = $filters['types'];
            if (is_array($types)) {
                $query->where(['Transactions.type IN' => $types]);
            } else {
                $query->where(['Transactions.type' => $types]);
            }
        }
        
        if (!empty($filters['categories'])) {
            $categories = $filters['categories'];
            if (is_array($categories)) {
                $query->where(['Transactions.category_id IN' => $categories]);
            } else {
                $query->where(['Transactions.category_id' => $categories]);
            }
        }
        
        if (!empty($filters['search']) && is_string($filters['search'])) {
            $searchTerm = '%' . $filters['search'] . '%';
            
            $categoryIds = $this->Categories->find()
                ->select(['id'])
                ->where(['Categories.name LIKE' => $searchTerm])
                ->all()
                ->extract('id')
                ->toArray();
            
            $conditions = ['OR' => []];
            $conditions['OR']['Transactions.remarks LIKE'] = $searchTerm;
            
            if (!empty($categoryIds)) {
                $conditions['OR']['Transactions.category_id IN'] = $categoryIds;
            }
            
            if (is_numeric($filters['search'])) {
                $conditions['OR'][] = "CAST(Transactions.amount AS CHAR) LIKE '" . $filters['search'] . "%'";
            }
            
            $query->where($conditions);
        }

        // ==== amount filter =====
        if (!empty($filters['amount_operator']) && isset($filters['amount_value']) && $filters['amount_value'] !== '') {
            $operator = $filters['amount_operator'];
            $value = (float)$filters['amount_value'];
            
            switch ($operator) {
                case '>=':
                    $query->where(['Transactions.amount >=' => $value]);
                    break;
                case '<=':
                    $query->where(['Transactions.amount <=' => $value]);
                    break;
                case '=':
                    $query->where(['Transactions.amount' => $value]);
                    break;
            }
        }
        
        // Apply date filters (same logic as in buildFilteredQuery)
        if (!empty($filters['duration']) && $filters['duration'] !== 'all') {
            $now = new \Cake\I18n\FrozenDate();
            
            switch ($filters['duration']) {
                case 'today':
                    $query->where(['Transactions.transaction_date' => $now->format('Y-m-d')]);
                    break;
                case 'yesterday':
                    $yesterday = $now->modify('-1 day');
                    $query->where(['Transactions.transaction_date' => $yesterday->format('Y-m-d')]);
                    break;
                case 'this_month':
                    $query->where([
                        'Transactions.transaction_date >=' => $now->format('Y-m-01'),
                        'Transactions.transaction_date <=' => $now->format('Y-m-t')
                    ]);
                    break;
                case 'last_month':
                    $lastMonth = $now->modify('-1 month');
                    $query->where([
                        'Transactions.transaction_date >=' => $lastMonth->format('Y-m-01'),
                        'Transactions.transaction_date <=' => $lastMonth->format('Y-m-t')
                    ]);
                    break;
                case 'custom':
                    if (!empty($filters['startDate']) && !empty($filters['endDate'])) {
                        $query->where([
                            'Transactions.transaction_date >=' => $filters['startDate'],
                            'Transactions.transaction_date <=' => $filters['endDate']
                        ]);
                    } elseif (!empty($filters['startDate'])) {
                        $query->where(['Transactions.transaction_date' => $filters['startDate']]);
                    } elseif (!empty($filters['endDate'])) {
                        $query->where(['Transactions.transaction_date' => $filters['endDate']]);
                    }
                    break;
            }
        }
        
        // Get the last transaction in the filtered dataset
        return $query
            ->order([
                'Transactions.transaction_date' => 'DESC',
                'Transactions.transaction_time' => 'DESC',
                'Transactions.id' => 'DESC'
            ])
            ->first();
    }
}