<?php
$this->assign('title', 'Admin Dashboard');
?>

<script>
window.DASHBOARD_URLS = {
    dailyTransactionChart: '<?= $this->Url->build(['prefix' => 'Admin', 'controller' => 'Dashboard', 'action' => 'daily-transaction-chart']) ?>',
    cashflowChart: '<?= $this->Url->build(['prefix' => 'Admin', 'controller' => 'Dashboard', 'action' => 'cashflow-chart']) ?>',
    categoryUsageChart: '<?= $this->Url->build(['prefix' => 'Admin', 'controller' => 'Dashboard', 'action' => 'category-usage-chart']) ?>',
    filterStats: '<?= $this->Url->build(['prefix' => 'Admin', 'controller' => 'Dashboard', 'action' => 'filter-stats']) ?>'
};
</script>

<div class="panel panel-flat">
    <!-- PANEL HEADER -->
    <div class="panel-heading">
        <div class="row">
            <div class="col-sm-6 col-xs-12">
                <h6 class="panel-title">System Statistics</h6>
            </div>

            <div class="col-sm-6 col-xs-12">
                <form id="dateFilterForm" class="row dashboard-filters">
                    <div class="col-sm-5 col-xs-12 mb-10">
                        <div class="input-group input-group-sm">
                            <span class="input-group-addon">
                                <i class="icon-calendar3"></i>
                            </span>
                            <input
                                type="text"
                                class="form-control js-date-picker"
                                id="start_date"
                                placeholder="Start date"
                            >
                        </div>
                    </div>
                    <div class="col-sm-5 col-xs-12 mb-10">
                        <div class="input-group input-group-sm">
                            <span class="input-group-addon">
                                <i class="icon-calendar3"></i>
                            </span>
                            <input
                                type="text"
                                class="form-control js-date-picker"
                                id="end_date"
                                placeholder="End date"
                            >
                        </div>
                    </div>
                    <div class="col-sm-2 col-xs-12">
                        <button type="submit" class="btn btn-primary btn-sm btn-block">
                            Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- PANEL BODY -->
    <div class="panel-body dashboard-stats">

        <!-- SYSTEM STATISTICS -->
        <div class="row">
            <!-- CARD -->
            <div class="col-lg-3 col-md-4 col-sm-6 col-xs-12 stat-card">
                <div class="panel panel-body">
                    <div class="media">
                        <div class="media-left">
                            <i class="icon-users icon-2x text-slate"></i>
                        </div>
                        <div class="media-body">
                            <h4 class="no-margin" id="totalUsers"><?= number_format($totalUsers) ?></h4>
                            <span class="text-muted">Total Users</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Active Users -->
            <div class="col-lg-3 col-md-4 col-sm-6 col-xs-12 stat-card">
                <div class="panel panel-body">
                    <div class="media">
                        <div class="media-left">
                            <i class="icon-user-check icon-2x text-success"></i>
                        </div>
                        <div class="media-body">
                            <h4 class="no-margin" id="activeUsers"><?= number_format($activeUsers) ?></h4>
                            <span class="text-muted">Active Users</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cashbooks -->
            <div class="col-lg-3 col-md-4 col-sm-6 col-xs-12 stat-card">
                <div class="panel panel-body">
                    <div class="media">
                        <div class="media-left">
                            <i class="icon-book icon-2x text-primary"></i>
                        </div>
                        <div class="media-body">
                            <h4 class="no-margin" id="totalCashbooks"><?= number_format($totalCashbooks) ?></h4>
                            <span class="text-muted">Cashbooks</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Transactions -->
            <div class="col-lg-3 col-md-4 col-sm-6 col-xs-12 stat-card">
                <div class="panel panel-body">
                    <div class="media">
                        <div class="media-left">
                            <i class="icon-list icon-2x text-warning"></i>
                        </div>
                        <div class="media-body">
                            <h4 class="no-margin" id="totalTransactions"><?= number_format($totalTransactions) ?></h4>
                            <span class="text-muted">Transactions</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reports -->
            <div class="col-lg-3 col-md-4 col-sm-6 col-xs-12 stat-card">
                <?= $this->Html->link(
                    '
                    <div class="panel panel-body">
                        <div class="media">
                            <div class="media-left">
                                <i class="icon-file-download2 icon-2x text-info"></i>
                            </div>
                            <div class="media-body">
                                <h4 class="no-margin">Click here</h4>
                                <span class="text-muted">Download Reports</span>
                            </div>
                        </div>
                    </div>
                    ',
                    [
                        'prefix' => 'Admin',
                        'controller' => 'Reports',
                        'action' => 'index'
                    ],
                    ['escape' => false]
                ); ?>
            </div>

        </div>

        <hr>

        <h6 class="text-semibold mb-20">Financial Summary</h6>

        <div class="row">
            <!-- Cash In -->
            <div class="col-lg-3 col-md-4 col-sm-6 col-xs-12 stat-card">
                <div class="panel panel-body">
                    <div class="media">
                        <div class="media-left">
                            <i class="icon-arrow-up16 icon-2x text-success"></i>
                        </div>
                        <div class="media-body">
                            <h4 class="no-margin" id="cashIn"><?= number_format($cashIn, 2) ?></h4>
                            <span class="text-muted">Total Cash-In</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cash Out -->
            <div class="col-lg-3 col-md-4 col-sm-6 col-xs-12 stat-card">
                <div class="panel panel-body">
                    <div class="media">
                        <div class="media-left">
                            <i class="icon-arrow-down16 icon-2x text-danger"></i>
                        </div>
                        <div class="media-body">
                            <h4 class="no-margin" id="cashOut"><?= number_format($cashOut, 2) ?></h4>
                            <span class="text-muted">Total Cash-Out</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Net Balance -->
            <div class="col-lg-3 col-md-4 col-sm-6 col-xs-12 stat-card">
                <div class="panel panel-body">
                    <div class="media">
                        <div class="media-left">
                            <i class="icon-wallet icon-2x text-info"></i>
                        </div>
                        <div class="media-body">
                            <h4 class="no-margin" id="netBalance"><?= number_format($netBalance, 2) ?></h4>
                            <span class="text-muted">Net Balance</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="dashboard-charts">

    <div class="row">
        <div class="col-xs-12">
            <h4 class="text-semibold">Charts & Analytics</h4>
            <hr>
        </div>
    </div>

    <div class="row">
        <!-- Chart 1: Daily Transactions -->
        <div class="col-lg-6 col-md-6 col-sm-12 col-xs-12">
            <div class="panel panel-flat">
                <div class="panel-heading">
                    <h6 class="panel-title">Daily Transaction Volume</h6>
                </div>

                <div class="panel-body">
                    <div id="daily-transactions-chart" style="height:220px;"></div>
                </div>
            </div>
        </div>

        <!-- Chart 2: Cash In vs Cash Out -->
        <div class="col-lg-6 col-md-6 col-sm-12 col-xs-12">
            <div class="panel panel-flat">
                <div class="panel-heading">
                    <h6 class="panel-title">Cash In vs Cash Out</h6>
                </div>

                <div class="panel-body">
                    <div id="cashflow-chart" style="height:220px;"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Chart 3: Category Usage -->
        <div class="col-xs-12">
            <div class="panel panel-flat">
                <div class="panel-heading">
                    <h6 class="panel-title">Category Usage</h6>
                </div>

                <div class="panel-body">
                    <div id="category-chart" style="height:260px;"></div>
                </div>
            </div>
        </div>
    </div>

    
</div>

<!-- /Charts Section -->

<?= $this->Html->css(['dashboard.css',]) ?>
<?= $this->Html->script('dashboard-charts.js') ?>


