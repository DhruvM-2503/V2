<?php
$this->assign('title', 'Reports');
?>

<script>
window.cashbooksUrl = '<?= $this->Url->build(['controller' => 'Reports', 'action' => 'getCashbooks', 'prefix' => 'Admin']) ?>';
window.categoriesUrl = '<?= $this->Url->build(['controller' => 'Reports', 'action' => 'getCategories', 'prefix' => 'Admin']) ?>';
window.previewReportUrl = '<?= $this->Url->build(['controller' => 'Reports', 'action' => 'preview', 'prefix' => 'Admin']) ?>';
window.exportCsvUrl = '<?= $this->Url->build(['controller' => 'Reports', 'action' => 'export', 'prefix' => 'Admin', 'csv']) ?>';
</script>

<div class="panel panel-flat">

    <!-- PANEL HEADER -->
    <div class="panel-heading">
        <h6 class="panel-title">Reports</h6>
    </div>

    <!-- PANEL BODY -->
    <div class="panel-body">

        <!-- FILTERS FORM -->
        <?= $this->Form->create(null, [
            'method' => 'post',
            'class' => 'form-horizontal',
        ]) ?>

        <div class="row">

            <!-- DURATION FILTER (Exactly like transactions) -->
            <div class="col-sm-3 col-xs-12 mb-10">
                <label class="control-label">Duration</label>
                <div class="dropdown" style="width: 100%;">
                    <button class="btn btn-default dropdown-toggle filter-btn" type="button" data-toggle="dropdown" id="duration-filter-btn" style="width: 100%; text-align: left; padding: 6px 12px; display: flex; align-items: center; justify-content: space-between;">
                        <span>
                            <i class="icon-calendar" style="margin-right: 8px;"></i>
                            <span id="duration-filter-label" style="color: #999;">This Month</span>
                        </span>
                        <span class="caret"></span>
                    </button>
                    <ul class="dropdown-menu filter-dropdown" id="duration-dropdown" style="width: 100%; min-width: 250px; max-height: 300px; overflow-y: auto;">
                        <li class="filter-option">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="duration" value="today" class="styled">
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
                                    <input type="radio" name="duration" value="this_month" class="styled" checked>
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
                        <li class="filter-actions" style="padding: 10px; display: flex; justify-content: space-between;">
                            <button type="button" class="btn btn-link btn-sm" id="clear-duration-filter">Clear</button>
                            <button type="button" class="btn btn-primary btn-sm" id="apply-duration-filter">Done</button>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- USER -->
            <div class="col-sm-3 col-xs-12 mb-10">
                <label class="control-label">User</label>
                <select name="user_id" id="user_id" class="form-control input-sm select2-reports">
                    <option value="">All Users</option>
                    <?php foreach ($activeUsers as $id => $name): ?>
                        <option value="<?= h($id) ?>">
                            <?= h($name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- TRANSACTION TYPE -->
            <div class="col-sm-3 col-xs-12 mb-10">
                <label class="control-label">Transaction Type</label>
                <select name="transaction_type" id="transaction_type" class="form-control input-sm select2-reports-no-search">
                    <option value="">All Types</option>
                    <?php foreach ($transactionTypes as $type): ?>
                        <option value="<?= h($type) ?>">
                            <?= h($type) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- CASHBOOK -->
            <div class="col-sm-3 col-xs-12 mb-10">
                <label class="control-label">Cashbook</label>
                <select
                    name="cashbook_id"
                    id="cashbook_id"
                    class="form-control input-sm select2-reports"
                    disabled
                >
                    <option value="">All Cashbooks</option>
                </select>
            </div>

            <!-- CATEGORY -->
            <div class="col-sm-3 col-xs-12 mb-10">
                <label class="control-label">Category</label>
                <select
                    name="category_id"
                    id="category_id"
                    class="form-control input-sm select2-reports"
                    disabled
                >
                    <option value="">All Categories</option>
                </select>
            </div>

            <!-- REPORT TYPE -->
            <div class="col-sm-3 col-xs-12 mb-10">
                <label class="control-label">
                    Report Type <span class="text-danger">*</span>
                </label>
                <select
                    name="report_type"
                    id="report_type"
                    class="form-control input-sm select2-reports-no-search"
                    required
                >
                    <option value="">Select Report Type</option>
                    <option value="transaction">Transaction Report (Raw Data)</option>
                    <option value="summary">Summary Report</option>
                    <option value="userwise">User-wise Report</option>
                </select>
            </div>
            
        </div>

        <div class="row mt-10">
            <div class="col-sm-12">
                <button
                    type="submit"
                    class="btn btn-primary btn-sm"
                    id="previewReportBtn"
                >
                    <i class="icon-eye"></i> Preview Report
                </button>
            </div>
        </div>

        <!-- REPORT PREVIEW SECTION -->
        <div id="reportPreviewSection" class="panel panel-flat mt-20" style="display:none;">

            <div class="panel-heading">
                <h6 class="panel-title">Report Preview</h6>
            </div>

            <div class="panel-body">
                <!-- TOTALS SUMMARY -->
                <div class="row mb-15" id="previewTotals">
                    <div class="col-sm-3">
                        <strong>Cash In:</strong>
                        <span id="previewCashIn">--</span>
                    </div>
                    <div class="col-sm-3">
                        <strong>Cash Out:</strong>
                        <span id="previewCashOut">--</span>
                    </div>
                    <div class="col-sm-3">
                        <strong>Net Balance:</strong>
                        <span id="previewNetBalance">--</span>
                    </div>
                    <div class="col-sm-3">
                        <strong>Total Records:</strong>
                        <span id="previewTotalTransactions">--</span>
                    </div>
                </div>

                <!-- PREVIEW TABLE -->
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr id="previewTableHead">
                                <!-- Dynamic later -->
                            </tr>
                        </thead>
                        <tbody id="previewTableBody">
                            <tr>
                                <td colspan="6" class="text-center text-muted">
                                    Preview data will appear here
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- EXPORT ACTIONS -->
                <div class="text-right mt-15">
                    <button
                        type="button"
                        class="btn btn-default btn-sm"
                        id="exportCsvBtn"
                    >
                        <i class="icon-file-excel"></i> Export CSV
                    </button>
                </div>
            </div>
        </div>

        <?= $this->Form->end() ?>

    </div>
</div>

<!-- Custom Duration Modal (Exactly like transactions) -->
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
                    <input type="text" id="custom-start-date" class="form-control js-date-picker" placeholder="YYYY-MM-DD">
                </div>
                <div class="form-group">
                    <label>End Date</label>
                    <input type="text" id="custom-end-date" class="form-control js-date-picker" placeholder="YYYY-MM-DD">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="apply-custom-duration">Apply</button>
            </div>
        </div>
    </div>
</div>

<style>
.panel-flat,
.panel-flat .panel-body {
    overflow: visible !important;
}
.col-sm-3 .select2-container,
.col-xs-12 .select2-container {
    width: 100% !important;
    max-width: 100% !important;
}

.select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height: 15px !important;
}

