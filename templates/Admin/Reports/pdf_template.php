<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>Report - <?= h(ucfirst($reportType)) ?></title>

    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #333;
            margin: 0;
            padding: 10px;
        }

        h2 {
            text-align: center;
            margin: 0;
            font-size: 18px;
        }

        h4 {
            text-align: center;
            margin: 5px 0 10px;
            font-size: 14px;
            font-weight: normal;
            color: #555;
        }

        .date-range {
            text-align: center;
            font-size: 11px;
            margin-bottom: 15px;
            color: #666;
        }

        /* Totals Section */
        .totals {
            display: table;
            width: 100%;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            background: #f9f9f9;
        }

        .totals div {
            display: table-cell;
            padding: 8px;
            font-size: 11px;
            text-align: center;
            border-right: 1px solid #ddd;
        }

        .totals div:last-child {
            border-right: none;
        }

        .totals strong {
            display: block;
            font-size: 10px;
            color: #777;
            margin-bottom: 2px;
        }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th {
            background: #f0f0f0;
            font-weight: bold;
            font-size: 11px;
            padding: 7px;
            border: 1px solid #ccc;
            text-align: left;
        }

        td {
            padding: 6px;
            font-size: 11px;
            border: 1px solid #ddd;
        }

        tbody tr:nth-child(even) {
            background: #fafafa;
        }

        tbody tr:hover {
            background: #f2f7ff;
        }

        /* Alignment helpers */
        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        /* Type badges */
        .type-cashin {
            color: #2e7d32;
            font-weight: bold;
        }

        .type-cashout {
            color: #c62828;
            font-weight: bold;
        }

        /* Empty state */
        .no-data {
            text-align: center;
            padding: 12px;
            font-style: italic;
            color: #777;
        }
    </style>
</head>

<body>

    <h2>Reports</h2>
    <h4><?= h(ucfirst($reportType)) ?> Report</h4>
    <div class="date-range">
        From <?= h($startDate) ?> to <?= h($endDate) ?>
    </div>

    <!-- Totals -->
    <div class="totals">
        <div>
            <strong>Cash In</strong>
            <?= number_format($cashIn, 2) ?>
        </div>
        <div>
            <strong>Cash Out</strong>
            <?= number_format($cashOut, 2) ?>
        </div>
        <div>
            <strong>Net Balance</strong>
            <?= number_format($netBalance, 2) ?>
        </div>
        <div>
            <strong>Total Records</strong>
            <?= $totalRecords ?>
        </div>
    </div>

    <!-- Table -->
    <table>
        <thead>
        <tr>
            <?php if ($reportType === 'transaction'): ?>
                <th>Date</th>
                <th>User</th>
                <th>Cashbook</th>
                <th>Type</th>
                <th>Category</th>
                <th class="text-right">Amount</th>
            <?php elseif ($reportType === 'summary'): ?>
                <th class="text-right">Cash In</th>
                <th class="text-right">Cash Out</th>
                <th class="text-right">Net Balance</th>
                <th class="text-center">Total Transactions</th>
            <?php elseif ($reportType === 'userwise'): ?>
                <th>User</th>
                <th class="text-right">Cash In</th>
                <th class="text-right">Cash Out</th>
                <th class="text-right">Net Balance</th>
                <th class="text-center">Total Transactions</th>
            <?php endif; ?>
        </tr>
        </thead>

        <tbody>
        <?php if (empty($transactions)): ?>
            <tr>
                <td colspan="6" class="no-data">No data found</td>
            </tr>
        <?php else: ?>
            <?php foreach ($transactions as $row): ?>
                <tr>
                    <?php if ($reportType === 'transaction'): ?>
                        <td><?= $row->transaction_date ? $row->transaction_date->format('Y-m-d') : '-' ?></td>
                        <td><?= $row->cashbook && $row->cashbook->user ? $row->cashbook->user->name : 'N/A' ?></td>
                        <td><?= $row->cashbook ? $row->cashbook->name : '-' ?></td>
                        <td class="<?= $row->type === 'cashin' ? 'type-cashin' : 'type-cashout' ?>">
                            <?= ucfirst($row->type) ?>
                        </td>
                        <td><?= $row->category ? $row->category->name : '-' ?></td>
                        <td class="text-right"><?= number_format($row->amount, 2) ?></td>

                    <?php elseif ($reportType === 'summary'): ?>
                        <td class="text-right"><?= number_format($row['cash_in'], 2) ?></td>
                        <td class="text-right"><?= number_format($row['cash_out'], 2) ?></td>
                        <td class="text-right"><?= number_format($row['net_balance'], 2) ?></td>
                        <td class="text-center"><?= $row['total_transactions'] ?></td>

                    <?php elseif ($reportType === 'userwise'): ?>
                        <td><?= $row->user_name ?? 'N/A' ?></td>
                        <td class="text-right"><?= number_format($row->cash_in, 2) ?></td>
                        <td class="text-right"><?= number_format($row->cash_out, 2) ?></td>
                        <td class="text-right"><?= number_format($row->cash_in - $row->cash_out, 2) ?></td>
                        <td class="text-center"><?= $row->total_transactions ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
