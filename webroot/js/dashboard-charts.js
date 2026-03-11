/* =========================================================
 * GLOBAL VARIABLES
 * ========================================================= */
var dailyTransactionsChart;
var cashflowChart;
var categoryChart;

/* =========================================================
 * HELPER FUNCTION TO CHECK EMPTY DATA
 * ========================================================= */
function hasData(response) {
    if (!response) return false;

    // For daily transactions chart
    if (response.dates && response.dates.length > 0) return true;

    // For cashflow chart
    if (response.dates && response.dates.length > 0) return true;

    // For category chart
    if (response.data && response.data.length > 0) return true;

    return false;
}

/* =========================================================
 * SHOW NO DATA MESSAGE
 * ========================================================= */
function showNoDataMessage(chart, elementId, message = 'No data available for the selected period') {
    if (!chart) return;

    chart.clear();
    chart.setOption({
        title: {
            text: message,
            left: 'center',
            top: 'center',
            textStyle: {
                color: '#999',
                fontSize: 14,
                fontWeight: 'normal'
            }
        },
        xAxis: { show: false },
        yAxis: { show: false },
        series: []
    });
}

/* =========================================================
 * FORMAT DATE LABELS BASED ON DATE RANGE
 * ========================================================= */
function formatDateLabels(dates) {
    if (!dates || dates.length === 0) return dates;

    // If more than 15 dates, show abbreviated format
    if (dates.length > 15) {
        return dates.map(date => {
            // Format as "DD MMM" (e.g., "15 Jan")
            const parts = date.split('-');
            if (parts.length === 3) {
                const month = parts[1];
                const day = parts[2];
                const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                return `${parseInt(day)} ${monthNames[parseInt(month) - 1]}`;
            }
            return date;
        });
    }

    return dates;
}

/* =========================================================
 * DAILY TRANSACTIONS CHART LOADER
 * ========================================================= */
function loadDailyTransactionsChart() {
    var startDate = $('#start_date').val();
    var endDate = $('#end_date').val();

    $.ajax({
        url: window.DASHBOARD_URLS.dailyTransactionChart,
        type: 'GET',
        dataType: 'json',
        data: {
            start_date: startDate,
            end_date: endDate
        },
        success: function (response) {
            if (!hasData(response)) {
                showNoDataMessage(dailyTransactionsChart, 'daily-transactions-chart');
                return;
            }

            // Format dates for better display
            const formattedDates = formatDateLabels(response.dates);

            // Determine label rotation based on number of dates
            const labelRotation = response.dates.length > 10 ? 45 : 0;

            dailyTransactionsChart.clear();
            dailyTransactionsChart.setOption({
                tooltip: {
                    trigger: 'axis',
                    axisPointer: { type: 'shadow' }
                },
                grid: {
                    left: '10%',
                    right: '5%',
                    bottom: '15%',
                    top: '10%',
                    containLabel: true
                },
                xAxis: {
                    type: 'category',
                    name: 'Transaction Date',
                    nameLocation: 'middle',
                    nameGap: 35,
                    axisLabel: {
                        rotate: labelRotation,
                        interval: 0,
                        margin: 10,
                        fontWeight: 'normal',
                        fontSize: 11
                    },
                    data: formattedDates
                },
                yAxis: {
                    type: 'value',
                    name: 'Number of Transactions',
                    nameLocation: 'middle',
                    nameGap: 45,
                    axisLabel: {
                        fontSize: 11
                    }
                },
                series: [{
                    name: 'Transactions',
                    type: 'bar',
                    data: response.counts,
                    itemStyle: {
                        color: '#1AB394',
                        borderRadius: [4, 4, 0, 0]
                    },
                    barWidth: response.dates.length > 20 ? 8 : 15
                }]
            });
        },
        error: function () {
            showNoDataMessage(dailyTransactionsChart, 'daily-transactions-chart', 'Error loading data');
        }
    });
}

/* =========================================================
 * CASH IN VS CASH OUT CHART LOADER
 * ========================================================= */
