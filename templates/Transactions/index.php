<?php $this->assign('title', $currentCashbookName ?? 'Entry'); ?>

<!-- CSS -->
<?= $this->Html->css('transactions.css') ?>
<?= $this->Html->css('transactions-new.css') ?>

<div class="panel panel-flat new-transactions-ui">

    <!-- ================= TOP HEADER ================= -->
    <div class="panel-heading">
        <div class="top-header-row">
            <div class="cashbook-title-wrapper">
                <?php if (!empty($cashbooks)): ?>
                    <h4 class="cashbook-main-title" data-cashbook-id="<?= $cashbookId ?>" data-cashbook-encoded="<?= h($encodedCashbookId) ?>">
                        <?= h($currentCashbookName ?? ($cashbooks[$cashbookId] ?? 'Select Cashbook')) ?>
                    </h4>
                    <div class="cashbook-icons">
                        <!-- Settings Icon Dropdown - Only show when cashbooks exist -->
                        <div class="dropdown settings-dropdown">
                            <a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="icon-cog3"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-left">
                                <li>
                                    <a href="#" id="add-cashbook-action-new">
                                        <i class="icon-plus3"></i> Add Cashbook
                                    </a>
                                </li>
                                
                                <!-- Only show Edit option if user is owner of current cashbook -->
                                <?php if (isset($currentCashbook) && $currentCashbook->user_id == $this->request->getAttribute('identity')->id): ?>
                                <li class="divider"></li>
                                <li>
                                    <a href="#" id="edit-cashbook-action-new" data-cashbook-id="<?= $cashbookId ?>">
                                        <i class="icon-pencil7"></i> Edit Current Cashbook
                                    </a>
                                </li>
                                <?php endif; ?>
                                
                                <!-- Only show Delete option if user is owner of current cashbook -->
                                <?php if (isset($currentCashbook) && $currentCashbook->user_id == $this->request->getAttribute('identity')->id): ?>
                                <li class="divider"></li>
                                <li>
                                    <a href="#" id="delete-cashbook-action-new" class="text-danger" data-cashbook-id="<?= $cashbookId ?>">
                                        <i class="icon-trash"></i> Delete Current Cashbook
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        <!-- User Icon - Only show when cashbooks exist -->
                        <a href="<?= $this->Url->build(['controller' => 'Collaboration', 'action' => 'index']) ?>" class="user-icon-link">
                            <i class="icon-user-plus"></i>
                        </a>
                    </div>
                <?php else: ?>
                    <h4 class="cashbook-main-title">
                        Welcome to Cashbook
                    </h4>
                <?php endif; ?>
            </div>
            
            <!-- Right: Action Buttons - Hide when no cashbooks -->
            <div class="header-action-buttons">
                <?php if (!empty($cashbooks)): ?>
                <button type="button" class="btn btn-primary btn-sm" id="open-bulk-entries" style="padding: 4px 8px; font-size: 12px;">
                    <i class="icon-folder-upload"></i> Add Bulk Entries
                </button>
                <button type="button" class="btn btn-info btn-sm" id="open-reports" style="padding: 4px 8px; font-size: 12px;">
                    <i class="icon-file-stats"></i> Reports
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- ================= FILTERS ROW - Hide when no cashbooks ================= -->
        <?php if (!empty($cashbooks)): ?>
        <div class="filters-row">
            <!-- Duration Filter -->
            <div class="filter-item">
                <div class="dropdown">
                    <button class="btn btn-default dropdown-toggle filter-btn" type="button" data-toggle="dropdown" id="duration-filter-btn">
                        <i class="icon-calendar"></i>
                        <span id="duration-filter-label">Duration</span>
                        <span class="caret"></span>
                    </button>
                    <ul class="dropdown-menu filter-dropdown" id="duration-dropdown">
                        <!-- Duration options remain the same -->
                        <li class="filter-option">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="duration" value="today" class="styled" checked>
                                    Today
                                </label>
                            </div>
                        </li>
                        <li class="filter-option">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="duration" value="yesterday" class="styled">
                                    Yesterday
                                </label>
                            </div>
                        </li>
                        <li class="filter-option">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="duration" value="this_month" class="styled">
                                    This Month
                                </label>
                            </div>
                        </li>
                        <li class="filter-option">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="duration" value="last_month" class="styled">
                                    Last Month
                                </label>
                            </div>
                        </li>
                        <li class="filter-option">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="duration" value="custom" class="styled">
                                    Custom
                                </label>
                            </div>
                        </li>
                        <li class="divider"></li>
                        <li class="filter-actions">
                            <button type="button" class="btn btn-link btn-sm" id="clear-duration-filter">Clear</button>
                            <button type="button" class="btn btn-primary btn-sm" id="apply-duration-filter">Done</button>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Type Filter -->
            <div class="filter-item">
                <div class="dropdown">
                    <button class="btn btn-default dropdown-toggle filter-btn" type="button" data-toggle="dropdown" id="type-filter-btn">
                        <span id="type-filter-label">Type</span>
                        <span class="caret"></span>
                    </button>
                    <ul class="dropdown-menu filter-dropdown" id="type-dropdown">
                        <li class="filter-option">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" value="cashin" class="styled type-checkbox">
                                    Cash In
                                </label>
                            </div>
                        </li>
                        <li class="filter-option">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" value="cashout" class="styled type-checkbox">
                                    Cash Out
                                </label>
                            </div>
                        </li>
                        <li class="divider"></li>
                        <li class="filter-actions">
                            <button type="button" class="btn btn-link btn-sm" id="clear-type-filter">Clear</button>
                            <button type="button" class="btn btn-primary btn-sm" id="apply-type-filter">Done</button>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Category Filter -->
            <div class="filter-item">
                <div class="dropdown">
                    <button class="btn btn-default dropdown-toggle filter-btn" type="button" data-toggle="dropdown" id="category-filter-btn">
                        <span id="category-filter-label">Category</span>
                        <span class="caret"></span>
                    </button>
                    <ul class="dropdown-menu filter-dropdown wide-dropdown" id="category-dropdown">
                        <li class="filter-search">
                            <div class="has-feedback">
                                <input type="text" class="form-control input-sm" id="category-search" placeholder="Search categories">
                                <i class="icon-search4 form-control-feedback category-line"></i>
                            </div>
                        </li>
                        <li class="divider"></li>
                        <li class="filter-options-container">
                            <?php if (!empty($categories)): ?>
                                <?php foreach ($categories as $category): ?>
                                <li class="filter-option category-option" data-category-name="<?= h(strtolower($category->name)) ?>">
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" value="<?= $category->id ?>" class="styled category-checkbox" data-category-name="<?= h($category->name) ?>">
                                            <?= h($category->name) ?>
                                        </label>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li class="filter-option text-muted text-center">
                                    <span>No categories available</span>
                                </li>
                            <?php endif; ?>
                        </li>
                        <li class="divider"></li>
                        <li class="filter-actions">
                            <button type="button" class="btn btn-link btn-sm" id="clear-category-filter">Clear</button>
                            <button type="button" class="btn btn-primary btn-sm" id="apply-category-filter">Done</button>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Amount filter -->
            <div class="filter-item amount-filter-item">
                <div class="amount-filter-wrapper">
                    <select id="amount-operator" class="form-control amount-operator-select">
                        <option value="">Amount</option>
                        <option value="=">=</option>
                        <option value=">=">>=</option>
                        <option value="<="><=</option>
                        
                    </select>
                    <input type="number" id="amount-value" class="form-control amount-value-input" placeholder="Enter amount" min="0" step="1">
                </div>
            </div>

            <!-- Global Search -->
            <div class="filter-item global-search-filter-item">
                <div class="global-search-wrapper">
                    <div class="has-feedback has-feedback-left">
                        <input type="text" class="form-control" id="global-search" placeholder="Search by remark, category, or amount...">
                        <i class="icon-search4 form-control-feedback left"></i>
                        <button type="button" class="btn btn-clear-search" id="clear-search" style="display: none;">
                            <i class="icon-cancel-circle2"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Summary Cards - Hide when no cashbooks -->
        <?php if (!empty($cashbooks)): ?>
        <div class="summary-cards-row three-cards">
            <div class="summary-card" id="summary-opening-balance-card" style="display: none;">
                <div class="summary-icon opening-balance-icon">
                    <i class="icon-history"></i>
                </div>
                <div class="summary-details">
                    <span class="summary-label">Opening Balance</span>
                    <span class="summary-amount opening-balance-amount" id="summary-opening-balance">
                        0
                    </span>
                </div>
            </div>
            
            <div class="summary-card">
                <div class="summary-icon cashin-icon">
                    <i class="icon-plus3"></i>
                </div>
                <div class="summary-details">
                    <span class="summary-label">Cash In</span>
                    <span class="summary-amount cashin-amount" id="summary-cashin-amount">
                        0
                    </span>
                </div>
            </div>
            
            <div class="summary-card">
                <div class="summary-icon cashout-icon">
                    <i class="icon-minus3"></i>
                </div>
                <div class="summary-details">
                    <span class="summary-label">Cash Out</span>
                    <span class="summary-amount cashout-amount" id="summary-cashout-amount">
                        0
                    </span>
                </div>
            </div>
            
            <div class="summary-card">
                <div class="summary-icon net-balance-icon">
                    <i class="icon-three-bars"></i>
                </div>
                <div class="summary-details">
                    <span class="summary-label">Balance</span>
                    <span class="summary-amount net-balance-amount" id="summary-net-balance">
                        0
                    </span>
                </div>
            </div>
        </div>

                    <!-- Action Buttons Row with Pagination Size Selector -->
                    <div class="action-buttons-row">
                        <div class="pagination-size-wrapper">
                            <label for="records-per-page" class="records-label">Show:</label>
                            <select id="records-per-page" class="form-control records-per-page-select">
                                <option value="25" <?= (isset($limit) && $limit == 25) ? 'selected' : '' ?>>25</option>
                                <option value="50" <?= (isset($limit) && $limit == 50) ? 'selected' : '' ?>>50</option>
                                <option value="100" <?= (isset($limit) && $limit == 100) ? 'selected' : '' ?>>100</option>
                                <option value="200" <?= (isset($limit) && $limit == 200) ? 'selected' : '' ?>>200</option>
                                <option value="500" <?= (isset($limit) && $limit == 500) ? 'selected' : '' ?>>500</option>
                            </select>
                        </div>
                        
                        <!-- Cash In/Out Buttons - RIGHT SIDE -->
                        <div class="action-buttons-group">
                            <button type="button" class="btn btn-success" id="open-cashin-new">
                                <i class="icon-plus3"></i> Cash In
                            </button>
                            <button type="button" class="btn btn-danger" id="open-cashout-new">
                                <i class="icon-minus3"></i> Cash Out
                            </button>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- ================= TRANSACTIONS TABLE ================= -->
                <div class="panel-body">
                    <?php
                    $hasTransactions = false;
                    if (isset($transactions)) {
                        if (is_object($transactions) && method_exists($transactions, 'isEmpty')) {
                            $hasTransactions = !$transactions->isEmpty();
                        } else {
                            $hasTransactions = !empty($transactions);
                        }
                    }
                    ?>
                    
                    <?php if ($hasTransactions): ?>
                        <div class="transactions-table-container" style="overflow-x: auto; -webkit-overflow-scrolling: touch;">    
                            <table class="table table-hover transactions-table" id="transactions-table-new">
                                <thead>
                                    <tr>
                                        <th class="checkbox-column" style="width: 40px;">
                                            <input type="checkbox" id="select-all-checkbox" class="styled transaction-checkbox">
                                        </th>
                                        <th id="datetime-header" class="datetime-header">
                                            <span id="datetime-header-text">Date & Time</span>
                                            <button id="bulk-delete-btn" class="btn btn-danger btn-xs bulk-delete-btn" style="display: none;">
                                                <i class="icon-trash"></i> Delete
                                            </button>
                                        </th>
                                        <th>Remark</th>
                                        <th>Category</th>
                                        <th class="text-right">Amount</th>
                                        <th class="text-right">Balance</th>
                                        <th>Created By</th>
                                        <th>Modified By</th>
                                        <th class="text-center"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transactions as $transaction): ?>
                                    <tr 
                                        data-id="<?= $transaction->id ?>"
                                        data-amount="<?= $transaction->amount ?>"
                                        data-remarks="<?= h($transaction->remarks) ?>"
                                        data-date="<?= $transaction->transaction_date->format('Y-m-d') ?>"
                                        data-type="<?= $transaction->type ?>"
                                        data-category-id="<?= $transaction->category_id ?>"
                                    >
                                    <td class="checkbox-column" style="width: 40px; text-align: center;">
                                        <input type="checkbox" class="styled transaction-checkbox row-checkbox" value="<?= $transaction->id ?>">
                                    </td>
                                        <td data-label="Date & Time" class="datetime-cell">
                                            <div class="transaction-date">
                                                <?= $transaction->transaction_date->format('d M Y') ?>
                                            </div>
                                            <div class="transaction-time">
                                                <?php if (!empty($transaction->transaction_time)): ?>
                                                    <?= $transaction->transaction_time->format('h:i A') ?>
                                                <?php else: ?>
                                                    <?= $transaction->transaction_date->format('h:i A') ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td data-label="Remark" class="remark-cell">
                                            <?= h($transaction->remarks) ?>
                                        </td>
                                        <td data-label="Category">
                                            <?= h($transaction->category->name ?? '-') ?>
                                        </td>
                                        <td data-label="Amount" class="text-right amount-cell <?= $transaction->type === 'cashin' ? 'cashin' : 'cashout' ?>">
                                            <?= number_format(round($transaction->amount), 0) ?>
                                        </td>
                                        <td data-label="Balance" class="text-right balance-cell">
                                            <?= number_format(round($transaction->balance), 0) ?>
                                        </td>
                                        <td data-label="Created By">
                                            <?php if (!empty($transaction->created_by_user)): ?>
                                                <?= h(ucfirst($transaction->created_by_user->username)) ?>
                                            <?php else: ?>
                                                <span class="text-muted">System</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Modified By">
                                            <?php 
                                            $showModifiedInfo = false;
                                            $modifiedByName = '';
                                            
                                            if (!empty($transaction->modified_by_user)) {
                                                $showModifiedInfo = true;
                                                $modifiedByName = $transaction->modified_by_user->username;
                                            } 
                                            elseif ($transaction->modified && $transaction->created && 
                                                    $transaction->modified->timestamp > $transaction->created->timestamp) {
                                                $showModifiedInfo = true;
                                                $modifiedByName = 'None';
                                            }
                                            
                                            if ($showModifiedInfo): 
                                            ?>
                                                <?= h($modifiedByName) ?>  
                                            <?php else: ?>
                                                <span class="text-muted">Not modified yet</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Actions" class="text-center actions-cell">
                                            <div class="action-icons">
                                                <a href="#" class="edit-transaction" title="Edit" style="color: #007bff;">
                                                    <i class="icon-pencil7"></i>
                                                </a>
                                                <a href="#" class="delete-transaction" title="Delete" style="color: #dc3545;">
                                                    <i class="icon-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div id="pagination-container">
                            <?php if ($hasTransactions): ?>
                                <hr class="datatable-divider">
                                <div class="table-pagination-wrapper mt-3 text-center">
                                    <?= $this->element('pagination') ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                    <?php else: ?>
                        <div class="empty-state text-center">
                            <i class="icon-database-remove empty-icon-large"></i>
                            <h5>No transactions found</h5>
                            <p class="text-muted empty-message">
                                <?php if (empty($cashbooks)): ?>
                                    You don't have any cashbooks yet. Get started by creating your first cashbook.
                                <?php elseif (isset($hasOwnedCashbooks) && !$hasOwnedCashbooks && !empty($cashbooks)): ?>
                                    You are a member of existing cashbooks but don't own any. 
                                    Click the <i class="icon-cog3"></i> settings icon above to create your own cashbook,
                                    or select a cashbook from the dropdown to view its transactions.
                                <?php else: ?>
                                    This cashbook is empty. Add your first transaction using the Cash In or Cash Out buttons above.
                                <?php endif; ?>
                            </p>
                            <?php if (empty($cashbooks)): ?>
                                <button type="button" class="btn btn-primary btn-lg" id="add-cashbook-from-empty">
                                    <i class="icon-plus3"></i> Create Your First Cashbook
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

