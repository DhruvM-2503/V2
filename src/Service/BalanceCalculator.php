<?php
declare(strict_types=1);

namespace App\Service;

use Cake\ORM\Locator\LocatorAwareTrait;
// use Cake\Datasource\ConnectionManager;

class BalanceCalculator
{
    use LocatorAwareTrait;
    /**
     * Calculate running balance for all transactions in a cashbook
     *
     * @param int $cashbookId
     * @param int|null $excludeTransactionId
     * @return float Final balance
     */
    public function calculateBalance(int $cashbookId, ?int $excludeTransactionId = null): float
    {
        $transactionsTable = $this->fetchTable('Transactions');
        
        $query = $transactionsTable->find()
            ->where([
                'cashbook_id' => $cashbookId,
                'deleted_at IS NULL'
            ])
            ->order([
                'transaction_date' => 'ASC',
                'transaction_time' => 'ASC',
                'id' => 'ASC'
            ]);

        if ($excludeTransactionId !== null) {
            $query->andWhere(['id !=' => $excludeTransactionId]);
        }

        $runningBalance = 0.0;

        foreach ($query as $transaction) {
            $runningBalance += ($transaction->type === 'cashout')
                ? -$transaction->amount
                : $transaction->amount;
        }

        return $runningBalance;
    }

    /**
     * Recalculate all balances for a cashbook from scratch
     *
     * @param int $cashbookId
     * @return array Result with counts and final balance
     * @throws \Exception
     */
    public function recalculateAll(int $cashbookId): array
    {
        $transactionsTable = $this->fetchTable('Transactions');
        $connection = $transactionsTable->getConnection();
        
        $connection->begin();
        
        try {
            // Step 1: Reset ALL balances to 0
            $transactionsTable->updateAll(
                ['balance' => 0],
                ['cashbook_id' => $cashbookId]
            );
            
            // Step 2: Get all transactions in correct chronological order
            $transactions = $transactionsTable->find()
                ->where([
                    'cashbook_id' => $cashbookId,
                    'deleted_at IS NULL'
                ])
                ->order([
                    'transaction_date' => 'ASC',
                    'transaction_time' => 'ASC',
                    'id' => 'ASC'
                ])
                ->all();
            
            // Step 3: Recalculate from scratch
            $runningBalance = 0;
            $updatedCount = 0;
            
            foreach ($transactions as $transaction) {
                if ($transaction->type === 'cashout') {
                    $runningBalance -= $transaction->amount;
                } else {
                    $runningBalance += $transaction->amount;
                }
                
                $transaction->balance = $runningBalance;
                if ($transactionsTable->save($transaction)) {
                    $updatedCount++;
                }
            }
            
            $connection->commit();
            
            return [
                'success' => true,
                'final_balance' => $runningBalance,
                'transactions_processed' => count($transactions),
                'transactions_updated' => $updatedCount
            ];
            
        } catch (\Exception $e) {
            $connection->rollback();
            throw $e;
        }
    }

    /**
     * Get projected balance after adding/editing a transaction
     *
     * @param int $cashbookId
     * @param string $type
     * @param float $amount
     * @param int|null $excludeTransactionId
     * @return float
     */
    public function getProjectedBalance(int $cashbookId, string $type, float $amount, ?int $excludeTransactionId = null): float
    {
        $currentBalance = $this->calculateBalance($cashbookId, $excludeTransactionId);
        
        // Add the NEW transaction amount
        $currentBalance += ($type === 'cashout')
            ? -$amount
            : $amount;

        return $currentBalance;
    }
}