let editTransactionId = null;
let select2Instance = null;

document.addEventListener('DOMContentLoaded', function () {
    // ================= ELEMENTS =================
    const openCashInNew = document.getElementById('open-cashin-new');
    const openCashOutNew = document.getElementById('open-cashout-new');
    const saveBtn = document.getElementById('saveTransaction');
    const amountInput = document.getElementById('transactionAmount');
    const remarksInput = document.getElementById('transactionRemarks');
    const datetimeInput = document.getElementById('transactionDateTime');
    const typeSwitch = document.getElementById('transactionTypeSwitch');
    const openImport = document.getElementById('open-import');
    const openImportMobile = document.getElementById('open-import-mobile');
    const requiredFields = document.querySelectorAll('.required-field');


    // Import Modal Elements
    const importModal = $('#importTransactionsModal');
    const importCashbookInput = document.getElementById('importCashbookName');
    const importFileInput = document.getElementById('importFile');

    // Export Modal Elements
    const openExport = document.getElementById('open-export');
    const openExportMobile = document.getElementById('open-export-mobile');
    const exportModal = $('#exportTransactionsModal');
    const exportCashbookInput = document.getElementById('exportCashbookName');
    const confirmExportBtn = document.getElementById('confirmExport');

    // Preview Modal Elements
    const importPreviewModal = $('#importPreviewModal');
    const confirmPreviewImportBtn = document.getElementById('confirmPreviewImport');
    const importPreviewSummary = document.getElementById('importPreviewSummary');
    const importPreviewTable = document.getElementById('importPreviewTable');

    // ================= AMOUNT INPUT MASKING =================
    function setupAmountMask() {
        const amountInput = document.getElementById('transactionAmount');
        if (!amountInput) return;

        // Remove any existing event listeners to avoid duplicates
        amountInput.removeEventListener('input', handleAmountInput);
        amountInput.removeEventListener('keydown', handleAmountKeyDown);
        amountInput.removeEventListener('blur', handleAmountBlur);

        // Add fresh event listeners
        amountInput.addEventListener('input', handleAmountInput);
        amountInput.addEventListener('keydown', handleAmountKeyDown);
        amountInput.addEventListener('blur', handleAmountBlur);
    }

    function handleAmountInput(e) {
        let value = e.target.value;

        // Remove any non-digit characters (only allow numbers)
        value = value.replace(/[^\d]/g, '');

        // Remove leading zeros (but keep single zero if that's all)
        if (value.length > 1) {
            value = value.replace(/^0+/, '');
        }

        // Ensure it's a positive integer
        if (value === '' || parseInt(value) < 0) {
            value = '';
        }

        e.target.value = value;
    }

    function handleAmountKeyDown(e) {
        // Prevent negative sign input
        if (e.key === '-' || e.key === 'e' || e.key === 'E' || e.key === '.') {
            e.preventDefault();
        }

        // Prevent entering multiple zeros at start
        if (e.target.value === '0' && e.key === '0') {
            e.preventDefault();
        }
    }

    function handleAmountBlur(e) {
        let value = e.target.value;

        // If empty or invalid, set to empty string
        if (!value || parseInt(value) <= 0) {
            e.target.value = '';
            return;
        }

        // Remove any leading zeros
        value = parseInt(value).toString();
        e.target.value = value;
    }

    // Add this at the top of transactions.js
    function encodeCashbookId(id) {
        if (!id) return null;
        return btoa(id + '|' + Math.floor(Date.now() / 1000))
            .replace(/\+/g, '-')
            .replace(/\//g, '_')
            .replace(/=+$/, '');
    }

    // Initialize amount mask
    setupAmountMask();
    window.originalCategories = [];
    $('#transactionCategory option').each(function () {
        window.originalCategories.push({
            element: this,
            value: $(this).val(),
            text: $(this).text(),
            type: $(this).data('type')
        });
    });

    // ================= SELECT2 INITIALIZATION =================
    function initSelect2() {
        if ($('#transactionCategory').length && !select2Instance) {
            select2Instance = $('#transactionCategory').select2({
                dropdownParent: $('#transactionModal'),
                width: '100%',
                placeholder: 'Select Category',
                allowClear: false,
                dropdownAutoWidth: true,
                dropdownCssClass: 'select2-dropdown-modal',
                containerCssClass: 'select2-container-modal'
            });
        }
    }

    function filterCategoriesByType(type) {
        if (select2Instance) {
            select2Instance.select2('destroy');
            select2Instance = null;
        }

        const $select = $('#transactionCategory');
        $select.empty();

        $select.append('<option value="">Select Category</option>');

        window.originalCategories.forEach(category => {
            if (category.type === type) {
                $select.append(category.element.cloneNode(true));
            }
        });

        initSelect2();

        $select.val('').trigger('change');
    }

    initSelect2();

    // ================= TRANSACTION MODAL =================
    function openTransactionModal(type, isEdit = false) {
        typeSwitch.checked = (type === 'cashout');

        document.getElementById('modalTitle').innerText =
            isEdit ? 'Edit Transaction' : 'Add Transaction';

        clearValidation();

        filterCategoriesByType(type);

        // Open the modal FIRST
        ModalManager.open('#transactionModal');

        // THEN initialize flatpickr after modal is fully open
        setTimeout(function () {
            const datetimeInput = document.getElementById('transactionDateTime');
            if (datetimeInput) {
                // Safely remove any existing flatpickr instance
                try {
                    if (datetimeInput._flatpickr) {
                        datetimeInput._flatpickr.destroy();
                    }
                } catch (e) {
                    console.log('No existing flatpickr to destroy');
                }

                // Clear any inline styles/events that might be causing conflicts
                datetimeInput.removeAttribute('style');
                datetimeInput.removeAttribute('readonly');

                // For new transactions, set to current date and time
                let defaultDate = null;
                if (!isEdit) {
                    const now = new Date();
                    const year = now.getFullYear();
                    const month = String(now.getMonth() + 1).padStart(2, '0');
                    const day = String(now.getDate()).padStart(2, '0');
                    const hours = String(now.getHours()).padStart(2, '0');
                    const minutes = String(now.getMinutes()).padStart(2, '0');
                    defaultDate = `${year}-${month}-${day} ${hours}:${minutes}`;
                    datetimeInput.value = defaultDate;
                }

                try {
                    flatpickr(datetimeInput, {
                        enableTime: true,
                        dateFormat: 'Y-m-d H:i',
                        time_24hr: true,
                        defaultDate: defaultDate,
                        maxDate: new Date(),
                        disableMobile: true,
                        static: true,
                        onOpen: function () {
                            return false;
                        }
                    });
                } catch (e) {
                    console.error('Flatpickr initialization error:', e);
                }
            }
        }, 300); // Wait for modal to be fully visible

        if (select2Instance) {
            $('.select2-container').removeClass('error-border');
        }
    }

    // Attach click handlers for Cash In button
    if (openCashInNew) {
        openCashInNew.addEventListener('click', (e) => {
            e.preventDefault();
            openTransactionModal('cashin');
        });
    }

    // Attach click handlers for Cash Out button
    if (openCashOutNew) {
        openCashOutNew.addEventListener('click', (e) => {
            e.preventDefault();
            openTransactionModal('cashout');
        });
    }

    if (openExport) {
        openExport.addEventListener('click', (e) => {
            e.preventDefault();
            const cashbookId = document.querySelector('.cashbook-name')?.dataset?.cashbookId ||
                new URLSearchParams(window.location.search).get('cashbook_id');
            if (cashbookId) {
                const cashbookName = document.querySelector('.cashbook-name')?.textContent || 'Current Cashbook';
                if (exportCashbookInput) exportCashbookInput.value = cashbookName;
                ModalManager.open('#exportTransactionsModal');
            }
        });
    }

    if (openExportMobile) {
        openExportMobile.addEventListener('click', (e) => {
            e.preventDefault();
            if (openExport) openExport.click();
        });
    }

    if (typeSwitch) {
        typeSwitch.addEventListener('change', () => {
            const type = typeSwitch.checked ? 'cashout' : 'cashin';
            filterCategoriesByType(type);
        });
    }

    // ================= IMPORT FLOW FUNCTIONS =================
    window.openImportModal = function () {
        const cashbookTitle = document.querySelector('.cashbook-main-title');
        const cashbookId = cashbookTitle?.dataset?.cashbookId ||
            new URLSearchParams(window.location.search).get('cashbook_id');

        if (!cashbookId) {
            Notify.warning('No cashbook selected.');
            return;
        }

        const cashbookName = cashbookTitle ? cashbookTitle.textContent.trim() : 'Current Cashbook';

        if (importCashbookInput) {
            importCashbookInput.value = cashbookName;
        }

        if (importFileInput) importFileInput.value = '';

        // Reset preview modal
        if (importPreviewSummary) importPreviewSummary.innerHTML = '';
        if (importPreviewTable) importPreviewTable.querySelector('tbody').innerHTML = '';

        ModalManager.open('#importTransactionsModal');
    };

    if (openImport) openImport.addEventListener('click', window.openImportModal);
    if (openImportMobile) openImportMobile.addEventListener('click', window.openImportModal);

    // Download CSV template
    document.addEventListener('click', function (e) {
        if (e.target && (e.target.id === 'downloadCsvTemplate' || e.target.closest('#downloadCsvTemplate'))) {
            e.preventDefault();
            Notify.info('Downloading CSV template...');
            const downloadUrl = window.TRANSACTION_URLS.downloadCsvTemplate ||
                window.TRANSACTION_URLS.index.replace('index', 'download-csv-template');
            Ajax.download(downloadUrl);
            setTimeout(() => {
                Notify.success('CSV template download started...');
            }, 500);
        }
    });

    // File upload handler
    importFileInput?.addEventListener('change', async function () {
        const file = this.files[0];
        if (!file) return;

        const cashbookId = document.querySelector('.cashbook-name')?.dataset?.cashbookId ||
            new URLSearchParams(window.location.search).get('cashbook_id');
        if (!cashbookId) {
            Notify.warning('No cashbook selected');
            return;
        }

        // Show loading state in import modal
        const importModalFooter = importModal.find('.modal-footer');
        importModalFooter.html(`
        <button type="button" class="btn btn-default" data-dismiss="modal">
            Cancel
        </button>
        <button type="button" class="btn btn-primary loading-btn" disabled>
            <i class="icon-spinner2 spinner"></i> Processing Preview...
        </button>
    `);

        const formData = new FormData();
        formData.append('file', file);
        const cashbookElement = document.querySelector('.cashbook-main-title');
        const encodedCashbookId = cashbookElement?.dataset?.cashbookEncoded ||
            encodeCashbookId(cashbookId);
        formData.append('cashbook_id', encodedCashbookId);

        try {
            const response = await fetch(window.TRANSACTION_URLS.importPreview, {
                method: 'POST',
                body: formData,
                headers: { 'X-CSRF-Token': window.CSRF_TOKEN }
            });

            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                throw new Error('Server returned non-JSON response');
            }

            const res = await response.json();

            if (!res.success && res.has_format_error) {
                showFormatErrorModal(res);
                importModalFooter.html(`
                <button type="button" class="btn btn-default" data-dismiss="modal">
                    Cancel
                </button>
            `);
                return;
            }

            if (res.success && res.preview) {
                const sessionRes = await storePreviewInSession(res.preview);
                if (!sessionRes.success) {
                    Notify.error('Failed to save preview session. Please try again.');
                    importModalFooter.html(`
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                        Cancel
                    </button>
                `);
                    return;
                }

                renderPreviewTable(res.preview);
                ModalManager.close('#importTransactionsModal');
                setTimeout(() => {
                    ModalManager.open('#importPreviewModal');
                }, 300);

                importModalFooter.html(`
                <button type="button" class="btn btn-default" data-dismiss="modal">
                    Cancel
                </button>
            `);
                return;
            }

            if (!res.success) {
                Notify.warning(res.message || 'Preview generation failed');
                importModalFooter.html(`
                <button type="button" class="btn btn-default" data-dismiss="modal">
                    Cancel
                </button>
            `);
                return;
            }

        } catch (error) {
            console.error('Preview error:', error);
            let errorMessage = 'Error processing file. ';
            if (error.name === 'TypeError' && error.message.includes('fetch')) {
                errorMessage += 'Network error. Please check your connection.';
            } else if (error.message.includes('non-JSON')) {
                errorMessage += 'Server returned invalid response.';
            } else if (error.message.includes('Failed to fetch')) {
                errorMessage += 'Cannot connect to server.';
            } else {
                errorMessage += error.message || 'Please check your file format.';
            }

            Notify.error(errorMessage);
        } finally {
            importModalFooter.html(`
            <button type="button" class="btn btn-default" data-dismiss="modal">
                Cancel
            </button>
        `);
        }
    });

    // Store preview data in session
    async function storePreviewInSession(previewData) {
        try {
            const response = await fetch(window.TRANSACTION_URLS.storePreview, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': window.CSRF_TOKEN
                },
                body: JSON.stringify({ preview: previewData })
            });

            const contentType = response.headers.get('content-type');
            if (contentType && contentType.includes('application/json')) {
                return await response.json();
            } else {
                const text = await response.text();
                console.error('Non-JSON response:', text.substring(0, 200));
                return { success: false, message: 'Server returned non-JSON response.' };
            }
        } catch (error) {
            console.error('Failed to store preview in session:', error);
            return { success: false, message: 'Network error: ' + error.message };
        }
    }

    // Render interactive preview table
    function renderPreviewTable(preview) {
        const tbody = importPreviewTable.querySelector('tbody');
        tbody.innerHTML = '';

        let validCount = 0;
        let totalAmount = 0;
        let nameErrorCount = 0;

        window.importPreviewData = {
            rows: preview.rows,
            summary: preview.summary
        };

        preview.rows.forEach(row => {
            const tr = document.createElement('tr');
            const isValid = row.is_valid;
            const hasNameError = row.errors.some(e =>
                e.includes('Name mismatch') || e.includes('name mismatch') ||
                e.toLowerCase().includes('name')
            );

            const rowType = row.type || 'unknown';

            if (isValid) {
                validCount++;
                totalAmount += parseFloat(row.amount || 0);
            }

            if (hasNameError) {
                nameErrorCount++;
            }

            tr.className = isValid ? 'valid-row' : 'invalid-row';
            if (hasNameError) {
                tr.classList.add('name-error-row');
            }

            tr.dataset.rowNumber = row.row_number;
            tr.dataset.isValid = isValid;
            tr.dataset.type = rowType;
            tr.dataset.amount = row.amount || 0;
            tr.dataset.previewBalance = row.preview_balance || 0;

            const typeDisplay = rowType.toUpperCase();
            const amountDisplay = parseFloat(row.amount || 0).toFixed(2);

            tr.innerHTML = `
            <td class="row-selector">
                ${isValid ?
                    `<input type="checkbox" class="row-checkbox" data-row-number="${row.row_number}" 
                            data-type="${rowType}" data-amount="${row.amount || 0}" checked>`
                    : '<span class="invalid-indicator">✗</span>'
                }
                <span class="row-number">${row.row_number}</span>
            </td>
            <td class="transaction-date">${row.original_date || ''}</td>
            <td class="transaction-time">${row.original_time || ''}</td>
            <td class="transaction-type">
                <span class="type-badge type-${rowType}">${typeDisplay}</span>
            </td>
            <td class="transaction-amount amount-${rowType}">
                ${amountDisplay}
            </td>
            <td class="transaction-remarks">${row.remarks || '-'}</td>
            <td class="entry-by">${row.entry_by || '-'}</td>
            <td class="transaction-status">
                ${row.errors.length > 0 ?
                    `<span class="error-indicator" title="${row.errors.join(', ')}">
                        ${row.errors.length} error(s)
                        ${hasNameError ? '<br><small class="name-error">Name mismatch</small>' : ''}
                    </span>`
                    : '<span class="success-indicator">Valid</span>'
                }
            </td>
        `;

            tbody.appendChild(tr);
        });

        // Add click handlers for checkboxes
        tbody.querySelectorAll('.row-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', () => {
                updateImportSummary();
                recalculateDynamicBalance();
            });
        });

        // Create summary HTML
        const lastRow = preview.rows[preview.rows.length - 1];
        const finalBalance = lastRow?.preview_balance || 0;
        const hasErrors = preview.summary?.invalid_rows > 0;

        let summaryHTML = `
        <div class="import-preview-header">
            <h5>Import Preview</h5>
            <div class="preview-stats">
                <div class="stat-box">
                    <div class="stat-label">Total Rows</div>
                    <div class="stat-value total-rows">${preview.summary.total_rows}</div>
                </div>
                <div class="stat-box">
                    <div class="stat-label">Valid Rows</div>
                    <div class="stat-value valid-rows" id="dynamicValidRows">${validCount}</div>
                </div>
                <div class="stat-box">
                    <div class="stat-label">Invalid Rows</div>
                    <div class="stat-value invalid-rows">${preview.summary.total_rows - validCount}</div>
                </div>
            </div>
            <div class="balance-info">
                <div class="balance-item">
                    <span>Total Amount:</span>
                    <strong id="dynamicTotalAmount">${totalAmount.toFixed(2)}</strong>
                </div>
                <div class="balance-item">
                    <span>Projected Balance:</span>
                    <strong class="final-balance" id="dynamicFinalBalance">
                        ${finalBalance.toFixed(2)}
                    </strong>
                </div>
            </div>`;

        if (nameErrorCount > 0) {
            summaryHTML += `
        <div class="name-error-report">
            <div class="alert alert-danger alert-sm">
                <i class="icon-user-block"></i>
                <strong>${nameErrorCount} row(s) have name mismatch errors.</strong>
                <p class="mb-5">The 'Entry By' name must be in this particular Cashbook</p>
            </div>
        </div>`;
        }

        if (hasErrors) {
            summaryHTML += `
            <div class="error-report-section">
                <div class="alert alert-warning alert-sm">
                    <i class="icon-warning"></i>
                    <strong>${preview.summary.invalid_rows} row(s) have validation errors.</strong>
                    <p class="mb-5">Please fix the errors in your CSV file and try again.</p>
                </div>
            </div>`;
        }

        summaryHTML += `
            <div class="row-selection-control">
                <input type="checkbox" id="selectAllValid" class="select-all-checkbox" checked>
                <label for="selectAllValid">Select all valid rows</label>
            </div>
        </div>`;

        importPreviewSummary.innerHTML = summaryHTML;

        const selectAllCheckbox = document.getElementById('selectAllValid');
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function () {
                const isChecked = this.checked;
                tbody.querySelectorAll('.row-checkbox').forEach(cb => {
                    cb.checked = isChecked;
                });
                updateImportSummary();
                recalculateDynamicBalance();
            });
        }

        recalculateDynamicBalance();
    }

    function recalculateDynamicBalance() {
        if (!window.importPreviewData) return;

        const selectedCheckboxes = importPreviewTable.querySelectorAll('.row-checkbox:checked');
        const allValidRows = window.importPreviewData.rows.filter(row => row.is_valid);

        let newTotalAmount = 0;
        const selectedRowNumbers = [];

        selectedCheckboxes.forEach(checkbox => {
            const rowNumber = parseInt(checkbox.dataset.rowNumber);
            selectedRowNumbers.push(rowNumber);
            const row = allValidRows.find(r => r.row_number === rowNumber);
            if (row) {
                newTotalAmount += parseFloat(row.amount);
            }
        });

        const dynamicTotalAmountEl = document.getElementById('dynamicTotalAmount');
        if (dynamicTotalAmountEl) {
            dynamicTotalAmountEl.textContent = newTotalAmount.toFixed(2);
        }

        const dynamicFinalBalanceEl = document.getElementById('dynamicFinalBalance');
        if (dynamicFinalBalanceEl) {
            if (selectedCheckboxes.length === 0) {
                dynamicFinalBalanceEl.textContent = '0.00';
                dynamicFinalBalanceEl.classList.remove('negative');
                dynamicFinalBalanceEl.classList.add('positive');
                dynamicFinalBalanceEl.dataset.hasNegative = "false";
            } else {
                const selectedRows = allValidRows
                    .filter(row => selectedRowNumbers.includes(row.row_number))
                    .sort((a, b) => {
                        if (a.transaction_date < b.transaction_date) return -1;
                        if (a.transaction_date > b.transaction_date) return 1;

                        const timeA = a.transaction_time || '00:00:00';
                        const timeB = b.transaction_time || '00:00:00';

                        if (timeA < timeB) return -1;
                        if (timeA > timeB) return 1;

                        return a.row_number - b.row_number;
                    });

                let runningBalance = 0;

                selectedRows.forEach(row => {
                    if (row.type === 'cashin') {
                        runningBalance += parseFloat(row.amount);
                    } else {
                        runningBalance -= parseFloat(row.amount);
                    }
                });

                dynamicFinalBalanceEl.textContent = runningBalance.toFixed(2);

                if (runningBalance < 0) {
                    dynamicFinalBalanceEl.classList.remove('positive');
                    dynamicFinalBalanceEl.classList.add('negative');
                    dynamicFinalBalanceEl.dataset.hasNegative = "true";
                } else {
                    dynamicFinalBalanceEl.classList.remove('negative');
                    dynamicFinalBalanceEl.classList.add('positive');
                    dynamicFinalBalanceEl.dataset.hasNegative = "false";
                }
            }
        }

        const dynamicValidRowsEl = document.getElementById('dynamicValidRows');
        if (dynamicValidRowsEl) {
            dynamicValidRowsEl.textContent = selectedCheckboxes.length;
        }
    }

    function updateImportSummary() {
        const checkboxes = importPreviewTable.querySelectorAll('.row-checkbox:checked');
        const selectedCount = checkboxes.length;

        const validRowsElement = document.getElementById('dynamicValidRows');
        if (validRowsElement) {
            validRowsElement.textContent = selectedCount;
        }

        const dynamicTotalAmountEl = document.getElementById('dynamicTotalAmount');
        if (dynamicTotalAmountEl && selectedCount === 0) {
            dynamicTotalAmountEl.textContent = '0.00';
        }

        updateConfirmButtonState();
    }

    function updateConfirmButtonState() {
        if (confirmPreviewImportBtn) {
            const hasValidSelected = importPreviewTable.querySelectorAll('.row-checkbox:checked').length > 0;
            confirmPreviewImportBtn.disabled = !hasValidSelected;
            confirmPreviewImportBtn.classList.toggle('disabled', !hasValidSelected);
        }
    }

    function getSelectedRowNumbers() {
        const selectedRows = [];
        importPreviewTable.querySelectorAll('.row-checkbox:checked').forEach(cb => {
            selectedRows.push(parseInt(cb.dataset.rowNumber));
        });
        return selectedRows;
    }

    // Confirm import handler
    confirmPreviewImportBtn?.addEventListener('click', async function () {
        const btn = this;
        const originalText = btn.innerHTML;

        const selectedRows = getSelectedRowNumbers();

        const finalBalanceEl = document.getElementById('dynamicFinalBalance');
        const balanceValue = finalBalanceEl ? parseFloat(finalBalanceEl.textContent) : 0;
        const hasNegative = finalBalanceEl ? finalBalanceEl.dataset.hasNegative === "true" : false;

        if (balanceValue < 0 || hasNegative) {
            showNegativeBalanceConfirm(() => {
                proceedWithImport(btn, originalText, selectedRows);
            });
        } else {
            proceedWithImport(btn, originalText, selectedRows);
        }
    });

    async function proceedWithImport(btn, originalText, selectedRows) {
        btn.disabled = true;
        btn.innerHTML = 'Importing...';
        btn.classList.add('loading');

        try {
            const response = await fetch(window.TRANSACTION_URLS.importConfirm, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': window.CSRF_TOKEN
                },
                body: JSON.stringify({ selected_rows: selectedRows })
            });

            const res = await response.json();

            if (!res.success) {
                Notify.error(res.message || 'Import failed');
                btn.disabled = false;
                btn.innerHTML = originalText;
                btn.classList.remove('loading');
                return;
            }

            Notify.success(`Successfully imported ${res.imported_count || 0} transactions`);
            ModalManager.close('#importPreviewModal');
            setTimeout(() => {
                window.location.reload();
            }, 1500);

        } catch (error) {
            console.error('Import error:', error);
            Notify.error('Import failed due to network error');
            btn.disabled = false;
            btn.innerHTML = originalText;
            btn.classList.remove('loading');
        }
    }

    // Export handler
    confirmExportBtn?.addEventListener('click', function () {
        const btn = this;
        const originalText = btn.innerHTML;

        const selectedCashbook = document.querySelector('.cashbook-main-title')?.dataset?.cashbookId ||
            new URLSearchParams(window.location.search).get('cashbook_id');

        if (!selectedCashbook) {
            Notify.warning('No cashbook selected.');
            return;
        }

        const encodedCashbookId = cashbookElement?.dataset?.cashbookEncoded ||
            encodeCashbookId(selectedCashbook);

        btn.disabled = true;
        btn.innerHTML = '<i class="icon-spinner2 spinner"></i> Preparing Export...';

        // Build URL with ALL filters
        let params;

        if (window.filterState) {
            params = new URLSearchParams();
            params.set('cashbook_id', encodedCashbookId);

            // Add type filters
            if (window.filterState.types && window.filterState.types.length > 0) {
                window.filterState.types.forEach(type => {
                    params.append('type[]', type);
                });
            }

            // Add category filters
            if (window.filterState.categories && window.filterState.categories.length > 0) {
                window.filterState.categories.forEach(cat => {
                    params.append('category[]', cat);
                });
            }

            // Add search
            if (window.filterState.search && window.filterState.search.trim() !== '') {
                params.set('search', window.filterState.search);
            }

            // ========== NEW: Add amount filter ==========
            if (window.filterState.amountOperator && window.filterState.amountValue) {
                params.set('amount_operator', window.filterState.amountOperator);
                params.set('amount_value', window.filterState.amountValue);
            }

            // Add duration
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
        } else {
            params = new URLSearchParams(window.location.search);
            params.set('cashbook_id', encodedCashbookId);
        }

        const exportUrl = window.TRANSACTION_URLS.export + '?' + params.toString();

        console.log('Export URL with filters:', exportUrl);

        $.ajax({
            url: exportUrl,
            type: 'GET',
            beforeSend: function (xhr) {
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            },
            success: function (data, status, xhr) {
                const contentType = xhr.getResponseHeader('content-type');

                if (contentType && contentType.includes('application/json')) {
                    try {
                        const response = typeof data === 'string' ? JSON.parse(data) : data;
                        Notify.error(response.message);
                        ModalManager.close('#exportTransactionsModal');
                    } catch (e) {
                        console.error('Error parsing response:', e);
                        Notify.error('Export permission check failed');
                    }
                } else if (contentType && contentType.includes('text/csv')) {
                    triggerCSVDownload(exportUrl);
                } else {
                    Notify.error('Unexpected response from server');
                }

                btn.disabled = false;
                btn.innerHTML = originalText;
            },
            error: function (xhr, status, error) {
                const contentType = xhr.getResponseHeader('content-type');

                if (contentType && contentType.includes('text/csv')) {
                    triggerCSVDownload(exportUrl);
                } else {
                    let errorMessage = 'Export failed';
                    if (xhr.responseText) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            errorMessage = response.message || errorMessage;
                        } catch (e) {
                            errorMessage = xhr.responseText || error;
                        }
                    }

                    Notify.error(errorMessage);
                }

                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        });
    });

    function triggerCSVDownload(url) {
        Ajax.download(url);
        Notify.success('Export completed successfully');
        ModalManager.close('#exportTransactionsModal');
    }

    // Modal cleanup handlers
    $('#transactionModal').on('hidden.bs.modal', function () {
        editTransactionId = null;
        if (amountInput) amountInput.value = '';
        if (remarksInput) remarksInput.value = '';

        const datetimeInput = document.getElementById('transactionDateTime');
        if (datetimeInput) {
            try {
                if (datetimeInput._flatpickr) {
                    datetimeInput._flatpickr.destroy();
                }
            } catch (e) {
                console.log('Error destroying flatpickr:', e);
            }
            // Clear the input value
            datetimeInput.value = '';
        }

        if (select2Instance) {
            $('#transactionCategory').val('').trigger('change');
            $('.select2-container').removeClass('error-border');
        }
    });

    if (importModal) {
        importModal.on('hidden.bs.modal', function () {
            if (importFileInput) importFileInput.value = '';
        });
    }

    if (importPreviewModal) {
        importPreviewModal.on('hidden.bs.modal', function () {
            if (importPreviewSummary) importPreviewSummary.innerHTML = '';
            if (importPreviewTable) importPreviewTable.querySelector('tbody').innerHTML = '';
            if (confirmPreviewImportBtn) {
                confirmPreviewImportBtn.disabled = false;
                confirmPreviewImportBtn.innerHTML = 'Confirm Import';
                confirmPreviewImportBtn.classList.remove('loading', 'disabled');
            }
        });
    }

    if (exportModal) {
        exportModal.on('hidden.bs.modal', function () {
            if (confirmExportBtn) {
                confirmExportBtn.disabled = false;
                confirmExportBtn.innerHTML = '<i class="icon-download"></i> Export Transactions';
            }
        });
    }

    window.addEventListener('resize', function () {
        if (select2Instance) select2Instance.select2('close');
    });

    // ================= VALIDATION FUNCTIONS =================
    function showError(input) {
        input.classList.add('error');
        if (input.nextElementSibling) input.nextElementSibling.style.display = 'block';
    }

    function hideError(input) {
        input.classList.remove('error');
        if (input.nextElementSibling) input.nextElementSibling.style.display = 'none';
    }

    function clearValidation() {
        requiredFields.forEach(hideError);
        $('.select2-container').removeClass('error-border');
    }

    window.clearValidation = clearValidation;
    window.filterCategoriesByType = filterCategoriesByType;

    requiredFields.forEach(field => {
        field.addEventListener('blur', () => {
            if (!field.value.trim()) showError(field);
        });
        field.addEventListener('input', () => hideError(field));
    });

    // ================= NEGATIVE BALANCE HANDLING =================
    window.showNegativeBalanceConfirm = function (callback) {
        const modalEl = $('#negativeBalanceModal');
        if (!modalEl || !modalEl.length) {
            console.error('Negative balance modal not found');
            if (callback) callback();
            return;
        }

        $('#negativeContinueBtn').off('click');
        $('#negativeCancelBtn').off('click');

        $('#negativeCancelBtn').on('click', function () {
            ModalManager.close('#negativeBalanceModal');
        });

        $('#negativeContinueBtn').on('click', function () {
            ModalManager.close('#negativeBalanceModal');
            if (typeof callback === 'function') {
                callback();
            }
        });

        ModalManager.open('#negativeBalanceModal');
    };

    // ================= SAVE TRANSACTION (ADD/EDIT) =================
    saveBtn?.addEventListener('click', function () {
        const cashbookValue = document.querySelector('.cashbook-main-title')?.dataset?.cashbookId ||
            new URLSearchParams(window.location.search).get('cashbook_id');
        if (!cashbookValue) {
            Notify.warning('No cashbook selected');
            return;
        }

        let valid = true;
        requiredFields.forEach(f => {
            if (!f.value.trim()) {
                showError(f);
                valid = false;
            }
        });

        // Additional validation for amount
        const amountValue = amountInput.value.trim();
        if (!amountValue) {
            showError(amountInput);
            valid = false;
        } else {
            const amount = parseInt(amountValue);
            if (isNaN(amount) || amount <= 0) {
                showError(amountInput);
                // Custom error message
                const errorText = amountInput.nextElementSibling;
                if (errorText && errorText.classList.contains('error-text')) {
                    errorText.textContent = 'Please enter a valid positive amount';
                    errorText.style.display = 'block';
                }
                valid = false;
            } else {
                hideError(amountInput);
                // Reset error text
                const errorText = amountInput.nextElementSibling;
                if (errorText && errorText.classList.contains('error-text')) {
                    errorText.textContent = 'This field is mandatory';
                }
            }
        }

        if (!valid) {
            return;
        }

        const categoryValue = $('#transactionCategory').val();

        // Use parseInt instead of parseFloat to ensure integer
        const amount = parseInt(amountInput.value);
        const type = typeSwitch.checked ? 'cashout' : 'cashin';

        // Get datetime value and split into date and time
        let transactionDate = null;
        let transactionTime = null;

        if (datetimeInput && datetimeInput._flatpickr && datetimeInput._flatpickr.selectedDates[0]) {
            const selectedDate = datetimeInput._flatpickr.selectedDates[0];

            // Format date as YYYY-MM-DD
            const year = selectedDate.getFullYear();
            const month = String(selectedDate.getMonth() + 1).padStart(2, '0');
            const day = String(selectedDate.getDate()).padStart(2, '0');
            transactionDate = `${year}-${month}-${day}`;

            // Format time as HH:MM:SS
            const hours = String(selectedDate.getHours()).padStart(2, '0');
            const minutes = String(selectedDate.getMinutes()).padStart(2, '0');
            transactionTime = `${hours}:${minutes}:00`;
        } else {
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            transactionDate = `${year}-${month}-${day}`;

            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            transactionTime = `${hours}:${minutes}:00`;
        }

        // Get the encoded ID from the data attribute
        const cashbookElement = document.querySelector('.cashbook-main-title');
        const encodedCashbookId = cashbookElement?.dataset?.cashbookEncoded ||
            encodeCashbookId(cashbookValue);

        const payload = {
            type,
            amount,
            transaction_date: transactionDate,
            transaction_time: transactionTime,
            remarks: remarksInput.value,
            cashbook_id: encodedCashbookId,
            category_id: categoryValue || null
        }

        const url = editTransactionId
            ? window.TRANSACTION_URLS.edit + editTransactionId
            : window.TRANSACTION_URLS.add;

        function proceedSave(confirmedNegative = false) {
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': window.CSRF_TOKEN
                },
                body: JSON.stringify({
                    ...payload,
                    confirmed: confirmedNegative
                })
            })
                .then(res => res.json())
                .then(res => {
                    if (!res.success) {
                        Notify.error(res.message || 'Operation failed');
                        return;
                    }

                    Notify.success(res.message || 'Transaction saved successfully');

                    ModalManager.close('#transactionModal');

                    if (typeof window.loadTransactions === 'function') {
                        setTimeout(() => {
                            window.loadTransactions();
                        }, 500);
                    } else {
                        setTimeout(() => window.location.reload(), 1000);
                    }
                })
                .catch(error => {
                    console.error('Save error:', error);
                    Notify.error('Failed to save transaction');
                });
        }

        // Check for negative balance warning only
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': window.CSRF_TOKEN
            },
            body: JSON.stringify({ ...payload, preview_only: true })
        })
            .then(res => res.json())
            .then(res => {
                if (!res.success) {
                    Notify.error(res.message || 'Operation failed');
                    return;
                }

                if (res.warning) {
                    window.showNegativeBalanceConfirm(() => {
                        proceedSave(true);
                    });
                } else {
                    proceedSave(false);
                }
            })
            .catch(error => {
                console.error('Preview error:', error);
                Notify.error('Failed to check transaction');
            });
    });

    // ================= EDIT / DELETE TRANSACTIONS =================
    document.addEventListener('click', function (e) {
        const editBtn = e.target.closest('.edit-transaction');
        if (editBtn) {
            e.preventDefault();
            const row = editBtn.closest('tr');
            editTransactionId = row.dataset.id;
            if (amountInput) amountInput.value = row.dataset.amount;
            if (remarksInput) remarksInput.value = row.dataset.remarks;

            if (typeSwitch) typeSwitch.checked = row.dataset.type === 'cashout';
            openTransactionModal(row.dataset.type, true);
            filterCategoriesByType(row.dataset.type);

            // Set the datetime value AFTER modal is open
            setTimeout(() => {
                const datetimeInput = document.getElementById('transactionDateTime');
                if (row.dataset.date && datetimeInput) {
                    let timeStr = row.dataset.time || '00:00';
                    if (timeStr.includes(':')) {
                        const parts = timeStr.split(':');
                        timeStr = `${parts[0].padStart(2, '0')}:${parts[1].padStart(2, '0')}`;
                    }
                    const dateTimeStr = `${row.dataset.date} ${timeStr}`;

                    if (datetimeInput._flatpickr) {
                        datetimeInput._flatpickr.setDate(dateTimeStr);
                    } else {
                        datetimeInput.value = dateTimeStr;
                    }
                }

                if (row.dataset.categoryId) {
                    $('#transactionCategory').val(row.dataset.categoryId).trigger('change');
                }
            }, 400);
        }

        const deleteBtn = e.target.closest('.delete-transaction');
        if (deleteBtn) {
            e.preventDefault();
            if (!confirm('Delete this transaction?')) return;

            fetch(window.TRANSACTION_URLS.delete + deleteBtn.closest('tr').dataset.id, {
                method: 'POST',
                headers: { 'X-CSRF-Token': window.CSRF_TOKEN }
            })
                .then(response => response.json())
                .then(res => {
                    if (res.success) {
                        Notify.success(res.message || 'Transaction moved to trash');

                        if (typeof window.loadTransactions === 'function') {
                            setTimeout(() => {
                                window.loadTransactions();
                            }, 500);
                        } else {
                            setTimeout(() => window.location.reload(), 800);
                        }
                    } else {
                        Notify.error(res.message || 'Delete failed');
                    }
                })
                .catch(error => {
                    console.error('Delete error:', error);
                    Notify.error('Network error during delete');
                });
        }
    });

    // ============================================
    // CASHBOOK ACTIONS - ADD, EDIT, DELETE
    // ============================================

    // Cashbook button handlers
    const cashbookHandlers = {
        add: document.getElementById('add-cashbook-action'),
        addMobile: document.getElementById('add-cashbook-action-mobile'),
        edit: document.getElementById('edit-cashbook-action'),
        editMobile: document.getElementById('edit-cashbook-action-mobile'),
        delete: document.getElementById('delete-cashbook-action'),
        deleteMobile: document.getElementById('delete-cashbook-action-mobile')
    };

    if (cashbookHandlers.add) {
        cashbookHandlers.add.addEventListener('click', function (e) {
            e.preventDefault();
            document.getElementById('cashbookName').value = '';
            document.getElementById('cashbookNameError').style.display = 'none';
            document.getElementById('cashbookName').classList.remove('error');
            ModalManager.open('#addCashbookModal');
        });
    }

    if (cashbookHandlers.addMobile) {
        cashbookHandlers.addMobile.addEventListener('click', function (e) {
            e.preventDefault();
            if (cashbookHandlers.add) cashbookHandlers.add.click();
        });
    }

    if (cashbookHandlers.edit) {
        cashbookHandlers.edit.addEventListener('click', function (e) {
            e.preventDefault();
            var cashbookId = this.dataset.cashbookId;
            if (cashbookId) {
                loadCashbookDetails(cashbookId);
            }
        });
    }

    if (cashbookHandlers.editMobile) {
        cashbookHandlers.editMobile.addEventListener('click', function (e) {
            e.preventDefault();
            if (cashbookHandlers.edit) cashbookHandlers.edit.click();
        });
    }

    if (cashbookHandlers.delete) {
        cashbookHandlers.delete.addEventListener('click', function (e) {
            e.preventDefault();
            var cashbookId = this.dataset.cashbookId;
            var cashbookName = document.querySelector('.cashbook-name')?.textContent || 'this cashbook';
            document.getElementById('deleteCashbookId').value = cashbookId;
            document.getElementById('deleteCashbookName').textContent = cashbookName;
            ModalManager.open('#deleteCashbookModal');
        });
    }

    if (cashbookHandlers.deleteMobile) {
        cashbookHandlers.deleteMobile.addEventListener('click', function (e) {
            e.preventDefault();
            if (cashbookHandlers.delete) cashbookHandlers.delete.click();
        });
    }

    // Save Cashbook
    document.getElementById('saveCashbookBtn')?.addEventListener('click', function () {
        var name = document.getElementById('cashbookName').value.trim();

        if (!name) {
            document.getElementById('cashbookName').classList.add('error');
            document.getElementById('cashbookNameError').style.display = 'block';
            return;
        }

        var btn = this;
        var originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="icon-spinner2 spinner"></i> Creating...';

        fetch(window.TRANSACTION_URLS.addCashbook, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': window.CSRF_TOKEN
            },
            body: JSON.stringify({ name: name })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    ModalManager.close('#addCashbookModal');
                    Notify.success('Cashbook created successfully');
                    setTimeout(function () { window.location.reload(); }, 1500);
                } else {
                    if (data.field === 'name') {
                        document.getElementById('cashbookName').classList.add('error');
                        document.getElementById('cashbookNameError').style.display = 'block';
                        document.getElementById('cashbookNameError').textContent = data.message;
                    }
                    Notify.error(data.message || 'Failed to create cashbook');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Notify.error('Network error. Please try again.');
            })
            .finally(function () {
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
    });

    function loadCashbookDetails(cashbookId) {
        var editBtn = document.getElementById('updateCashbookBtn');
        var originalText = editBtn?.innerHTML;
        if (editBtn) {
            editBtn.disabled = true;
            editBtn.innerHTML = '<i class="icon-spinner2 spinner"></i> Loading...';
        }

        fetch(window.TRANSACTION_URLS.getCashbookDetails + '/' + cashbookId, {
            method: 'GET',
            headers: { 'X-CSRF-Token': window.CSRF_TOKEN }
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('editCashbookId').value = data.cashbook.id;
                    document.getElementById('editCashbookName').value = data.cashbook.name;

                    document.getElementById('editCashbookNameError').style.display = 'none';
                    document.getElementById('editCashbookName').classList.remove('error');

                    ModalManager.open('#editCashbookModal');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Notify.error('Network error. Please try again.');
            })
            .finally(function () {
                if (editBtn) {
                    editBtn.disabled = false;
                    editBtn.innerHTML = originalText;
                }
            });
    }

    window.loadCashbookDetails = loadCashbookDetails;

    // Update Cashbook
    document.getElementById('updateCashbookBtn')?.addEventListener('click', function () {
        var id = document.getElementById('editCashbookId').value;
        var name = document.getElementById('editCashbookName').value.trim();

        if (!name) {
            document.getElementById('editCashbookName').classList.add('error');
            document.getElementById('editCashbookNameError').style.display = 'block';
            return;
        }

        var btn = this;
        var originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="icon-spinner2 spinner"></i> Updating...';

        fetch(window.TRANSACTION_URLS.editCashbook + '/' + id, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': window.CSRF_TOKEN
            },
            body: JSON.stringify({ name: name })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    ModalManager.close('#editCashbookModal');
                    Notify.success('Cashbook updated successfully');
                    setTimeout(function () { window.location.reload(); }, 1500);
                } else {
                    if (data.field === 'name') {
                        document.getElementById('editCashbookName').classList.add('error');
                        document.getElementById('editCashbookNameError').style.display = 'block';
                        document.getElementById('editCashbookNameError').textContent = data.message;
                    }
                    Notify.error(data.message || 'Failed to update cashbook');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Notify.error('Network error. Please try again.');
            })
            .finally(function () {
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
    });

    // Confirm Delete Cashbook
    document.getElementById('confirmDeleteCashbookBtn')?.addEventListener('click', function () {
        var id = document.getElementById('deleteCashbookId').value;

        var btn = this;
        var originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="icon-spinner2 spinner"></i> Deleting...';

        fetch(window.TRANSACTION_URLS.deleteCashbook + '/' + id, {
            method: 'POST',
            headers: { 'X-CSRF-Token': window.CSRF_TOKEN }
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    ModalManager.close('#deleteCashbookModal');
                    Notify.success('Cashbook deleted successfully');
                    setTimeout(function () { window.location.href = window.TRANSACTION_URLS.index; }, 1500);
                } else {
                    Notify.error(data.message || 'Failed to delete cashbook');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Notify.error('Network error. Please try again.');
            })
            .finally(function () {
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
    });

    // Input event listeners for validation
    document.getElementById('cashbookName')?.addEventListener('input', function () {
        this.classList.remove('error');
        document.getElementById('cashbookNameError').style.display = 'none';
    });

    document.getElementById('editCashbookName')?.addEventListener('input', function () {
        this.classList.remove('error');
        document.getElementById('editCashbookNameError').style.display = 'none';
    });

    $('#addCashbookModal').on('hidden.bs.modal', function () {
        document.getElementById('cashbookName').classList.remove('error');
        document.getElementById('cashbookNameError').style.display = 'none';
    });

    $('#editCashbookModal').on('hidden.bs.modal', function () {
        document.getElementById('editCashbookName').classList.remove('error');
        document.getElementById('editCashbookNameError').style.display = 'none';
    });
});