<!-- Custom Duration Modal -->
<div class="modal fade" id="customDurationModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h5 class="modal-title">Select Custom Duration</h5>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Start Date</label>
                    <div class="date-field">
                        <input type="text" id="custom-start-date" class="form-control js-date-picker" placeholder="YYYY-MM-DD" readonly>
                        <!-- <i class="icon-calendar3 date-icon"></i> -->
                    </div>
                </div>
                <div class="form-group">
                    <label>End Date</label>
                    <div class="date-field">
                        <input type="text" id="custom-end-date" class="form-control js-date-picker" placeholder="YYYY-MM-DD" readonly>
                        <!-- <i class="icon-calendar3 date-icon"></i> -->
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="apply-custom-duration">Apply</button>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODALS ================= -->
<?php include 'modals/transaction_modal.php'; ?>
<?php include 'modals/import_modal.php'; ?>
<?php include 'modals/import_preview_modal.php'; ?>
<?php include 'modals/export_modal.php'; ?>
<?php include 'modals/negative_balance_modal.php'; ?>
<?php include 'modals/add_cashbook_modal.php'; ?>
<?php include 'modals/edit_cashbook_modal.php'; ?>
<?php include 'modals/delete_cashbook_modal.php'; ?>

<!-- ================= SCRIPTS ================= -->
<script>
window.CSRF_TOKEN = <?= json_encode($this->request->getAttribute('csrfToken')) ?>;
window.TRANSACTION_URLS = {
    add: '<?= $this->Url->build("/transactions/ajax-add") ?>',
    edit: '<?= $this->Url->build("/transactions/ajax-edit/") ?>',
    delete: '<?= $this->Url->build("/transactions/ajax-delete/") ?>',
    bulkDelete: '<?= $this->Url->build("/transactions/ajax-bulk-delete") ?>',
    index: '<?= $this->Url->build(["action" => "index"]) ?>',
    import: '<?= $this->Url->build(["action" => "ajax-import"]) ?>',
    export: '<?= $this->Url->build(["action" => "export"]) ?>',
    importPreview: '<?= $this->Url->build(["action" => "ajax-import-preview"]) ?>',
    importConfirm: '<?= $this->Url->build(["action" => "ajax-import-confirm"]) ?>',
    storePreview: '<?= $this->Url->build(["action" => "store-preview-session"]) ?>',
    downloadCsvTemplate: '<?= $this->Url->build(["action" => "download-csv-template"]) ?>',
    addCashbook: '<?= $this->Url->build(["controller" => "Cashbooks", "action" => "addCashbook"]) ?>',
    editCashbook: '<?= $this->Url->build(["controller" => "Cashbooks", "action" => "editCashbook"]) ?>',
    deleteCashbook: '<?= $this->Url->build(["controller" => "Cashbooks", "action" => "deleteCashbook"]) ?>',
    getCashbookDetails: '<?= $this->Url->build(["controller" => "Cashbooks", "action" => "getCashbookDetails"]) ?>'
};

window.filterState = {
    duration: 'all',
    startDate: null,
    endDate: null,
    types: [],
    categories: [],
    search: ''
};

// Pass cashbook status to JavaScript
window.hasCashbooks = <?= json_encode(!empty($cashbooks)) ?>;
</script>

<!-- Core Transaction Logic -->
<?= $this->Html->script('transactions.js') ?>

<!-- New UI Enhancements -->
<?= $this->Html->script('transactions-ui.js') ?>