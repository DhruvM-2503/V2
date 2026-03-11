<?php $this->assign('title', 'Archived Cashbooks'); ?>

<div class="panel panel-flat">
    <div class="panel-heading">
        <h5 class="panel-title">Archived Cashbooks</h5>
        <div class="heading-elements">
            <a href="<?= $this->Url->build(['controller' => 'Transactions', 'action' => 'index']) ?>" class="btn btn-default btn-sm">
                <i class="icon-arrow-left12"></i> Back to Transactions
            </a>
        </div>
    </div>

    <div class="panel-body">
        <?php if ($archivedCashbooks->isEmpty()): ?>
            <div class="empty-state text-center">
                <div class="icon-lg text-muted mb-10">
                    <i class="icon-archive" style="font-size: 48px;"></i>
                </div>
                <h4 class="text-muted mb-10">No Archived Cashbooks</h4>
                <p class="text-muted mb-20">You don't have any archived cashbooks.</p>
                <a href="<?= $this->Url->build(['controller' => 'Transactions', 'action' => 'index']) ?>" class="btn btn-primary">
                    <i class="icon-plus3"></i> Go to Transactions
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Cashbook Name</th>
                            <th>Archived On</th>
                            <th>Transactions</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($archivedCashbooks as $cashbook): ?>
                        <tr>
                            <td><?= h($cashbook->name) ?></td>
                            <td><?= $cashbook->modified ? $cashbook->modified->format('d M Y h:i A') : 'N/A' ?></td>
                            <td>
                                <span class="badge badge-primary" style="background-color: #5bc0de; color: white; padding: 4px 8px; font-weight: normal;"><?= $transactionCounts[$cashbook->id] ?? 0 ?> transactions</span>
                            </td>
                            <td class="text-center actions-cell">
                                <div class="action-icons">
                                    <a href="#" class="restore-cashbook" title="Restore Cashbook" style="color: #f0ad4e; font-size: 16px; margin: 0 6px;" 
                                       data-id="<?= $cashbook->id ?>" 
                                       data-name="<?= h($cashbook->name) ?>">
                                        <i class="icon-undo"></i>
                                    </a>
                                    <a href="#" class="permanently-delete-cashbook" title="Permanently Delete" style="color: #dc3545; font-size: 16px; margin: 0 6px;" 
                                       data-id="<?= $cashbook->id ?>" 
                                       data-name="<?= h($cashbook->name) ?>">
                                        <i class="icon-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Restore Confirmation Modal -->
<div class="modal fade" id="restoreCashbookModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Restore Cashbook</h4>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to restore <strong id="restoreCashbookName"></strong>?</p>
                <p class="text-muted">All transactions in this cashbook will become active again.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning" id="confirmRestoreCashbook">Restore</button>
            </div>
        </div>
    </div>
</div>

<!-- Permanent Delete Confirmation Modal -->
<div class="modal fade" id="permanentDeleteCashbookModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-danger">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Permanently Delete Cashbook</h4>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to permanently delete <strong id="deleteCashbookName"></strong>?</p>
                <p class="text-danger"><strong>This will also delete all <span id="deleteTransactionCount">0</span> transactions in this cashbook. This action cannot be undone.</strong></p>
                <div class="checkbox" id="deleteTransactionsOption" style="display: none;">
                    <label>
                        <input type="checkbox" id="cascadeDeleteTransactions" checked> Also delete all transactions
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmPermanentDeleteCashbook">Delete Permanently</button>
            </div>
        </div>
    </div>
</div>

<style>
/* Ensure table headers are visible */
.table > thead > tr > th {
    color: #333333 !important;
    font-weight: 600;
    background-color: #f5f5f5;
    border-bottom: 2px solid #ddd;
}

/* Table body text visibility */
.table > tbody > tr > td {
    color: #555555;
}

/* Action icons styling */
.actions-cell .action-icons {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
}

.actions-cell .action-icons a {
    display: inline-block;
    transition: opacity 0.2s ease;
    text-decoration: none;
}

.actions-cell .action-icons a:hover {
    opacity: 0.7;
    transform: scale(1.1);
}

/* Badge styling */
.badge.badge-primary {
    background-color: #5bc0de;
    color: white;
    padding: 4px 8px;
    font-weight: normal;
    border-radius: 4px;
}

/* Empty state text visibility */
.empty-state h4 {
    color: #333333;
}
.empty-state p {
    color: #666666;
}
</style>

<script>
window.CSRF_TOKEN = <?= json_encode($this->request->getAttribute('csrfToken')) ?>;
window.CASHBOOK_URLS = {
    restore: '<?= $this->Url->build(["action" => "restore"]) ?>',
    permanentDelete: '<?= $this->Url->build(["action" => "permanentDelete"]) ?>',
    getTransactionCount: '<?= $this->Url->build(["action" => "getTransactionCount"]) ?>'
};
</script>

<?= $this->Html->script('cashbooks-archived.js') ?>