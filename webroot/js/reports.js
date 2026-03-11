// Global variables for Select2 instances
let userSelect2 = null;
let transactionTypeSelect2 = null;
let cashbookSelect2 = null;
let categorySelect2 = null;
let reportTypeSelect2 = null;

// Filter state object (exactly like transactions-ui.js)
window.reportFilterState = {
    duration: 'this_month',
    startDate: null,
    endDate: null
};

document.addEventListener('DOMContentLoaded', function () {

    /* ===========================
       INITIALIZE DATE PICKERS WITH FLATPICKR
    ============================ */
    function initializeDatePickers() {
        // For custom duration modal dates - calendar only, no manual typing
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

    function setDefaultCustomDates() {
        const today = new Date().toISOString().split('T')[0];
        const thirtyDaysAgo = new Date();
        thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
        const fromDateISO = thirtyDaysAgo.toISOString().split('T')[0];

        const customStart = document.getElementById('custom-start-date');
        const customEnd = document.getElementById('custom-end-date');

        if (customStart && !customStart.value) {
            customStart.value = fromDateISO;
        }
        if (customEnd && !customEnd.value) {
            customEnd.value = today;
        }
    }

    // Initialize date pickers
    initializeDatePickers();

    /* ===========================
       INITIALIZE SELECT2 FOR REPORTS
    ============================ */
    function initSelect2ForReports() {
        const select2Config = {
            width: '100%',
            allowClear: false
        };

        const select2NoSearchConfig = {
            width: '100%',
            allowClear: false,
            minimumResultsForSearch: -1
        };

        if ($('#user_id').length && !userSelect2) {
            userSelect2 = $('#user_id').select2({
                ...select2Config,
                placeholder: 'All Users'
            });
        }

        if ($('#transaction_type').length && !transactionTypeSelect2) {
            transactionTypeSelect2 = $('#transaction_type').select2({
                ...select2NoSearchConfig,
                placeholder: 'All Types'
            });
        }

        if ($('#cashbook_id').length && !cashbookSelect2) {
            const isDisabled = $('#cashbook_id').prop('disabled');
            cashbookSelect2 = $('#cashbook_id').select2({
                ...select2Config,
                placeholder: 'All Cashbooks',
                disabled: isDisabled
            });
        }

        if ($('#category_id').length && !categorySelect2) {
            const isDisabled = $('#category_id').prop('disabled');
            categorySelect2 = $('#category_id').select2({
                ...select2Config,
                placeholder: 'All Categories',
                disabled: isDisabled
            });
        }

        if ($('#report_type').length && !reportTypeSelect2) {
            reportTypeSelect2 = $('#report_type').select2({
                ...select2NoSearchConfig,
                placeholder: 'Select Report Type'
            });
        }
    }

    // Initialize Select2
    initSelect2ForReports();

    /* ===========================
       DURATION FILTER HANDLING (Exactly like transactions)
    ============================ */

    // Set default duration label
    document.getElementById('duration-filter-label').textContent = 'This Month';

    // Handle duration radio button changes
    document.querySelectorAll('input[name="duration"]').forEach(radio => {
        radio.addEventListener('change', function () {
            if (this.value !== 'custom') {
                window.reportFilterState.duration = this.value;
                window.reportFilterState.startDate = null;
                window.reportFilterState.endDate = null;

                // Update label
                let label = this.value.charAt(0).toUpperCase() + this.value.slice(1).replace('_', ' ');
                document.getElementById('duration-filter-label').textContent = label;
            }
        });
    });

    // Handle custom duration - open modal
    document.querySelector('input[name="duration"][value="custom"]')?.addEventListener('click', function () {
        // Ensure modal has default dates set
        setDefaultCustomDates();
        setTimeout(() => $('#customDurationModal').modal('show'), 100);
    });

    // Apply custom duration
    document.getElementById('apply-custom-duration')?.addEventListener('click', function () {
        const startDate = document.getElementById('custom-start-date').value;
        const endDate = document.getElementById('custom-end-date').value;

        if (!startDate && !endDate) {
            Notify.warning('Please select at least one date', 3000);
            return;
        }

        // Validate dates
        if (startDate && endDate && startDate > endDate) {
            Notify.warning('Start date cannot be after end date', 3000);
            return;
        }

        window.reportFilterState.duration = 'custom';
        window.reportFilterState.startDate = startDate;
        window.reportFilterState.endDate = endDate;

        // Update label
        if (startDate && endDate) {
            if (startDate === endDate) {
                document.getElementById('duration-filter-label').textContent = startDate;
            } else {
                document.getElementById('duration-filter-label').textContent = startDate + ' to ' + endDate;
            }
        } else if (startDate) {
            document.getElementById('duration-filter-label').textContent = 'From ' + startDate;
        } else if (endDate) {
            document.getElementById('duration-filter-label').textContent = 'Until ' + endDate;
        }

        $('#customDurationModal').modal('hide');
        $('#duration-filter-btn').parent().removeClass('open');
    });

    // Clear duration filter
    document.getElementById('clear-duration-filter')?.addEventListener('click', function () {
        document.querySelector('input[name="duration"][value="this_month"]').checked = true;
        window.reportFilterState.duration = 'this_month';
        window.reportFilterState.startDate = null;
        window.reportFilterState.endDate = null;
        document.getElementById('duration-filter-label').textContent = 'This Month';

        // Clear custom date fields
        document.getElementById('custom-start-date').value = getDefaultFromDate();
        document.getElementById('custom-end-date').value = new Date().toISOString().split('T')[0];

        $('#duration-filter-btn').parent().removeClass('open');
    });

    // Apply duration filter (just close dropdown)
    document.getElementById('apply-duration-filter')?.addEventListener('click', function () {
        $('#duration-filter-btn').parent().removeClass('open');
    });

    // When modal is hidden, check if custom is selected but no dates set
    $('#customDurationModal').on('hidden.bs.modal', function () {
        // If custom is selected but no dates were set, revert to this_month
        if (window.reportFilterState.duration === 'custom' &&
            !window.reportFilterState.startDate &&
            !window.reportFilterState.endDate) {
            document.querySelector('input[name="duration"][value="this_month"]').checked = true;
            window.reportFilterState.duration = 'this_month';
            document.getElementById('duration-filter-label').textContent = 'This Month';
        }
    });

    /* ===========================
       CASHBOOKS - FIXED VERSION WITH DYNAMIC URL
    ============================ */
    $(document).on('change', '#user_id', function () {
        const userId = $(this).val();

        const cashbookSelect = document.getElementById('cashbook_id');
        if (cashbookSelect) {
            cashbookSelect.innerHTML = '<option value="">All Cashbooks</option>';
        }

        if (cashbookSelect) {
            cashbookSelect.disabled = true;
        }

        if (cashbookSelect2) {
            cashbookSelect2.val('').trigger('change');
            cashbookSelect2.prop('disabled', true);
        }

        if (!userId) {
            return;
        }

        // Use dynamic URL from window object if available, otherwise fallback to hardcoded
        const cashbooksUrl = window.cashbooksUrl || '/admin/reports/get-cashbooks?user_id=' + userId;

        // Fetch cashbooks
        fetch(cashbooksUrl + '?user_id=' + userId)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.cashbooks && cashbookSelect) {
                    Object.keys(data.cashbooks).forEach(function (id) {
                        const option = document.createElement('option');
                        option.value = id;
                        option.textContent = data.cashbooks[id];
                        cashbookSelect.appendChild(option);
                    });

                    cashbookSelect.disabled = false;

                    if (cashbookSelect2) {
                        cashbookSelect2.select2('destroy');
                    }

                    setTimeout(() => {
                        cashbookSelect2 = $('#cashbook_id').select2({
                            width: '100%',
                            placeholder: 'All Cashbooks',
                            allowClear: false
                        });
                    }, 50);
                }
            })
            .catch(err => {
                console.error('Error fetching cashbooks:', err);
            });
    });

    /* ===========================
       CATEGORIES - FIXED VERSION WITH DYNAMIC URL
    ============================ */
    $(document).on('change', '#transaction_type', function () {
        const type = $(this).val();

        const categorySelect = document.getElementById('category_id');
        if (categorySelect) {
            categorySelect.innerHTML = '<option value="">All Categories</option>';
        }

        if (categorySelect) {
            categorySelect.disabled = true;
        }

        if (categorySelect2) {
            categorySelect2.val('').trigger('change');
            categorySelect2.prop('disabled', true);
        }

        if (!type) {
            return;
        }

        // Use dynamic URL from window object if available, otherwise fallback to hardcoded
        const categoriesUrl = window.categoriesUrl || '/admin/reports/get-categories?type=' + type;

        fetch(categoriesUrl + '?type=' + type)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.categories && categorySelect) {
                    Object.keys(data.categories).forEach(function (id) {
                        const option = document.createElement('option');
                        option.value = id;
                        option.textContent = data.categories[id];
                        categorySelect.appendChild(option);
                    });

                    categorySelect.disabled = false;

                    if (categorySelect2) {
                        categorySelect2.select2('destroy');
                    }

                    setTimeout(() => {
                        categorySelect2 = $('#category_id').select2({
                            width: '100%',
                            placeholder: 'All Categories',
                            allowClear: false
                        });
                    }, 50);
                }
            })
            .catch(err => {
                console.error('Error fetching categories:', err);
            });
    });

    /* ===========================
       PREVIEW VALIDATION
    ============================ */
    const previewBtn = document.getElementById('previewReportBtn');
    const previewSection = document.getElementById('reportPreviewSection');

    if (previewBtn && previewSection) {
        previewBtn.addEventListener('click', function () {
            previewSection.style.display = 'block';
            previewSection.scrollIntoView({ behavior: 'smooth' });
        });
    }

    /* ===========================
       AJAX PREVIEW - UPDATED FOR DURATION FILTER WITH DYNAMIC URL
    ============================ */
    $('#previewReportBtn').on('click', function (e) {
        e.preventDefault();

        // Get selected duration and dates
        const selectedDuration = document.querySelector('input[name="duration"]:checked')?.value || 'this_month';

        // Build params based on duration type
        let startDate = null;
        let endDate = null;

        if (selectedDuration === 'custom') {
            startDate = window.reportFilterState.startDate;
            endDate = window.reportFilterState.endDate;

            if (!startDate && !endDate) {
                alert('Please select custom dates first');
                return;
            }
        }

        const params = {
            duration: selectedDuration,
            start_date: startDate,
            end_date: endDate,
            user_id: userSelect2 ? userSelect2.val() : $('#user_id').val(),
            transaction_type: transactionTypeSelect2 ? transactionTypeSelect2.val() : $('#transaction_type').val(),
            report_type: reportTypeSelect2 ? reportTypeSelect2.val() : $('#report_type').val(),
            category_id: categorySelect2 ? categorySelect2.val() : $('#category_id').val(),
            cashbook_id: cashbookSelect2 ? cashbookSelect2.val() : $('#cashbook_id').val()
        };

        // Validate report type is selected
        if (!params.report_type) {
            alert('Please select a report type');
            return;
        }

        // Use dynamic URL from window object if available, otherwise fallback to hardcoded
        const previewUrl = window.previewReportUrl || '/admin/reports/preview';

        // Show loading state
        const btn = $(this);
        const originalText = btn.html();
        btn.html('<i class="icon-spinner2 spinner"></i> Loading...').prop('disabled', true);

        $.ajax({
            url: previewUrl,
            type: 'GET',
            data: params,
            dataType: 'json',
            success: function (response) {
                if (!response.success) {
                    alert(response.message);
                    return;
                }

                // SHOW PREVIEW SECTION
                $('#reportPreviewSection').show();

                // TOTALS
                $('#previewCashIn').text(response.totals.cash_in);
                $('#previewCashOut').text(response.totals.cash_out);
                $('#previewNetBalance').text(response.totals.net_balance);
                $('#previewTotalTransactions').text(response.totals.total_transactions);

                // TABLE HEADER
                let headHtml = '';
                let bodyHtml = '';

                if (response.data.length === 0) {
                    headHtml = '<th>No Data</th>';
                    bodyHtml = `
                        <tr>
                            <td colspan="6" class="text-center text-muted">
                                No data found for selected filters
                            </td>
                        </tr>
                    `;
                } else {
                    if (response.report_type === 'transaction') {
                        headHtml = `
                            <th>Date</th>
                            <th>User</th>
                            <th>Cashbook</th>
                            <th>Type</th>
                            <th>Category</th>
                            <th>Amount</th>
                        `;

                        response.data.forEach(function (row) {
                            bodyHtml += `
                                <tr>
                                    <td>${row.transaction_date}</td>
                                    <td>${row.cashbook && row.cashbook.user ? row.cashbook.user.name : '-'}</td>
                                    <td>${row.cashbook ? row.cashbook.name : '-'}</td>
                                    <td>${row.type}</td>
                                    <td>${row.category ? row.category.name : '-'}</td>
                                    <td>${row.amount}</td>
                                </tr>
                            `;
                        });

                    } else if (response.report_type === 'summary') {
                        headHtml = `
                            <th>Cash In</th>
                            <th>Cash Out</th>
                            <th>Net Balance</th>
                            <th>Total Transactions</th>
                        `;

                        response.data.forEach(function (row) {
                            bodyHtml += `
                                <tr>
                                    <td>${row.cash_in}</td>
                                    <td>${row.cash_out}</td>
                                    <td>${row.net_balance}</td>
                                    <td>${row.total_transactions}</td>
                                </tr>
                            `;
                        });

                    } else if (response.report_type === 'userwise') {
                        headHtml = `
                            <th>User</th>
                            <th>Cash In</th>
                            <th>Cash Out</th>
                            <th>Net Balance</th>
                            <th>Total Transactions</th>
                        `;

                        response.data.forEach(function (row) {
                            bodyHtml += `
                                <tr>
                                    <td>${row.user_id ? $('#user_id option[value="' + row.user_id + '"]').text() : 'N/A'}</td>
                                    <td>${row.cash_in}</td>
                                    <td>${row.cash_out}</td>
                                    <td>${row.net_balance}</td>
                                    <td>${row.total_transactions}</td>
                                </tr>
                            `;
                        });
                    }
                }

                $('#previewTableHead').html(headHtml);
                $('#previewTableBody').html(bodyHtml);
            },
            error: function (xhr, status, error) {
                console.error('Preview error:', error);
                alert('Error loading preview. Please try again.');
            },
            complete: function () {
                btn.html(originalText).prop('disabled', false);
            }
        });
    });

    /* ===========================
       EXPORT FUNCTIONS - UPDATED FOR DURATION FILTER WITH DYNAMIC URL
    ============================ */
    function getReportFilters() {
        const selectedDuration = document.querySelector('input[name="duration"]:checked')?.value || 'this_month';
        let startDate = null;
        let endDate = null;

        if (selectedDuration === 'custom') {
            startDate = window.reportFilterState.startDate;
            endDate = window.reportFilterState.endDate;
        }

        return {
            duration: selectedDuration,
            start_date: startDate,
            end_date: endDate,
            user_id: userSelect2 ? userSelect2.val() : $('#user_id').val(),
            transaction_type: transactionTypeSelect2 ? transactionTypeSelect2.val() : $('#transaction_type').val(),
            report_type: reportTypeSelect2 ? reportTypeSelect2.val() : $('#report_type').val(),
            category_id: categorySelect2 ? categorySelect2.val() : $('#category_id').val(),
            cashbook_id: cashbookSelect2 ? cashbookSelect2.val() : $('#cashbook_id').val()
        };
    }

    $('#exportCsvBtn').on('click', function () {
        const params = getReportFilters();

        // Validate report type is selected
        if (!params.report_type) {
            alert('Please select a report type first');
            return;
        }

        const queryString = $.param(params);

        // Use dynamic URL from window object if available, otherwise fallback to hardcoded
        const exportUrl = window.exportCsvUrl || '/admin/reports/export/csv';

        window.location.href = exportUrl + '?' + queryString;
    });
});