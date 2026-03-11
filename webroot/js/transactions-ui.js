document.addEventListener('DOMContentLoaded', function () {
    // Function to open any modal
    function openModal(modalId) {
        ModalManager.open(modalId);
    }

    // Add Cashbook from empty state button
    const addCashbookEmptyBtn = document.getElementById('add-cashbook-from-empty');
    if (addCashbookEmptyBtn) {
        addCashbookEmptyBtn.addEventListener('click', function (e) {
            e.preventDefault();
            document.getElementById('cashbookName').value = '';

            document.getElementById('cashbookNameError').style.display = 'none';
            document.getElementById('cashbookName').classList.remove('error');

            ModalManager.open('#addCashbookModal');
        });
    }

    // Bulk Entries (Import)
    const bulkBtn = document.getElementById('open-bulk-entries');
    if (bulkBtn) {
        bulkBtn.addEventListener('click', function (e) {
            e.preventDefault();
            const cashbookTitle = document.querySelector('.cashbook-main-title');
            const cashbookId = cashbookTitle?.dataset?.cashbookId;

            if (!cashbookId) {
                Notify.warning('No cashbook selected.');
                return;
            }

            const cashbookName = cashbookTitle ? cashbookTitle.textContent.trim() : 'Current Cashbook';
            const importCashbookInput = document.getElementById('importCashbookName');
            if (importCashbookInput) importCashbookInput.value = cashbookName;

            openModal('#importTransactionsModal');
        });
    }

    // Reports (Export)
    const reportsBtn = document.getElementById('open-reports');
    if (reportsBtn) {
        reportsBtn.addEventListener('click', function (e) {
            e.preventDefault();

            const cashbookTitle = document.querySelector('.cashbook-main-title');
            const cashbookId = cashbookTitle?.dataset?.cashbookId;

            if (!cashbookId) {
                Notify.warning('No cashbook selected.');
                return;
            }

            const exportCashbookInput = document.getElementById('exportCashbookName');
            if (exportCashbookInput) {
                exportCashbookInput.value = cashbookTitle ? cashbookTitle.textContent.trim() : 'Current Cashbook';
            }

            openModal('#exportTransactionsModal');
        });
    }

    // Add Cashbook
    const addCashbookBtn = document.getElementById('add-cashbook-action-new');
    if (addCashbookBtn) {
        addCashbookBtn.addEventListener('click', function (e) {
            e.preventDefault();
            document.getElementById('cashbookName').value = '';
            openModal('#addCashbookModal');
        });
    }

    // Edit Cashbook
    const editCashbookBtn = document.getElementById('edit-cashbook-action-new');
    if (editCashbookBtn) {
        editCashbookBtn.addEventListener('click', function (e) {
            e.preventDefault();
            const cashbookId = this.dataset.cashbookId;
            if (cashbookId && typeof window.loadCashbookDetails === 'function') {
                window.loadCashbookDetails(cashbookId);
            }
        });
    }

    // Delete Cashbook
    const deleteCashbookBtn = document.getElementById('delete-cashbook-action-new');
    if (deleteCashbookBtn) {
        deleteCashbookBtn.addEventListener('click', function (e) {
            e.preventDefault();
            const cashbookId = this.dataset.cashbookId;
            const cashbookName = document.querySelector('.cashbook-main-title')?.textContent || 'this cashbook';

            document.getElementById('deleteCashbookId').value = cashbookId;
            document.getElementById('deleteCashbookName').textContent = cashbookName;

            openModal('#deleteCashbookModal');
        });
    }
});