.select2-selection--single .select2-selection__arrow:after {
    margin-top: -5px !important;
}

.select2-container {
    display: block !important;
}

.select2-container .select2-selection--single {
    height: 34px;
    border: 1px solid #ccc;
    border-radius: 4px;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 19px;
}

.select2-selection--single{
    padding: 9px 0;
}

/* Filter button styles - exactly like transactions */
.filter-btn {
    width: 100%;
    text-align: left;
    background-color: #fff;
    border: 1px solid #ccc;
    height: 34px;
    padding: 6px 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.filter-btn span {
    display: flex;
    align-items: center;
}

.filter-btn i {
    margin-right: 8px;
}

.filter-btn .caret {
    margin-left: auto;
}

/* Dropdown styles */
.dropdown {
    width: 100%;
}

.filter-dropdown {
    width: 100%;
    min-width: 250px;
    max-height: 300px;
    overflow-y: auto;
    padding: 5px 0;
}

.filter-option {
    padding: 5px 15px;
}

.filter-option:hover {
    background-color: #f5f5f5;
}

.filter-option .radio,
.filter-option .checkbox {
    margin: 0;
}

.filter-option .radio label,
.filter-option .checkbox label {
    display: block;
    width: 100%;
    cursor: pointer;
}

.filter-actions {
    padding: 10px 15px;
    display: flex;
    justify-content: space-between;
    background-color: #f9f9f9;
    border-top: 1px solid #e5e5e5;
}

/* Fix for radio buttons */
.filter-option .styled {
    margin-right: 5px;
}

/* Mobile responsiveness */
@media (max-width: 767px) {
    .col-xs-12 .select2-container {
        margin-bottom: 10px;
    }
    
    .filter-dropdown {
        max-height: 250px;
    }
}
</style>

<?= $this->Html->script('reports.js') ?>