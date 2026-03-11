<?php
$this->assign('title', 'Statistics');
?>
<div class="content">

    <?php if ($hasCashbooks): ?>
    
    <!-- FILTERS PANEL - MATCHING TRANSACTIONS UI -->
    <div class="panel panel-flat">
        <div class="panel-body">
            <div class="filter-row">
                <!-- Cashbook Filter - Multi-select -->
                <div class="filter-item">
                    <label>Cashbooks</label>
                    <div class="dropdown">
                        <button class="btn btn-default dropdown-toggle filter-btn" type="button" data-toggle="dropdown" id="cashbook-filter-btn">
                            <i class="icon-drawer"></i>
                            <span id="cashbook-filter-label">All Cashbooks</span>
                            <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu filter-dropdown" id="cashbook-dropdown">
                            <li class="filter-search">
                                <div class="has-feedback">
                                    <input type="text" class="form-control input-sm" id="cashbook-search" placeholder="Search cashbooks">
                                    <i class="icon-search4 form-control-feedback"></i>
                                </div>
                            </li>
                            <li class="filter-option">
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" id="select-all-cashbooks" class="styled">
                                        <strong>Select All</strong>
                                    </label>
                                </div>
                            </li>
                            <li class="divider"></li>
                            <li class="filter-options-container" id="cashbook-options-container">
                                <?php foreach ($accessibleCashbooks as $cashbook): ?>
                                <li class="filter-option cashbook-option" data-cashbook-name="<?= h(strtolower($cashbook->name)) ?>">
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="cashbook_ids[]" value="<?= $cashbook->id ?>" class="styled cashbook-checkbox">
                                            <?= h($cashbook->name) ?>
                                            <?php if ($cashbook->user_id == $this->request->getAttribute('identity')->id): ?>
                                                <small class="text-muted">(Owner)</small>
                                            <?php endif; ?>
                                        </label>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            </li>
                            <li class="divider"></li>
                            <li class="filter-footer">
                                <button type="button" class="btn btn-link btn-sm" id="clear-cashbook-filter">Clear</button>
                                <button type="button" class="btn btn-primary btn-sm" id="apply-cashbook-filter">Apply</button>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Category Filter - Multi-select -->
                <div class="filter-item">
                    <label>Categories</label>
                    <div class="dropdown">
                        <button class="btn btn-default dropdown-toggle filter-btn" type="button" data-toggle="dropdown" id="category-filter-btn">
                            <i class="icon-tag"></i>
                            <span id="category-filter-label">All Categories</span>
                            <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu filter-dropdown wide-dropdown" id="category-dropdown">
                            <li class="filter-search">
                                <div class="has-feedback">
                                    <input type="text" class="form-control input-sm" id="category-search" placeholder="Search categories">
                                    <i class="icon-search4 form-control-feedback"></i>
                                </div>
                            </li>
                            <li class="filter-option">
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" id="select-all-categories" class="styled">
                                        <strong>Select All</strong>
                                    </label>
                                </div>
                            </li>
                            <li class="divider"></li>
                            <li class="filter-options-container" id="category-options-container">
                                <?php foreach ($categories as $category): ?>
                                <li class="filter-option category-option" data-category-name="<?= h(strtolower($category->name)) ?>">
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="category_ids[]" value="<?= $category->id ?>" class="styled category-checkbox">
                                            <?= h($category->name) ?>
                                        </label>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            </li>
                            <li class="divider"></li>
                            <li class="filter-footer">
                                <button type="button" class="btn btn-link btn-sm" id="clear-category-filter">Clear</button>
                                <button type="button" class="btn btn-primary btn-sm" id="apply-category-filter">Apply</button>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Duration Filter -->
                <div class="filter-item">
                    <label>Duration</label>
                    <div class="dropdown">
                        <button class="btn btn-default dropdown-toggle filter-btn" type="button" data-toggle="dropdown" id="duration-filter-btn">
                            <i class="icon-calendar"></i>
                            <span id="duration-filter-label">This Month</span>
                            <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu filter-dropdown" id="duration-dropdown">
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
                                        <input type="radio" name="duration" value="this_week" class="styled">
                                        This Week
                                    </label>
                                </div>
                            </li>
                            <li class="filter-option">
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="duration" value="last_week" class="styled">
                                        Last Week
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
                                        <input type="radio" name="duration" value="this_year" class="styled">
                                        This Year
                                    </label>
                                </div>
                            </li>
                            <li class="filter-option">
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="duration" value="last_year" class="styled">
                                        Last Year
                                    </label>
                                </div>
                            </li>
                            <li class="filter-option">
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="duration" value="custom" class="styled">
                                        Custom Range
                                    </label>
                                </div>
                            </li>
                            <li class="divider"></li>
                            <li class="filter-footer">
                                <button type="button" class="btn btn-link btn-sm" id="clear-duration-filter">Clear</button>
                                <button type="button" class="btn btn-primary btn-sm" id="apply-duration-filter">Apply</button>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Custom Date Range (initially hidden) -->
                <div class="filter-item custom-date-range" style="display: none;">
                    <div class="row">
                        <div class="col-xs-6 date-field">
                            <label>From</label>
                            <input type="text" class="form-control input-sm js-date-picker" id="stats-from-date" placeholder="Start Date">
                            <i class="icon-calendar3 date-icon"></i>
                        </div>
                        <div class="col-xs-6 date-field">
                            <label>To</label>
                            <input type="text" class="form-control input-sm js-date-picker" id="stats-to-date" placeholder="End Date">
                            <i class="icon-calendar3 date-icon"></i>
                        </div>
                    </div>
                </div>

                <!-- Apply Button -->
                <div class="filter-actions">
                    <button class="btn btn-primary" id="apply-stats-filter">
                        <i class="icon-stats-bars"></i> Apply Filters
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- LINE CHART PANEL -->
    <div class="panel panel-flat">
        <div class="panel-heading">
            <h5 class="panel-title">Balance Trend</h5>
        </div>
        <div class="panel-body">
            <div class="chart-container">
                <div class="chart has-fixed-height" id="balance-line-chart"></div>
                <div id="line-chart-empty" class="empty-state" style="display: none;">
                    <i class="icon-chart-line empty-icon-large"></i>
                    <h5>No data available</h5>
                    <p class="text-muted">Apply filters to view balance trend</p>
                </div>
            </div>
        </div>
    </div>

    <!-- BAR CHART PANEL -->
    <div class="panel panel-flat">
        <div class="panel-heading">
            <h5 class="panel-title">Cash In vs Cash Out</h5>
        </div>
        <div class="panel-body">
            <div class="chart-container">
                <div class="chart has-fixed-height" id="cash-bar-chart"></div>
                <div id="bar-chart-empty" class="empty-state" style="display: none;">
                    <i class="icon-chart-bar empty-icon-large"></i>
                    <h5>No data available</h5>
                    <p class="text-muted">Apply filters to view cash flow</p>
                </div>
            </div>
        </div>
    </div>
    
    <?php else: ?>
    
    <!-- EMPTY STATE - NO CASHBOOKS -->
    <div class="panel panel-flat">
        <div class="panel-body">
            <div class="empty-state">
                <i class="icon-drawer empty-icon-large"></i>
                <h5>No Cashbooks Found</h5>
                <p class="text-muted">You don't have any cashbooks yet. Create a cashbook to view statistics.</p>
                <a href="<?= $this->Url->build(['controller' => 'Transactions', 'action' => 'index']) ?>" class="btn btn-primary">
                    <i class="icon-plus3"></i> Go to Transactions
                </a>
            </div>
        </div>
    </div>
    
    <?php endif; ?>
</div>

<!-- Custom Duration Modal -->
<div class="modal fade" id="customDurationModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h5 class="modal-title">Select Custom Date Range</h5>
            </div>
            <div class="modal-body">
                <div class="form-group date-field">
                    <label>Start Date</label>
                    <input type="text" id="custom-start-date" class="form-control js-date-picker" placeholder="YYYY-MM-DD">
                    <i class="icon-calendar3 date-icon"></i>
                </div>
                <div class="form-group date-field">
                    <label>End Date</label>
                    <input type="text" id="custom-end-date" class="form-control js-date-picker" placeholder="YYYY-MM-DD">
                    <i class="icon-calendar3 date-icon"></i>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="apply-custom-duration">Apply</button>
            </div>
        </div>
    </div>
</div>

<?= $this->Html->css(['statistics.css']) ?>
<script>
    window.fetchData = '<?= $this->Url->build(['controller' => 'Statistics', 'action' => 'fetch-data']) ?>';
</script>
<?= $this->Html->script('statistics.js') ?>