<?php
declare(strict_types=1);

namespace App\Service;

use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\Log\Log;

class ImportService
{
    use LocatorAwareTrait;

    /**
     * Validate CSV headers
     *
     * @param array $headers
     * @return array
     */
    public function validateHeaders(array $headers): array
    {
        $requiredHeaders = ['date', 'time', 'remark', 'entry by', 'cash in', 'cash out', 'balance'];
        $originalHeaders = $headers;
        
        $headers = array_map(function($header) {
            $header = str_replace("\xEF\xBB\xBF", '', $header);
            $header = preg_replace('/^\x{FEFF}/u', '', $header);
            return trim($header);
        }, $headers);
        
        $normalizedHeaders = array_map(function($h) {
            return strtolower($h);
        }, $headers);
        
        $missingHeaders = array_diff($requiredHeaders, $normalizedHeaders);
        $extraHeaders = array_diff($normalizedHeaders, $requiredHeaders);
        
        return [
            'is_valid' => empty($missingHeaders),
            'missing_headers' => $missingHeaders,
            'extra_headers' => $extraHeaders,
            'original_headers' => $originalHeaders,
            'normalized_headers' => $normalizedHeaders,
            'required_headers' => $requiredHeaders
        ];
    }

    /**
     * Parse CSV file into rows
     *
     * @param resource $handle
     * @param array $headers
     * @return array
     */
    public function parseCSV($handle, array $headers): array
    {
        $rows = [];
        $rowNumber = 0;

        while (($data = fgetcsv($handle)) !== false) {
            if (!array_filter($data, fn($v) => trim($v) !== '')) {
                continue;
            }

            $rowNumber++;
            
            if (count($data) !== count($headers)) {
                $data = array_pad($data, count($headers), '');
            }

            $rows[] = [
                'data' => array_combine($headers, $data),
                'row_number' => $rowNumber
            ];
        }

        return $rows;
    }

    /**
     * Validate a single row
     *
     * @param array $row
     * @param int $cashbookId
     * @param int $userId
     * @param array $cashbookMembers
     * @return array
     */
    public function validateRow(array $row, int $cashbookId, int $userId, array $cashbookMembers): array
    {
        $errors = [];
        
        $date = $row['date'] ?? null;
        $time = $row['time'] ?? null;
        $remarks = $row['remark'] ?? '';
        $entryBy = $row['entry by'] ?? '';
        $cashIn = $row['cash in'] ?? '';
        $cashOut = $row['cash out'] ?? '';

        $type = null;
        $amount = null;

        // Validate cash in/cash out
        if ($cashIn !== '' && $cashOut === '') {
            $type = 'cashin';
            $amount = $cashIn;
        } elseif ($cashOut !== '' && $cashIn === '') {
            $type = 'cashout';
            $amount = $cashOut;
        } elseif ($cashIn !== '' && $cashOut !== '') {
            $errors[] = 'Both Cash In and Cash Out cannot have values.';
        } else {
            $errors[] = 'Either Cash In or Cash Out is required.';
        }

        // Validate date
        $transactionDate = null;
        if ($date) {
            $parts = explode('-', $date);
            if (count($parts) === 3) {
                $transactionDate = $parts[2] . '-' . $parts[1] . '-' . $parts[0];
            }
            if (!$transactionDate || !strtotime($transactionDate)) {
                $errors[] = 'Invalid date format. Use dd-mm-yyyy.';
            }
            
            // Current date validation
            $currentDate = date('Y-m-d');
            if ($transactionDate && $transactionDate > $currentDate) {
                $errors[] = 'Future date not allowed. Date must be today or in the past.';
            }
            
        } else {
            $errors[] = 'Date is required.';
        }

        // Validate time
        $transactionTime = '00:00:00';
        if ($time) {
            if (preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/', $time)) {
                if (strlen($time) <= 5) {
                    $transactionTime = $time . ':00';
                } else {
                    $transactionTime = $time;
                }
                
                // Only validate time if date is today
                if ($transactionDate === date('Y-m-d')) {
                    $currentTime = date('H:i:s');
                    if ($transactionTime > $currentTime) {
                        $errors[] = 'Future time not allowed. For today\'s date, time must be current or past.';
                    }
                }
                // ============ END OF ADDED VALIDATION ============
                
            } else {
                $errors[] = 'Invalid time format. Use HH:MM or HH:MM:SS (24-hour format).';
            }
        }

        // Validate amount
        if ($amount && (!is_numeric($amount) || $amount <= 0)) {
            $errors[] = 'Amount must be a positive number.';
        }

        // Validate entry by
        $creatorId = $userId;
        if (!empty($entryBy)) {
            $entryBy = trim($entryBy);
            $isValidMember = false;
            
            foreach ($cashbookMembers as $member) {
                $memberName = $member['username'] ?? '';
                $memberEmail = $member['email'] ?? '';
                
                if (strcasecmp($entryBy, $memberName) === 0 || 
                    strcasecmp($entryBy, $memberEmail) === 0) {
                    $isValidMember = true;
                    $creatorId = (int)$member['id'];
                    break;
                }
            }
            
            if (!$isValidMember) {
                $memberNames = array_map(function($member) {
                    return $member['username'] ?? $member['email'] ?? '';
                }, $cashbookMembers);
                $memberNames = array_filter($memberNames);
                
                if (!empty($memberNames)) {
                    $errors[] = "Name mismatch. CSV shows '{$entryBy}', but only these members can create entries: " . implode(', ', $memberNames);
                } else {
                    $errors[] = "Name mismatch. CSV shows '{$entryBy}', but could not retrieve cashbook members.";
                }
            }
        }

        return [
            'is_valid' => empty($errors),
            'errors' => $errors,
            'type' => $type,
            'amount' => $amount ? (float)$amount : 0,
            'transaction_date' => $transactionDate,
            'transaction_time' => $transactionTime,
            'remarks' => $remarks,
            'entry_by' => $entryBy,
            'creator_id' => $creatorId,
            'cash_in' => $cashIn,
            'cash_out' => $cashOut,
            'original_date' => $date,
            'original_time' => $time
        ];
    }