function loadCashflowChart() {
    var startDate = $('#start_date').val();
    var endDate = $('#end_date').val();

    $.ajax({
        url: window.DASHBOARD_URLS.cashflowChart,
        type: 'GET',
        dataType: 'json',
        data: {
            start_date: startDate,
            end_date: endDate
        },
        success: function (response) {
            if (!hasData(response)) {
                showNoDataMessage(cashflowChart, 'cashflow-chart');
                return;
            }

            // Format dates for better display
            const formattedDates = formatDateLabels(response.dates);

            // Determine label rotation based on number of dates
            const labelRotation = response.dates.length > 10 ? 45 : 0;

            cashflowChart.clear();
            cashflowChart.setOption({
                tooltip: {
                    trigger: 'axis',
                    axisPointer: { type: 'shadow' }
                },
                legend: {
                    data: ['Cash In', 'Cash Out'],
                    left: 'center',
                    bottom: 0,
                    icon: 'roundRect',
                    itemWidth: 12,
                    itemHeight: 8
                },
                grid: {
                    left: '10%',
                    right: '5%',
                    bottom: '20%',
                    top: '10%',
                    containLabel: true
                },
                xAxis: {
                    type: 'category',
                    name: 'Transaction Date',
                    nameLocation: 'middle',
                    nameGap: 35,
                    axisLabel: {
                        rotate: labelRotation,
                        interval: 0,
                        margin: 10,
                        fontWeight: 'normal',
                        fontSize: 11
                    },
                    data: formattedDates
                },
                yAxis: {
                    type: 'value',
                    name: 'Amount',
                    nameLocation: 'middle',
                    nameGap: 55,
                    axisLabel: {
                        fontSize: 11
                    }
                },
                series: [
                    {
                        name: 'Cash In',
                        type: 'line',
                        smooth: true,
                        data: response.cash_in,
                        lineStyle: { color: '#1AB394', width: 2.5 },
                        symbol: 'circle',
                        symbolSize: 6,
                        areaStyle: {
                            color: 'rgba(26, 179, 148, 0.1)'
                        }
                    },
                    {
                        name: 'Cash Out',
                        type: 'line',
                        smooth: true,
                        data: response.cash_out,
                        lineStyle: { color: '#F44336', width: 2.5 },
                        symbol: 'circle',
                        symbolSize: 6,
                        areaStyle: {
                            color: 'rgba(244, 67, 54, 0.1)'
                        }
                    }
                ]
            });
        },
        error: function () {
            showNoDataMessage(cashflowChart, 'cashflow-chart', 'Error loading data');
        }
    });
}

/* =========================================================
 * CATEGORY USAGE CHART LOADER
 * ========================================================= */
function loadCategoryUsageChart() {
    var startDate = $('#start_date').val();
    var endDate = $('#end_date').val();

    $.ajax({
        url: window.DASHBOARD_URLS.categoryUsageChart,
        type: 'GET',
        dataType: 'json',
        data: {
            start_date: startDate,
            end_date: endDate
        },
        success: function (response) {
            if (!hasData(response)) {
                showNoDataMessage(categoryChart, 'category-chart');
                return;
            }

            // If too many categories, limit display
            let chartData = response.data;
            let otherCount = 0;

            if (chartData.length > 8) {
                // Sort by value descending
                chartData.sort((a, b) => b.value - a.value);

                // Take top 7
                const topCategories = chartData.slice(0, 7);

                // Sum the rest as "Others"
                const others = chartData.slice(7);
                const othersValue = others.reduce((sum, item) => sum + item.value, 0);

                if (othersValue > 0) {
                    topCategories.push({
                        name: 'Others',
                        value: othersValue
                    });
                }

                chartData = topCategories;
            }

            categoryChart.clear();
            categoryChart.setOption({
                tooltip: {
                    trigger: 'item',
                    formatter: '{b}: {c} ({d}%)'
                },
                legend: {
                    orient: 'vertical',
                    left: 'left',
                    type: 'scroll',
                    pageIconColor: '#1AB394',
                    pageTextStyle: { color: '#333' },
                    formatter: function (name) {
                        // Truncate long category names
                        if (name.length > 15) {
                            return name.substring(0, 12) + '...';
                        }
                        return name;
                    }
                },
                series: [{
                    name: 'Category Usage',
                    type: 'pie',
                    radius: ['45%', '65%'],
                    center: ['55%', '55%'],
                    avoidLabelOverlap: true,
                    label: {
                        show: true,
                        position: 'outside',
                        formatter: function (params) {
                            // Only show label if percentage is > 3%
                            if (params.percent < 3) return '';
                            return params.name + ': ' + params.percent.toFixed(1) + '%';
                        },
                        fontSize: 11
                    },
                    emphasis: {
                        label: {
                            show: true,
                            fontWeight: 'bold'
                        }
                    },
                    data: chartData,
                    itemStyle: {
                        borderRadius: 8,
                        borderColor: '#fff',
                        borderWidth: 2
                    }
                }]
            });
        },
        error: function () {
            showNoDataMessage(categoryChart, 'category-chart', 'Error loading data');
        }
    });
}