// ==================== MAIN APPLICATION CODE ====================
document.addEventListener('DOMContentLoaded', function () {

    // ==================== GLOBAL STATE ====================
    window.filterState = {
        duration: 'all',
        startDate: null,
        endDate: null,
        types: [],
        categories: [],
        search: '',
        page: 1,
        limit: 50,
        amountOperator: '',
        amountValue: '',
    };

    window.filterTimeouts = {
        search: null,
        general: null
    };

    window.isFirstLoad = true;

    // ==================== INITIALIZATION ====================
    function initializeFilters() {
        parseURLToFilterState();
        initializeEventListeners();

        const paginationContainer = document.getElementById('pagination-container');
        if (paginationContainer) {
            paginationContainer.style.display = 'none';
        }

        // Check if there's a cashbook before loading transactions
        const cashbookElement = document.querySelector('.cashbook-main-title');
        const cashbookId = cashbookElement?.dataset?.cashbookId;

        if (cashbookId) {
            setTimeout(() => {
                // Pass the page from filterState that was set by parseURLToFilterState
                window.loadTransactions(window.filterState.page);
            }, 100);
        } else {
            // No cashbook, show empty state
            handleEmptyState(0);
            window.isFirstLoad = false;
        }
    }

    // Initialize date pickers with Flatpickr
    function initializeDatePickers() {
        // For custom duration modal dates
        if (document.getElementById('custom-start-date')) {
            flatpickr('#custom-start-date', {
                dateFormat: 'Y-m-d',
                allowInput: false,  // Disable manual typing
                disableMobile: true,
                maxDate: 'today',
                position: 'auto'
            });
        }

        if (document.getElementById('custom-end-date')) {
            flatpickr('#custom-end-date', {
                dateFormat: 'Y-m-d',
                allowInput: false,  // Disable manual typing
                disableMobile: true,
                maxDate: 'today',
                position: 'auto'
            });
        }
    }

    // Function to set default dates in the custom modal
    function setDefaultModalDates() {
        const today = new Date().toISOString().split('T')[0];
        const thirtyDaysAgo = new Date();
        thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
        const fromDateISO = thirtyDaysAgo.toISOString().split('T')[0];

        const customStart = document.getElementById('custom-start-date');
        const customEnd = document.getElementById('custom-end-date');

        if (customStart && !customStart.value) {
            customStart.value = fromDateISO;
            // Update flatpickr if it exists
            if (customStart._flatpickr) {
                customStart._flatpickr.setDate(fromDateISO);
            }
        }
        if (customEnd && !customEnd.value) {
            customEnd.value = today;
            if (customEnd._flatpickr) {
                customEnd._flatpickr.setDate(today);
            }
        }
    }

    // ==================== AJAX TRANSACTION LOADING ====================
    window.loadTransactions = async function (page = 1) {
        window.filterState.page = page;

        // Check if there's a cashbook ID first
        const cashbookElement = document.querySelector('.cashbook-main-title');
        const cashbookId = cashbookElement?.dataset?.cashbookId;

        // If no cashbook selected, show empty state and don't make AJAX request
        if (!cashbookId) {
            hideLoadingState();
            updateTransactionsTable([]);
            updatePagination(null, 0);
            handleEmptyState(0);
            window.isFirstLoad = false;
            return;
        }

        showLoadingState();

        try {
            const params = buildFilterParams();
            // If buildFilterParams returns null, don't proceed
            if (!params) {
                hideLoadingState();
                handleEmptyState(0);
                window.isFirstLoad = false;
                return;
            }

            const response = await fetch(`${window.TRANSACTION_URLS.index}?${params.toString()}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) throw new Error('Network response was not ok');

            const data = await response.json();

            if (data.success) {
                updateTransactionsTable(data.transactions);
                updatePagination(data.pagination, data.transactions.length);

                updateSummaryCards(
                    data.totalCashIn,
                    data.totalCashOut,
                    data.netBalance,
                    data.pagination.totalRecords,
                    data.openingBalance || 0,
                    data.hasDateFilter || false
                );

                updateURLWithoutReload();
                handleEmptyState(data.transactions.length);
            } else {
                showErrorState(data.message || 'Error loading transactions');
            }

        } catch (error) {
            console.error('Error loading transactions:', error);
            showErrorState('Network error. Please try again.');
        } finally {
            hideLoadingState();
            window.isFirstLoad = false;
        }
    };

    // Build filter parameters for AJAX request
    function buildFilterParams() {
        const params = new URLSearchParams();

        const cashbookElement = document.querySelector('.cashbook-main-title');
        const cashbookId = cashbookElement?.dataset?.cashbookEncoded;
        // If no cashbook ID, don't proceed with the request
        if (!cashbookId) {
            return null;
        }

        params.set('cashbook_id', cashbookId);

        if (window.filterState.types?.length > 0) {
            window.filterState.types.forEach(type => params.append('type[]', type));
        }

        if (window.filterState.categories?.length > 0) {
            window.filterState.categories.forEach(cat => params.append('category[]', cat));
        }

        if (window.filterState.search) {
            params.set('search', window.filterState.search);
        }

        if (window.filterState.amountOperator && window.filterState.amountValue) {
            params.set('amount_operator', window.filterState.amountOperator);
            params.set('amount_value', window.filterState.amountValue);
        }

        // Duration parameters
        if (window.filterState.duration && window.filterState.duration !== 'all') {
            params.set('duration', window.filterState.duration);

            if (window.filterState.duration === 'custom') {
                if (window.filterState.startDate) {
                    params.set('start_date', window.filterState.startDate);
                }
                if (window.filterState.endDate) {
                    params.set('end_date', window.filterState.endDate);
                }
            }
        }

        params.set('page', window.filterState.page || 1);
        const limitSelect = document.getElementById('records-per-page');
        const limit = limitSelect ? limitSelect.value : '50';
        params.set('limit', limit);
        params.set('ajax', '1');

        return params;
    }

    // Update transactions table
    function updateTransactionsTable(transactions) {
        const tbody = document.querySelector('#transactions-table-new tbody');
        if (!tbody) return;

        if (!transactions?.length) {
            tbody.innerHTML = '';
            return;
        }

        let html = '';
        transactions.forEach(t => {
            const date = new Date(t.transaction_date);
            const formattedDate = date.toLocaleDateString('en-GB', {
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            });

            let formattedTime = '';
            if (t.transaction_time) {
                const timeStr = t.transaction_time.toString();
                if (timeStr.includes(':')) {
                    const [hours, minutes] = timeStr.split(':');
                    const hour = parseInt(hours);
                    const ampm = hour >= 12 ? 'PM' : 'AM';
                    const hour12 = hour % 12 || 12;
                    formattedTime = `${hour12}:${minutes.substring(0, 2)} ${ampm}`;
                }
            }

            // Helper function to capitalize first letter
            function capitalizeFirst(str) {
                if (!str) return str;
                return str.charAt(0).toUpperCase() + str.slice(1);
            }

            // Created By with ucfirst
            let createdByDisplay = '<span class="text-muted">System</span>';
            if (t.created_by?.username) {
                createdByDisplay = escapeHtml(capitalizeFirst(t.created_by.username));
            }

            // Modified By - Only show username if modified, otherwise "Not modified yet"
            let modifiedByDisplay = '<span class="text-muted">Not modified yet</span>';

            if (t.modified_by?.username) {
                modifiedByDisplay = escapeHtml(capitalizeFirst(t.modified_by.username));
            }

            html += `
        <tr data-id="${t.id}" 
            data-amount="${t.amount}" 
            data-remarks="${escapeHtml(t.remarks)}" 
            data-date="${t.transaction_date}" 
            data-time="${t.transaction_time || ''}"
            data-type="${t.type}" 
            data-category-id="${t.category_id || ''}">
            <td class="checkbox-column" style="width: 40px; text-align: center;">
                <input type="checkbox" class="styled transaction-checkbox row-checkbox" value="${t.id}">
            </td>
            <td data-label="Date & Time" class="datetime-cell">
                <div class="transaction-date">${formattedDate}</div>
                <div class="transaction-time">${formattedTime}</div>
            </td>
            <td data-label="Remark" class="remark-cell">${escapeHtml(t.remarks)}</td>
            <td data-label="Category">${escapeHtml(t.category?.name || '-')}</td>
            <td data-label="Amount" class="text-right amount-cell ${t.type}">
                ${formatNumber(t.amount)}
            </td>
            <td data-label="Balance" class="text-right balance-cell">
                ${formatNumber(t.balance)}
            </td>
            <td data-label="Created By">
                ${createdByDisplay}
            </td>
            <td data-label="Modified By">
                ${modifiedByDisplay}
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
        </tr>`;
        });

        tbody.innerHTML = html;

        initBulkDelete();
        resetBulkDeleteState();
    }

    // Update pagination dynamically
    function updatePagination(pagination, transactionCount) {
        let paginationWrapper = document.querySelector('.table-pagination-wrapper');
        const paginationContainer = document.getElementById('pagination-container');

        // Create wrapper if it doesn't exist
        if (!paginationWrapper) {
            paginationWrapper = document.createElement('div');
            paginationWrapper.className = 'table-pagination-wrapper mt-3 text-center';

            if (paginationContainer) {
                paginationContainer.appendChild(paginationWrapper);
                paginationContainer.style.display = 'block';
            } else {
                const tableContainer = document.querySelector('.transactions-table-container');
                if (tableContainer) {
                    tableContainer.insertAdjacentElement('afterend', paginationWrapper);
                }
            }
        }

        // transactionCount here is the number of records on current page, not total
        if (!pagination || pagination.totalPages <= 1) {
            paginationWrapper.style.display = 'none';
            if (paginationContainer) paginationContainer.style.display = 'none';
            return;
        }

        // We have multiple pages, show pagination
        paginationWrapper.style.display = 'block';
        if (paginationContainer) paginationContainer.style.display = 'block';

        let html = '<ul class="pagination justify-content-center">';

        // Previous button - only show if there are previous pages
        if (pagination.hasPrev) {
            html += `<li class="page-item"><a href="#" class="page-link pagination-link" data-page="${pagination.currentPage - 1}">←</a></li>`;
        }

        // Calculate which page numbers to show (max 5)
        const currentPage = pagination.currentPage;
        const totalPages = pagination.totalPages;
        const maxLinks = 5;

        // Calculate start and end pages
        let startPage = Math.max(1, currentPage - 2);
        let endPage = Math.min(totalPages, startPage + maxLinks - 1);

        // Adjust if we're near the end
        if (endPage - startPage + 1 < maxLinks) {
            startPage = Math.max(1, endPage - maxLinks + 1);
        }

        // Ensure startPage is at least 1
        startPage = Math.max(1, startPage);

        // Page numbers (limited to maxLinks)
        for (let i = startPage; i <= endPage; i++) {
            if (i === currentPage) {
                html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
            } else {
                html += `<li class="page-item"><a href="#" class="page-link pagination-link" data-page="${i}">${i}</a></li>`;
            }
        }

        // Next button - only show if there are more pages
        if (pagination.hasNext) {
            html += `<li class="page-item"><a href="#" class="page-link pagination-link" data-page="${pagination.currentPage + 1}">→</a></li>`;
        }

        html += '</ul>';

        paginationWrapper.innerHTML = html;

        // Re-attach event listeners
        document.querySelectorAll('.pagination-link').forEach(link => {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                const page = parseInt(this.dataset.page);
                window.loadTransactions(page);
            });
        });
    }

    // Update summary cards
    function updateSummaryCards(cashIn, cashOut, netBalance, transactionCount, openingBalance = 0, hasDateFilter = false) {
        const cashInEl = document.getElementById('summary-cashin-amount');
        const cashOutEl = document.getElementById('summary-cashout-amount');
        const netBalanceEl = document.getElementById('summary-net-balance');
        const openingBalanceEl = document.getElementById('summary-opening-balance');
        const openingBalanceCard = document.getElementById('summary-opening-balance-card');
        const summaryCardsRow = document.querySelector('.summary-cards-row');

        // Update the values
        if (cashInEl) cashInEl.textContent = formatNumber(cashIn || 0);
        if (cashOutEl) cashOutEl.textContent = formatNumber(cashOut || 0);
        if (netBalanceEl) netBalanceEl.textContent = formatNumber(netBalance || 0);
        if (openingBalanceEl) openingBalanceEl.textContent = formatNumber(openingBalance || 0);

        // Handle Opening Balance card visibility and layout
        if (hasDateFilter) {
            if (openingBalanceCard) openingBalanceCard.style.display = 'flex';

            if (summaryCardsRow) {
                summaryCardsRow.classList.remove('three-cards');
                summaryCardsRow.classList.add('four-cards');
            }
        } else {
            if (openingBalanceCard) openingBalanceCard.style.display = 'none';

            if (summaryCardsRow) {
                summaryCardsRow.classList.remove('four-cards');
                summaryCardsRow.classList.add('three-cards');
            }
        }
    }

    // Update URL without reloading
    function updateURLWithoutReload() {
        const params = buildFilterParams();
        const newUrl = window.location.pathname + '?' + params.toString();
        window.history.pushState({ filterState: window.filterState }, '', newUrl);
    }

    // ==================== FILTER EVENT LISTENERS ====================
    function initializeEventListeners() {
        // Type checkboxes
        document.querySelectorAll('.type-checkbox').forEach(cb => {
            cb.addEventListener('change', function () {
                updateTypeFilter();
                debounceFilter(300);
            });
        });

        // Category checkboxes
        document.querySelectorAll('.category-checkbox').forEach(cb => {
            cb.addEventListener('change', function () {
                updateCategoryFilter();
                debounceFilter(300);
            });
        });

        // Amount filter - operator change
        const amountOperator = document.getElementById('amount-operator');
        if (amountOperator) {
            amountOperator.addEventListener('change', function () {
                window.filterState.amountOperator = this.value;
                debounceFilter(300);
            });
        }

        // Amount filter - value input with debounce
        const amountValue = document.getElementById('amount-value');
        if (amountValue) {
            amountValue.addEventListener('input', function () {
                window.filterState.amountValue = this.value;
                debounceFilter(500);
            });
        }

        // Search input
        const searchInput = document.getElementById('global-search');
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                window.filterState.search = this.value.trim();
                const clearBtn = document.getElementById('clear-search');
                if (clearBtn) {
                    clearBtn.style.display = this.value.length > 0 ? 'block' : 'none';
                }
                debounceSearch(500);
            });
        }

        // Records per page change
        const recordsPerPage = document.getElementById('records-per-page');
        if (recordsPerPage) {
            recordsPerPage.addEventListener('change', function () {
                window.filterState.limit = this.value;
                window.filterState.page = 1;
                window.loadTransactions(1);
            });
        }

        // Clear search
        const clearSearchBtn = document.getElementById('clear-search');
        if (clearSearchBtn) {
            clearSearchBtn.addEventListener('click', function () {
                const searchInput = document.getElementById('global-search');
                if (searchInput) {
                    searchInput.value = '';
                    this.style.display = 'none';
                    window.filterState.search = '';
                    debounceFilter(300);
                }
            });
        }

        // Duration radio buttons
        document.querySelectorAll('input[name="duration"]').forEach(radio => {
            radio.addEventListener('change', function () {
                if (this.value !== 'custom') {
                    window.filterState.duration = this.value;
                    window.filterState.startDate = null;
                    window.filterState.endDate = null;

                    // Update label
                    const durationLabel = document.getElementById('duration-filter-label');
                    if (durationLabel) {
                        let label = this.value.charAt(0).toUpperCase() +
                            this.value.slice(1).replace('_', ' ');
                        durationLabel.textContent = label;
                    }

                    // Load transactions
                    window.loadTransactions();
                }
            });
        });

        // Custom duration radio click
        document.querySelector('input[name="duration"][value="custom"]')?.addEventListener('click', function () {
            // Initialize date pickers if not already initialized
            initializeDatePickers();

            // Set default dates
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
                Notify.warning('Please select at least one date');
                return;
            }

            // Update filter state
            window.filterState.duration = 'custom';
            window.filterState.startDate = startDate || null;
            window.filterState.endDate = endDate || null;

            // Update label
            const durationLabel = document.getElementById('duration-filter-label');
            if (durationLabel) {
                if (startDate && endDate) {
                    durationLabel.textContent = startDate + ' to ' + endDate;
                } else if (startDate) {
                    durationLabel.textContent = startDate;
                } else if (endDate) {
                    durationLabel.textContent = endDate;
                }
            }

            // Load transactions with the custom date filter
            window.loadTransactions();

            // Close modals and dropdowns
            $('#customDurationModal').modal('hide');
            const dropdown = document.getElementById('duration-filter-btn')?.parentElement;
            if (dropdown) {
                dropdown.classList.remove('open');
            }
        });

        // Clear duration filter
        document.getElementById('clear-duration-filter')?.addEventListener('click', function () {
            const allRadio = document.querySelector('input[name="duration"][value="all"]');
            if (allRadio) {
                allRadio.checked = true;
            }

            // Reset filter state
            window.filterState.duration = 'all';
            window.filterState.startDate = null;
            window.filterState.endDate = null;

            // Update label
            const durationLabel = document.getElementById('duration-filter-label');
            if (durationLabel) {
                durationLabel.textContent = 'Duration';
            }

            // Load transactions
            window.loadTransactions();

            // Close dropdown
            const dropdown = document.getElementById('duration-filter-btn')?.parentElement;
            if (dropdown) {
                dropdown.classList.remove('open');
            }
        });

        document.getElementById('clear-type-filter')?.addEventListener('click', function () {
            document.querySelectorAll('.type-checkbox:checked').forEach(cb => cb.checked = false);
            updateTypeFilter();
            window.loadTransactions();
            $('#type-filter-btn').parent().removeClass('open');
        });

        document.getElementById('clear-category-filter')?.addEventListener('click', function () {
            document.querySelectorAll('.category-checkbox:checked').forEach(cb => cb.checked = false);
            updateCategoryFilter();
            window.loadTransactions();
            $('#category-filter-btn').parent().removeClass('open');
        });

        // Category search
        document.getElementById('category-search')?.addEventListener('keyup', function () {
            const searchTerm = this.value.toLowerCase();
            document.querySelectorAll('.category-option').forEach(option => {
                const categoryName = option.dataset.categoryName || '';
                option.style.display = categoryName.toLowerCase().includes(searchTerm) ? 'block' : 'none';
            });
        });

        // Handle browser back/forward
        window.addEventListener('popstate', function (event) {
            if (event.state?.filterState) {
                window.filterState = event.state.filterState;
                updateUIFromFilterState();
                window.loadTransactions();
            } else {
                parseURLToFilterState();
                window.loadTransactions();
            }
        });

        // Done buttons - just close dropdowns
        document.getElementById('apply-type-filter')?.addEventListener('click', () => $('#type-filter-btn').parent().removeClass('open'));
        document.getElementById('apply-category-filter')?.addEventListener('click', () => $('#category-filter-btn').parent().removeClass('open'));
        document.getElementById('apply-duration-filter')?.addEventListener('click', () => $('#duration-filter-btn').parent().removeClass('open'));
    }

    // ==================== FILTER UPDATE FUNCTIONS ====================
    function updateTypeFilter() {
        const selected = Array.from(document.querySelectorAll('.type-checkbox:checked')).map(cb => cb.value);
        window.filterState.types = selected;

        let label = 'Type';
        if (selected.length === 1) {
            label = selected[0] === 'cashin' ? 'Cash In' : 'Cash Out';
        } else if (selected.length === 2) {
            label = 'All Types';
        }
        const typeLabel = document.getElementById('type-filter-label');
        if (typeLabel) typeLabel.textContent = label;
    }

    function updateCategoryFilter() {
        const selected = Array.from(document.querySelectorAll('.category-checkbox:checked'));
        window.filterState.categories = selected.map(cb => cb.value);

        const selectedNames = selected.map(cb => cb.dataset.categoryName);
        let label = 'Category';

        if (selectedNames.length === 1) {
            label = selectedNames[0];
        } else if (selectedNames.length > 1) {
            label = selectedNames.length + ' categories';
        }
        const categoryLabel = document.getElementById('category-filter-label');
        if (categoryLabel) categoryLabel.textContent = label;
    }

    // ==================== DEBOUNCE FUNCTIONS ====================
    function debounceSearch(delay) {
        clearTimeout(window.filterTimeouts.search);
        window.filterTimeouts.search = setTimeout(() => window.loadTransactions(), delay);
    }

    function debounceFilter(delay) {
        clearTimeout(window.filterTimeouts.general);
        window.filterTimeouts.general = setTimeout(() => window.loadTransactions(), delay);
    }

    // ==================== UI STATE FUNCTIONS ====================
    function showLoadingState() {
        const tbody = document.querySelector('#transactions-table-new tbody');
        if (tbody && !tbody.querySelector('.spinner')) {
            tbody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center">
                    <i class="icon-spinner2 spinner" style="font-size: 24px;"></i>
                    <p>Loading transactions...</p>
                </td>
            </tr>`;
        }
    }

    function hideLoadingState() { }

    function showErrorState(message) {
        const tbody = document.querySelector('#transactions-table-new tbody');
        if (tbody) {
            tbody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center text-danger">
                    <i class="icon-warning" style="font-size: 24px;"></i>
                    <p>${escapeHtml(message)}</p>
                </td>
            </tr>`;
        }
    }

    function handleEmptyState(transactionCount) {
        const tableContainer = document.querySelector('.transactions-table-container');
        const emptyState = document.querySelector('.empty-state');
        const paginationWrapper = document.querySelector('.table-pagination-wrapper');
        const paginationContainer = document.getElementById('pagination-container');
        const emptyStateBtn = document.getElementById('add-cashbook-from-empty');

        if (transactionCount === 0) {
            if (tableContainer) tableContainer.style.display = 'none';
            if (paginationWrapper) paginationWrapper.style.display = 'none';
            if (paginationContainer) paginationContainer.style.display = 'none';

            if (emptyState) {
                emptyState.style.display = 'block';
                const emptyMessage = emptyState.querySelector('.empty-message');
                if (emptyMessage) {
                    // Check if there's no cashbook at all
                    const hasCashbooks = window.hasCashbooks === true;

                    if (!hasCashbooks) {
                        emptyMessage.textContent = 'You don\'t have any cashbooks yet. Get started by creating your first cashbook.';
                        // Show the button
                        if (emptyStateBtn) emptyStateBtn.style.display = 'inline-block';
                    } else if (hasActiveFilters()) {
                        emptyMessage.textContent = 'No transactions match your current filters. Try adjusting your filters.';
                        if (emptyStateBtn) emptyStateBtn.style.display = 'none';
                    } else {
                        emptyMessage.textContent = 'This cashbook is empty. Add your first transaction using the buttons above.';
                        if (emptyStateBtn) emptyStateBtn.style.display = 'none';
                    }
                }
            }
        } else {
            if (tableContainer) tableContainer.style.display = 'block';
            if (emptyState) emptyState.style.display = 'none';
        }
    }

    function hasActiveFilters() {
        return window.filterState.types.length > 0 ||
            window.filterState.categories.length > 0 ||
            window.filterState.search !== '' ||
            (window.filterState.duration !== 'all' && window.filterState.duration !== 'today');
    }

    // ==================== HELPER FUNCTIONS ====================
    function formatNumber(num) {
        let value = Math.round(parseFloat(num || 0));

        return value.toLocaleString('en-IN');
    }

    function escapeHtml(unsafe) {
        if (!unsafe) return '';
        return unsafe
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Parse URL parameters into filterState
    function parseURLToFilterState() {
        const params = new URLSearchParams(window.location.search);

        window.filterState.types = params.getAll('type[]');
        window.filterState.categories = params.getAll('category[]');
        window.filterState.search = params.get('search') || '';
        window.filterState.duration = params.get('duration') || 'all';
        window.filterState.startDate = params.get('start_date') || null;
        window.filterState.endDate = params.get('end_date') || null;
        window.filterState.page = parseInt(params.get('page') || '1');
        window.filterState.limit = parseInt(params.get('limit') || '50');
        window.filterState.amountOperator = params.get('amount_operator') || '';
        window.filterState.amountValue = params.get('amount_value') || '';

        updateUIFromFilterState();
    }

    // Update UI to match filterState
    function updateUIFromFilterState() {
        document.querySelectorAll('.type-checkbox').forEach(cb => {
            cb.checked = window.filterState.types.includes(cb.value);
        });
        updateTypeFilter();

        document.querySelectorAll('.category-checkbox').forEach(cb => {
            cb.checked = window.filterState.categories.includes(cb.value);
        });
        updateCategoryFilter();

        const searchInput = document.getElementById('global-search');
        if (searchInput) {
            searchInput.value = window.filterState.search || '';
            const clearBtn = document.getElementById('clear-search');
            if (clearBtn) {
                clearBtn.style.display = window.filterState.search ? 'block' : 'none';
            }
        }

        const amountOperator = document.getElementById('amount-operator');
        const amountValue = document.getElementById('amount-value');

        if (amountOperator) {
            amountOperator.value = window.filterState.amountOperator || '';
        }

        if (amountValue) {
            amountValue.value = window.filterState.amountValue || '';
        }

        // Update duration
        if (window.filterState.duration) {
            // First, uncheck all radio buttons
            document.querySelectorAll('input[name="duration"]').forEach(radio => {
                if (radio) radio.checked = false;
            });

            // Then check the correct one if it exists
            const durationRadio = document.querySelector(`input[name="duration"][value="${window.filterState.duration}"]`);
            if (durationRadio) {
                durationRadio.checked = true;
            }

            // Update the label
            let label = 'Duration';
            const durationFilterLabel = document.getElementById('duration-filter-label');

            if (durationFilterLabel) {
                if (window.filterState.duration === 'custom' && window.filterState.startDate) {
                    if (window.filterState.startDate === window.filterState.endDate) {
                        label = window.filterState.startDate;
                    } else if (window.filterState.startDate && window.filterState.endDate) {
                        label = window.filterState.startDate + ' to ' + window.filterState.endDate;
                    } else if (window.filterState.startDate) {
                        label = 'From ' + window.filterState.startDate;
                    } else if (window.filterState.endDate) {
                        label = 'Until ' + window.filterState.endDate;
                    }
                } else if (window.filterState.duration && window.filterState.duration !== 'all') {
                    label = window.filterState.duration.charAt(0).toUpperCase() +
                        window.filterState.duration.slice(1).replace('_', ' ');
                }
                durationFilterLabel.textContent = label;
            }
        }
    }

    // ==================== MODAL FUNCTIONS ====================
    window.showNegativeBalanceConfirm = function (callback) {
        const modalEl = $('#negativeBalanceModal');
        if (!modalEl?.length) {
            console.error('Negative balance modal not found');
            callback?.();
            return;
        }

        $('#negativeCancelBtn').off('click').on('click', () => modalEl.modal('hide'));
        $('#negativeContinueBtn').off('click').on('click', () => {
            modalEl.modal('hide');
            callback?.();
        });

        modalEl.modal('show');
    };

    // Make external functions globally available
    if (typeof clearValidation === 'function' && !window.clearValidation) {
        window.clearValidation = clearValidation;
    }

    if (typeof filterCategoriesByType === 'function' && !window.filterCategoriesByType) {
        window.filterCategoriesByType = filterCategoriesByType;
    }

    // ==================== INITIALIZE ====================
    initializeFilters();

    // ============================================
    // BULK DELETE FUNCTIONALITY
    // ============================================

    // Bulk delete state
    let bulkDeleteState = {
        selectedIds: new Set(),
        isProcessing: false
    };

    // Initialize bulk delete functionality
    function initBulkDelete() {
        const selectAllCheckbox = document.getElementById('select-all-checkbox');
        const bulkDeleteBtn = document.getElementById('bulk-delete-btn');
        const datetimeHeaderText = document.getElementById('datetime-header-text');
        const table = document.getElementById('transactions-table-new');

        if (!selectAllCheckbox || !bulkDeleteBtn || !table) return;

        // Remove any existing event listeners to avoid duplicates
        selectAllCheckbox.removeEventListener('change', handleSelectAll);
        bulkDeleteBtn.removeEventListener('click', handleBulkDeleteClick);
        table.removeEventListener('change', handleCheckboxChange);

        // Add fresh event listeners
        selectAllCheckbox.addEventListener('change', handleSelectAll);
        bulkDeleteBtn.addEventListener('click', handleBulkDeleteClick);

        // Use event delegation for row checkboxes
        table.addEventListener('change', handleCheckboxChange);

        // Reset UI
        updateBulkDeleteUI();
    }

    // Separate handler for checkbox changes (event delegation)
    function handleCheckboxChange(e) {
        if (e.target.classList.contains('row-checkbox')) {
            const checkbox = e.target;
            const selectAllCheckbox = document.getElementById('select-all-checkbox');

            if (checkbox.checked) {
                bulkDeleteState.selectedIds.add(checkbox.value);
            } else {
                bulkDeleteState.selectedIds.delete(checkbox.value);
                // Uncheck select all if any checkbox is unchecked
                if (selectAllCheckbox && selectAllCheckbox.checked) {
                    selectAllCheckbox.checked = false;
                }
            }
            updateBulkDeleteUI();
        }
    }

    // Separate handler for select all
    function handleSelectAll(e) {
        const isChecked = e.target.checked;
        const rowCheckboxes = document.querySelectorAll('.row-checkbox');

        rowCheckboxes.forEach(cb => {
            cb.checked = isChecked;
            if (isChecked) {
                bulkDeleteState.selectedIds.add(cb.value);
            } else {
                bulkDeleteState.selectedIds.delete(cb.value);
            }
        });
        updateBulkDeleteUI();
    }

    // Separate handler for bulk delete button
    function handleBulkDeleteClick(e) {
        e.preventDefault();
        if (bulkDeleteState.selectedIds.size === 0 || bulkDeleteState.isProcessing) return;
        confirmBulkDelete();
    }

    // Update UI based on selection state
    function updateBulkDeleteUI() {
        const selectAllCheckbox = document.getElementById('select-all-checkbox');
        const rowCheckboxes = document.querySelectorAll('.row-checkbox');
        const bulkDeleteBtn = document.getElementById('bulk-delete-btn');
        const datetimeHeaderText = document.getElementById('datetime-header-text');

        if (!bulkDeleteBtn || !datetimeHeaderText) return;

        const selectedCount = bulkDeleteState.selectedIds.size;

        // Update header checkbox state
        if (selectAllCheckbox) {
            if (selectedCount === rowCheckboxes.length && rowCheckboxes.length > 0) {
                selectAllCheckbox.checked = true;
                selectAllCheckbox.indeterminate = false;
            } else if (selectedCount === 0) {
                selectAllCheckbox.checked = false;
                selectAllCheckbox.indeterminate = false;
            } else {
                selectAllCheckbox.indeterminate = true;
            }
        }

        // Toggle between Date/Time text and Delete button
        if (selectedCount > 0) {
            datetimeHeaderText.style.display = 'none';
            bulkDeleteBtn.style.display = 'inline-block';
            bulkDeleteBtn.innerHTML = `<i class="icon-trash"></i> Delete (${selectedCount})`;
        } else {
            datetimeHeaderText.style.display = 'inline';
            bulkDeleteBtn.style.display = 'none';
        }

        // Optional: Highlight selected rows
        document.querySelectorAll('tr[data-id]').forEach(row => {
            const rowId = row.dataset.id;
            if (bulkDeleteState.selectedIds.has(rowId)) {
                row.classList.add('selected');
            } else {
                row.classList.remove('selected');
            }
        });
    }

    // Confirm and execute bulk delete - FIXED: Using confirm() instead of Notify.confirm
    function confirmBulkDelete() {
        const selectedCount = bulkDeleteState.selectedIds.size;

        if (confirm(`Are you sure you want to delete ${selectedCount} transaction(s)?`)) {
            executeBulkDelete();
        }
    }

    // Execute bulk delete AJAX request
    async function executeBulkDelete() {
        const cashbookElement = document.querySelector('.cashbook-main-title');
        const cashbookId = cashbookElement?.dataset?.cashbookId;

        if (!cashbookId) {
            Notify.error('No cashbook selected');
            return;
        }

        const transactionIds = Array.from(bulkDeleteState.selectedIds);

        bulkDeleteState.isProcessing = true;

        // Show loading state
        const bulkDeleteBtn = document.getElementById('bulk-delete-btn');
        const originalBtnText = bulkDeleteBtn.innerHTML;
        bulkDeleteBtn.innerHTML = '<i class="icon-spinner2 spinner"></i> Deleting...';
        bulkDeleteBtn.disabled = true;

        try {
            const response = await fetch(window.TRANSACTION_URLS.bulkDelete, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': window.CSRF_TOKEN
                },
                body: JSON.stringify({
                    transaction_ids: transactionIds,
                    cashbook_id: cashbookId
                })
            });

            const result = await response.json();

            if (result.success) {
                // Use Notify.success like single delete
                Notify.success(result.message || `Successfully deleted ${result.deleted_count || transactionIds.length} transaction(s)`);

                // Clear selections
                bulkDeleteState.selectedIds.clear();

                // Reload transactions
                if (typeof window.loadTransactions === 'function') {
                    setTimeout(() => {
                        window.loadTransactions(window.filterState?.page || 1);
                    }, 500);
                } else {
                    setTimeout(() => window.location.reload(), 1000);
                }
            } else {
                // Use Notify.error like single delete
                Notify.error(result.message || 'Bulk delete failed');
                bulkDeleteState.isProcessing = false;
                bulkDeleteBtn.innerHTML = originalBtnText;
                bulkDeleteBtn.disabled = false;
                updateBulkDeleteUI();
            }
        } catch (error) {
            console.error('Bulk delete error:', error);
            Notify.error('Network error during bulk delete');
            bulkDeleteState.isProcessing = false;
            bulkDeleteBtn.innerHTML = originalBtnText;
            bulkDeleteBtn.disabled = false;
            updateBulkDeleteUI();
        }
    }

    // Reset bulk delete state when table is updated
    function resetBulkDeleteState() {
        bulkDeleteState.selectedIds.clear();
        bulkDeleteState.isProcessing = false;

        const selectAllCheckbox = document.getElementById('select-all-checkbox');
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = false;
            selectAllCheckbox.indeterminate = false;
        }

        updateBulkDeleteUI();
    }

    // Extend loadTransactions to reset bulk delete state
    const originalLoadTransactions = window.loadTransactions;
    window.loadTransactions = function (page = 1) {
        resetBulkDeleteState();
        if (originalLoadTransactions) {
            return originalLoadTransactions(page);
        }
    };

    // Initialize bulk delete
    initBulkDelete();
});