    /**
     * Calculate preview balances
     *
     * @param array $validRows
     * @param float $startingBalance
     * @return array
     */
    public function calculatePreviewBalances(array $validRows, float $startingBalance): array
    {
        $runningBalance = $startingBalance;
        $hasNegativeBalance = false;

        usort($validRows, function ($a, $b) {
            $dateCompare = strcmp($a['transaction_date'], $b['transaction_date']);
            if ($dateCompare !== 0) {
                return $dateCompare;
            }
            
            $timeA = $a['transaction_time'] ?? '00:00:00';
            $timeB = $b['transaction_time'] ?? '00:00:00';
            $timeCompare = strcmp($timeA, $timeB);
            
            return $timeCompare === 0 ? ($a['row_number'] - $b['row_number']) : $timeCompare;
        });

        foreach ($validRows as &$row) {
            $runningBalance += ($row['type'] === 'cashin')
                ? $row['amount']
                : -$row['amount'];
            
            $row['preview_balance'] = $runningBalance;
            
            if ($runningBalance < 0) {
                $hasNegativeBalance = true;
            }
        }

        return [
            'rows' => $validRows,
            'has_negative_balance' => $hasNegativeBalance,
            'final_balance' => $runningBalance
        ];
    }

    /**
     * Save imported transactions
     *
     * @param array $rows
     * @param array $selectedRows
     * @param int $userId
     * @return array
     */
    public function saveImportedTransactions(array $rows, array $selectedRows, int $userId): array
    {
        $transactionsTable = $this->fetchTable('Transactions');
        $imported = [];
        $skipped = [];

        foreach ($rows as $row) {
            if (!$row['is_valid']) {
                $skipped[] = $row;
                continue;
            }

            $creatorId = $row['creator_id'] ?? $userId;

            if (!empty($selectedRows)) {
                if (!in_array($row['row_number'], $selectedRows)) {
                    $skipped[] = $row;
                    continue;
                }
            }

            $formattedDate = date('Y-m-d', strtotime($row['transaction_date']));

            $transaction = $transactionsTable->newEmptyEntity();
            $transactionData = [
                'type' => $row['type'],
                'amount' => $row['amount'],
                'transaction_date' => $formattedDate,
                'transaction_time' => $row['transaction_time'],
                'remarks' => $row['remarks'] ?? '',
                'cashbook_id' => $row['cashbook_id'],
                'created_by' => $creatorId,
                'category_id' => null,
                'balance' => $row['preview_balance'] ?? 0
            ];

            $transaction = $transactionsTable->patchEntity($transaction, $transactionData);
            
            if ($transaction->hasErrors()) {
                $skipped[] = $row;
                continue;
            }

            $saveResult = $transactionsTable->save($transaction);
            
            if (!$saveResult) {
                $skipped[] = $row;
                continue;
            }

            $imported[] = $saveResult->id;
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'imported_count' => count($imported),
            'skipped_count' => count($skipped)
        ];
    }
}