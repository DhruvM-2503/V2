// Global variables for charts
let lineChart = null;
let barChart = null;
let lineChartEl = null;
let barChartEl = null;

// Filter state
window.filterState = {
    cashbookIds: [],
    categoryIds: [],
    duration: 'this_month',
    startDate: null,
    endDate: null
};

document.addEventListener('DOMContentLoaded', function () {

    // Check if user has cashbooks
    const hasCashbooks = document.querySelector('.filter-row') !== null;
    if (!hasCashbooks) {
        return;
    }

    // Initialize date pickers with Flatpickr
    initializeDatePickers();

    // Initialize charts without dummy data
    initCharts();

    // Initialize filter event listeners
    initializeFilters();

    // Load initial data with default filter (This Month)
    setTimeout(() => {
        applyFilters();
    }, 200);

    /* ===========================
       INITIALIZE DATE PICKERS WITH FLATPICKR
    ============================ */
    function initializeDatePickers() {
        // Initialize all date pickers with calendar only (no manual typing)
        // Using Flatpickr instead of jQuery datepicker

        // For stats from/to dates
        if (document.getElementById('stats-from-date')) {
            flatpickr('#stats-from-date', {
                dateFormat: 'Y-m-d',
                allowInput: false,  // Disable manual typing
                disableMobile: true,
                maxDate: 'today',
                position: 'auto',
                defaultDate: getDefaultFromDate()
            });
        }

        if (document.getElementById('stats-to-date')) {
            flatpickr('#stats-to-date', {
                dateFormat: 'Y-m-d',
                allowInput: false,  // Disable manual typing
                disableMobile: true,
                maxDate: 'today',
                position: 'auto',
                defaultDate: 'today'
            });
        }

        // For custom duration modal dates
        if (document.getElementById('custom-start-date')) {
            flatpickr('#custom-start-date', {
                dateFormat: 'Y-m-d',
                allowInput: false,  // Disable manual typing
                disableMobile: true,
                maxDate: 'today',
                position: 'auto',
                defaultDate: getDefaultFromDate()
            });
        }

        if (document.getElementById('custom-end-date')) {
            flatpickr('#custom-end-date', {
                dateFormat: 'Y-m-d',
                allowInput: false,  // Disable manual typing
                disableMobile: true,
                maxDate: 'today',
                position: 'auto',
                defaultDate: 'today'
            });
        }

        // Set default dates for custom range
        setDefaultCustomDates();
    }

    function getDefaultFromDate() {
        const thirtyDaysAgo = new Date();
        thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
        return thirtyDaysAgo.toISOString().split('T')[0];
    }

    /* ===========================
       INITIALIZE ECHARTS
    ============================ */
    function initCharts() {
        lineChartEl = document.getElementById('balance-line-chart');
        barChartEl = document.getElementById('cash-bar-chart');

        if (lineChartEl) {
            lineChart = echarts.init(lineChartEl);
            lineChart.setOption(getEmptyLineChartOption());

            window.addEventListener('resize', function () {
                if (lineChart) lineChart.resize();
            });
        }

        if (barChartEl) {
            barChart = echarts.init(barChartEl);
            barChart.setOption(getEmptyBarChartOption());

            window.addEventListener('resize', function () {
                if (barChart) barChart.resize();
            });
        }
    }

    function getEmptyLineChartOption() {
        return {
            title: { text: 'Balance Trend', left: 'center' },
            tooltip: { trigger: 'axis' },
            xAxis: { type: 'category', data: [] },
            yAxis: { type: 'value' },
            series: [{
                name: 'Balance',
                type: 'line',
                data: [],
                smooth: true,
                lineStyle: { width: 2 },
                itemStyle: { color: '#007bff' }
            }],
            grid: {
                containLabel: true,
                bottom: 30
            }
        };
    }

    function getEmptyBarChartOption() {
        return {
            title: { text: 'Cash In vs Cash Out', left: 'center' },
            tooltip: { trigger: 'axis' },
            legend: { data: ['Cash In', 'Cash Out'], top: 'bottom' },
            xAxis: { type: 'category', data: [] },
            yAxis: { type: 'value' },
            series: [
                { name: 'Cash In', type: 'bar', data: [], itemStyle: { color: '#28a745' } },
                { name: 'Cash Out', type: 'bar', data: [], itemStyle: { color: '#dc3545' } }
            ],
            grid: {
                containLabel: true,
                bottom: 60
            }
        };
    }

    /* ===========================
       FILTER EVENT LISTENERS
    ============================ */
    function initializeFilters() {

        // ===== CASHBOOK FILTER =====
        // Search functionality
        document.getElementById('cashbook-search')?.addEventListener('keyup', function () {
            const searchTerm = this.value.toLowerCase();
            document.querySelectorAll('.cashbook-option').forEach(option => {
                const cashbookName = option.dataset.cashbookName || '';
                option.style.display = cashbookName.includes(searchTerm) ? 'block' : 'none';
            });
        });

        // Select all cashbooks
        document.getElementById('select-all-cashbooks')?.addEventListener('change', function () {
            const isChecked = this.checked;
            document.querySelectorAll('.cashbook-checkbox').forEach(cb => {
                cb.checked = isChecked;
            });
            updateCashbookFilterLabel();
        });

        // Individual cashbook checkboxes
        document.querySelectorAll('.cashbook-checkbox').forEach(cb => {
            cb.addEventListener('change', function () {
                updateCashbookFilterLabel();

                // Update "Select All" checkbox state
                const allCheckboxes = document.querySelectorAll('.cashbook-checkbox');
                const checkedCheckboxes = document.querySelectorAll('.cashbook-checkbox:checked');
                const selectAllCheckbox = document.getElementById('select-all-cashbooks');

                if (selectAllCheckbox) {
                    selectAllCheckbox.checked = allCheckboxes.length === checkedCheckboxes.length;
                    selectAllCheckbox.indeterminate = checkedCheckboxes.length > 0 && checkedCheckboxes.length < allCheckboxes.length;
                }
            });
        });

        // Clear cashbook filter
        document.getElementById('clear-cashbook-filter')?.addEventListener('click', function () {
            document.querySelectorAll('.cashbook-checkbox').forEach(cb => {
                cb.checked = false;
            });
            document.getElementById('select-all-cashbooks').checked = false;
            document.getElementById('select-all-cashbooks').indeterminate = false;
            updateCashbookFilterLabel();
            $('#cashbook-filter-btn').parent().removeClass('open');
        });

        // Apply cashbook filter
        document.getElementById('apply-cashbook-filter')?.addEventListener('click', function () {
            $('#cashbook-filter-btn').parent().removeClass('open');
            // Don't auto-apply, wait for main apply button
        });

        // ===== CATEGORY FILTER =====
        // Search functionality
        document.getElementById('category-search')?.addEventListener('keyup', function () {
            const searchTerm = this.value.toLowerCase();
            document.querySelectorAll('.category-option').forEach(option => {
                const categoryName = option.dataset.categoryName || '';
                option.style.display = categoryName.includes(searchTerm) ? 'block' : 'none';
            });
        });

        // Select all categories
        document.getElementById('select-all-categories')?.addEventListener('change', function () {
            const isChecked = this.checked;
            document.querySelectorAll('.category-checkbox').forEach(cb => {
                cb.checked = isChecked;
            });
            updateCategoryFilterLabel();
        });

        // Individual category checkboxes
        document.querySelectorAll('.category-checkbox').forEach(cb => {
            cb.addEventListener('change', function () {
                updateCategoryFilterLabel();

                // Update "Select All" checkbox state
                const allCheckboxes = document.querySelectorAll('.category-checkbox');
                const checkedCheckboxes = document.querySelectorAll('.category-checkbox:checked');
                const selectAllCheckbox = document.getElementById('select-all-categories');

                if (selectAllCheckbox) {
                    selectAllCheckbox.checked = allCheckboxes.length === checkedCheckboxes.length;
                    selectAllCheckbox.indeterminate = checkedCheckboxes.length > 0 && checkedCheckboxes.length < allCheckboxes.length;
                }
            });
        });

        // Clear category filter
        document.getElementById('clear-category-filter')?.addEventListener('click', function () {
            document.querySelectorAll('.category-checkbox').forEach(cb => {
                cb.checked = false;
            });
            document.getElementById('select-all-categories').checked = false;
            document.getElementById('select-all-categories').indeterminate = false;
            updateCategoryFilterLabel();
            $('#category-filter-btn').parent().removeClass('open');
        });

        // Apply category filter
        document.getElementById('apply-category-filter')?.addEventListener('click', function () {
            $('#category-filter-btn').parent().removeClass('open');
            // Don't auto-apply, wait for main apply button
        });

        // ===== DURATION FILTER =====
        document.querySelectorAll('input[name="duration"]').forEach(radio => {
            radio.addEventListener('change', function () {
                if (this.value !== 'custom') {
                    window.filterState.duration = this.value;
                    window.filterState.startDate = null;
                    window.filterState.endDate = null;

                    // Hide custom date range
                    document.querySelector('.custom-date-range').style.display = 'none';

                    // Update label
                    updateDurationLabel(this.value);
                }
            });
        });

        // Custom duration radio click
        document.querySelector('input[name="duration"][value="custom"]')?.addEventListener('click', function () {
            document.querySelector('.custom-date-range').style.display = 'block';

            // Set default dates in modal if not set
            setDefaultModalDates();

            setTimeout(() => {
                $('#customDurationModal').modal('show');
            }, 100);
        });

        // Apply custom duration
        document.getElementById('apply-custom-duration')?.addEventListener('click', function () {
            const startDate = document.getElementById('custom-start-date')?.value;
            const endDate = document.getElementById('custom-end-date')?.value;

            if (!startDate && !endDate) {
                alert('Please select at least one date');
                return;
            }

            // Validate dates
            if (startDate && endDate && startDate > endDate) {
                alert('Start date cannot be after end date');
                return;
            }

            window.filterState.duration = 'custom';
            window.filterState.startDate = startDate || null;
            window.filterState.endDate = endDate || null;

            // Also update the main from/to fields
            document.getElementById('stats-from-date').value = startDate || '';
            document.getElementById('stats-to-date').value = endDate || '';

            // Update label
            updateDurationLabel('custom', startDate, endDate);

            // Close modal
            $('#customDurationModal').modal('hide');
        });

        // Clear duration filter
        document.getElementById('clear-duration-filter')?.addEventListener('click', function () {
            document.querySelector('input[name="duration"][value="this_month"]').checked = true;
            window.filterState.duration = 'this_month';
            window.filterState.startDate = null;
            window.filterState.endDate = null;
            document.querySelector('.custom-date-range').style.display = 'none';

            // Clear custom date fields
            document.getElementById('custom-start-date').value = '';
            document.getElementById('custom-end-date').value = '';
            document.getElementById('stats-from-date').value = '';
            document.getElementById('stats-to-date').value = '';

            updateDurationLabel('this_month');
            $('#duration-filter-btn').parent().removeClass('open');
        });

        // Apply duration filter
        document.getElementById('apply-duration-filter')?.addEventListener('click', function () {
            $('#duration-filter-btn').parent().removeClass('open');
        });

        // Main Apply button
        document.getElementById('apply-stats-filter')?.addEventListener('click', function () {
            applyFilters();
        });

        // When modal is hidden, update the main custom range fields if dates were selected
        $('#customDurationModal').on('hidden.bs.modal', function () {
            // If no dates were selected and custom is selected, revert to default
            if (window.filterState.duration === 'custom' && !window.filterState.startDate && !window.filterState.endDate) {
                document.querySelector('input[name="duration"][value="this_month"]').checked = true;
                window.filterState.duration = 'this_month';
                document.querySelector('.custom-date-range').style.display = 'none';
                updateDurationLabel('this_month');
            }
        });
    }

    function setDefaultModalDates() {
        const today = new Date().toISOString().split('T')[0];
        const thirtyDaysAgo = new Date();
        thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
        const fromDateISO = thirtyDaysAgo.toISOString().split('T')[0];

        const customStart = document.getElementById('custom-start-date');
        const customEnd = document.getElementById('custom-end-date');

        if (!customStart.value) {
            customStart.value = fromDateISO;
        }
        if (!customEnd.value) {
            customEnd.value = today;
        }
    }

    function updateCashbookFilterLabel() {
        const checkedBoxes = document.querySelectorAll('.cashbook-checkbox:checked');
        const count = checkedBoxes.length;
        const label = document.getElementById('cashbook-filter-label');
        const badge = document.getElementById('cashbook-count-badge');

        if (count === 0) {
            label.textContent = 'All Cashbooks';
            if (badge) badge.style.display = 'none';
            window.filterState.cashbookIds = [];
        } else {
            if (count === 1) {
                // Get the cashbook name
                const firstChecked = checkedBoxes[0].closest('.cashbook-option');
                const nameElement = firstChecked?.querySelector('label')?.childNodes[0]?.nodeValue?.trim();
                label.textContent = nameElement || '1 Cashbook';
            } else {
                label.textContent = count + ' Cashbooks';
            }

            if (badge) {
                badge.textContent = count;
                badge.style.display = 'inline';
            }

            // Update filter state
            window.filterState.cashbookIds = Array.from(checkedBoxes).map(cb => cb.value);
        }
    }

    function updateCategoryFilterLabel() {
        const checkedBoxes = document.querySelectorAll('.category-checkbox:checked');
        const count = checkedBoxes.length;
        const label = document.getElementById('category-filter-label');
        const badge = document.getElementById('category-count-badge');

        if (count === 0) {
            label.textContent = 'All Categories';
            if (badge) badge.style.display = 'none';
            window.filterState.categoryIds = [];
        } else {
            if (count === 1) {
                // Get the category name
                const firstChecked = checkedBoxes[0].closest('.category-option');
                const nameElement = firstChecked?.querySelector('label')?.childNodes[0]?.nodeValue?.trim();
                label.textContent = nameElement || '1 Category';
            } else {
                label.textContent = count + ' Categories';
            }

            if (badge) {
                badge.textContent = count;
                badge.style.display = 'inline';
            }

            // Update filter state
            window.filterState.categoryIds = Array.from(checkedBoxes).map(cb => cb.value);
        }
    }

    function updateDurationLabel(duration, startDate = null, endDate = null) {
        const label = document.getElementById('duration-filter-label');
        if (!label) return;

        if (duration === 'custom' && startDate && endDate) {
            label.textContent = startDate + ' to ' + endDate;
        } else if (duration === 'custom' && startDate) {
            label.textContent = 'From ' + startDate;
        } else if (duration === 'custom' && endDate) {
            label.textContent = 'Until ' + endDate;
        } else {
            const durationMap = {
                'today': 'Today',
                'yesterday': 'Yesterday',
                'this_week': 'This Week',
                'last_week': 'Last Week',
                'this_month': 'This Month',
                'last_month': 'Last Month',
                'this_year': 'This Year',
                'last_year': 'Last Year'
            };
            label.textContent = durationMap[duration] || 'This Month';
        }
    }

    /* ===========================
       APPLY FILTERS & FETCH DATA
    ============================ */
    function applyFilters() {
        // Get current filter values from checkboxes
        updateCashbookFilterLabel();
        updateCategoryFilterLabel();

        // Get custom dates if set
        let startDate = window.filterState.startDate;
        let endDate = window.filterState.endDate;

        // If custom duration but no dates set, get from input fields
        if (window.filterState.duration === 'custom') {
            const fromInput = document.getElementById('stats-from-date')?.value;
            const toInput = document.getElementById('stats-to-date')?.value;

            startDate = fromInput || startDate;
            endDate = toInput || endDate;

            // Update filter state
            window.filterState.startDate = startDate;
            window.filterState.endDate = endDate;
        }

        // Show loading state
        showLoading();

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || window.CSRF_TOKEN;

        fetch(window.fetchData, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({
                cashbook_ids: window.filterState.cashbookIds,
                category_ids: window.filterState.categoryIds,
                duration: window.filterState.duration,
                start_date: startDate,
                end_date: endDate
            })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateCharts(data);
                } else {
                    showEmptyState();
                }
            })
            .catch(err => {
                console.error('Error fetching chart data:', err);
                showEmptyState();
            });
    }

    function updateCharts(data) {
        const lineChartEmpty = document.getElementById('line-chart-empty');
        const barChartEmpty = document.getElementById('bar-chart-empty');
        const lineChartContainer = document.getElementById('balance-line-chart');
        const barChartContainer = document.getElementById('cash-bar-chart');

        if (data.hasData && data.dates.length > 0) {
            // Hide empty states, show charts
            if (lineChartEmpty) lineChartEmpty.style.display = 'none';
            if (barChartEmpty) barChartEmpty.style.display = 'none';
            if (lineChartContainer) lineChartContainer.style.display = 'block';
            if (barChartContainer) barChartContainer.style.display = 'block';

            // Update Line Chart
            if (lineChart) {
                lineChart.setOption({
                    xAxis: { data: data.dates },
                    series: [{ data: data.balances }]
                });
            }

            // Update Bar Chart
            if (barChart) {
                barChart.setOption({
                    xAxis: { data: data.dates },
                    series: [
                        { data: data.cashIn },
                        { data: data.cashOut }
                    ]
                });
            }
        } else {
            showEmptyState();
        }
    }

    function showEmptyState() {
        const lineChartEmpty = document.getElementById('line-chart-empty');
        const barChartEmpty = document.getElementById('bar-chart-empty');
        const lineChartContainer = document.getElementById('balance-line-chart');
        const barChartContainer = document.getElementById('cash-bar-chart');

        if (lineChartEmpty) lineChartEmpty.style.display = 'block';
        if (barChartEmpty) barChartEmpty.style.display = 'block';
        if (lineChartContainer) lineChartContainer.style.display = 'none';
        if (barChartContainer) barChartContainer.style.display = 'none';

        // Clear charts
        if (lineChart) {
            lineChart.setOption({
                xAxis: { data: [] },
                series: [{ data: [] }]
            });
        }

        if (barChart) {
            barChart.setOption({
                xAxis: { data: [] },
                series: [
                    { data: [] },
                    { data: [] }
                ]
            });
        }
    }

    function showLoading() {
        // Optional: Add loading indicator
    }

    function setDefaultCustomDates() {
        const today = new Date().toISOString().split('T')[0];
        const thirtyDaysAgo = new Date();
        thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
        const fromDateISO = thirtyDaysAgo.toISOString().split('T')[0];

        const fromInput = document.getElementById('stats-from-date');
        const toInput = document.getElementById('stats-to-date');

        if (fromInput && !fromInput.value) {
            fromInput.value = fromDateISO;
        }
        if (toInput && !toInput.value) {
            toInput.value = today;
        }

        // Also set in modal
        const customStart = document.getElementById('custom-start-date');
        const customEnd = document.getElementById('custom-end-date');

        if (customStart && !customStart.value) {
            customStart.value = fromDateISO;
        }
        if (customEnd && !customEnd.value) {
            customEnd.value = today;
        }
    }

    // Close dropdowns on window resize
    window.addEventListener('resize', function () {
        $('.dropdown.open').removeClass('open');
    });
});