/* =========================================================
 * WAIT FOR DASHBOARD_URLS TO BE DEFINED
 * ========================================================= */
(function () {
    // Check if DASHBOARD_URLS is defined
    if (typeof window.DASHBOARD_URLS === 'undefined') {
        console.warn('DASHBOARD_URLS not defined yet, waiting...');

        // Retry every 100ms until defined
        var checkInterval = setInterval(function () {
            if (typeof window.DASHBOARD_URLS !== 'undefined') {
                console.log('DASHBOARD_URLS now defined, initializing dashboard');
                clearInterval(checkInterval);
                initializeDashboard();
            }
        }, 100);
    } else {
        // Already defined, initialize immediately
        initializeDashboard();
    }
})();

function initializeDashboard() {
    // Check if chart containers exist
    if (!$('#daily-transactions-chart').length ||
        !$('#cashflow-chart').length ||
        !$('#category-chart').length) {
        console.error('Chart containers not found');
        return;
    }

    /* ---------------------------------------------
     * INIT CHARTS (ONLY ONCE)
     * --------------------------------------------- */
    dailyTransactionsChart = echarts.init(
        document.getElementById('daily-transactions-chart')
    );

    cashflowChart = echarts.init(
        document.getElementById('cashflow-chart')
    );

    categoryChart = echarts.init(
        document.getElementById('category-chart')
    );

    // Show loading state initially
    showNoDataMessage(dailyTransactionsChart, 'daily-transactions-chart', 'Loading data...');
    showNoDataMessage(cashflowChart, 'cashflow-chart', 'Loading data...');
    showNoDataMessage(categoryChart, 'category-chart', 'Loading data...');

    /* ---------------------------------------------
     * INITIAL LOAD
     * --------------------------------------------- */
    setTimeout(function () {
        loadDailyTransactionsChart();
        loadCashflowChart();
        loadCategoryUsageChart();
    }, 100);

    /* ---------------------------------------------
     * DATE FILTER SUBMISSION (STATS + CHARTS)
     * --------------------------------------------- */
    $('#dateFilterForm').on('submit', function (e) {
        e.preventDefault();

        // Show loading on charts
        showNoDataMessage(dailyTransactionsChart, 'daily-transactions-chart', 'Loading data...');
        showNoDataMessage(cashflowChart, 'cashflow-chart', 'Loading data...');
        showNoDataMessage(categoryChart, 'category-chart', 'Loading data...');

        // ---- Update stats ----
        $.ajax({
            url: window.DASHBOARD_URLS.filterStats,
            type: 'GET',
            dataType: 'json',
            data: {
                start_date: $('#start_date').val(),
                end_date: $('#end_date').val()
            },
            success: function (res) {
                if (res.success) {
                    $('#totalUsers').text(res.totalUsers);
                    $('#activeUsers').text(res.activeUsers);
                    $('#totalCashbooks').text(res.totalCashbooks);
                    $('#totalTransactions').text(res.totalTransactions);
                    $('#cashIn').text(res.cashIn);
                    $('#cashOut').text(res.cashOut);
                    $('#netBalance').text(res.netBalance);

                    Notify.success('Statistics updated successfully');
                } else {
                    Notify.error('Unable to fetch statistics');
                }
            },
            error: function () {
                Notify.error('Server error occurred');
            }
        });

        // Reload charts with new date range
        loadDailyTransactionsChart();
        loadCashflowChart();
        loadCategoryUsageChart();
    });

    /* ---------------------------------------------
     * WINDOW RESIZE
     * --------------------------------------------- */
    $(window).on('resize', function () {
        if (dailyTransactionsChart) dailyTransactionsChart.resize();
        if (cashflowChart) cashflowChart.resize();
        if (categoryChart) categoryChart.resize();
    });
}