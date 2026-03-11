<?php
declare(strict_types=1);

namespace App\Service;

use Cake\ORM\Locator\LocatorAwareTrait;

class ExportService
{
    use LocatorAwareTrait;

    /**
     * Generate CSV from transactions
     *
     * @param iterable $transactions
     * @return string
     */
    public function generateCSV(iterable $transactions): string
    {
        $output = fopen('php://temp', 'r+');
        
        // Add BOM for UTF-8
        fwrite($output, "\xEF\xBB\xBF");
        
        // Add headers
        $headers = ['Date', 'Time', 'Remark', 'Entry By', 'Cash In', 'Cash Out', 'Balance'];
        fputcsv($output, $headers);
        
        foreach ($transactions as $transaction) {
            $row = $this->formatTransactionRow($transaction);
            fputcsv($output, $row);
        }
        
        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);
        
        return $csvContent;
    }

    /**
     * Format a single transaction row for CSV
     *
     * @param \App\Model\Entity\Transaction $transaction
     * @return array
     */
    private function formatTransactionRow($transaction): array
    {
        // Format date
        $date = $transaction->transaction_date->format('d-m-Y');
        
        // Format time
        $time = '00:00';
        if (isset($transaction->transaction_time) && $transaction->transaction_time) {
            if ($transaction->transaction_time instanceof \DateTime || 
                $transaction->transaction_time instanceof \Cake\I18n\Time) {
                $time = $transaction->transaction_time->format('H:i');
            } else {
                $time = substr((string)$transaction->transaction_time, 0, 5);
            }
        }
        
        // Format amounts
        $cashIn = $transaction->type === 'cashin' 
            ? number_format((float)$transaction->amount, 2, '.', '') 
            : '';
        $cashOut = $transaction->type === 'cashout' 
            ? number_format((float)$transaction->amount, 2, '.', '') 
            : '';
        
        // Get creator name
        $entryBy = '';
        if (!empty($transaction->created_by_user)) {
            $entryBy = $transaction->created_by_user->username ?: $transaction->created_by_user->email;
        } elseif ($transaction->created_by) {
            $usersTable = $this->fetchTable('Users');
            $creator = $usersTable->get($transaction->created_by);
            $entryBy = $creator->username ?: $creator->email;
        }
        
        // Format balance
        $balance = isset($transaction->balance) 
            ? number_format((float)$transaction->balance, 2, '.', '') 
            : '0.00';
        
        return [
            $date,
            $time,
            $transaction->remarks ?: '',
            $entryBy,
            $cashIn,
            $cashOut,
            $balance
        ];
    }

    /**
     * Generate filename for export
     *
     * @param string $cashbookName
     * @param array $filters
     * @return string
     */
    public function generateFilename(string $cashbookName, array $filters = []): string
    {
        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $cashbookName);
        
        $filterSuffix = '';
        if (!empty($filters['types']) || !empty($filters['categories']) || 
            !empty($filters['search']) || (!empty($filters['duration']) && $filters['duration'] !== 'all')) {
            $filterSuffix = '_filtered';
        }
        
        return 'transactions_' . strtolower($safeName) . $filterSuffix . '_' . date('Y-m-d') . '.csv';
    }
}