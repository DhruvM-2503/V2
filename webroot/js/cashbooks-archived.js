document.addEventListener('DOMContentLoaded', function () {
    let currentCashbookId = null;
    let currentCashbookName = '';
    let currentTransactionCount = 0;
    let currentRow = null; // Store the current row reference

    // Restore button click
    document.querySelectorAll('.restore-cashbook').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            currentCashbookId = this.dataset.id;
            currentCashbookName = this.dataset.name;
            currentRow = this.closest('tr'); // Store the row reference

            document.getElementById('restoreCashbookName').textContent = currentCashbookName;
            $('#restoreCashbookModal').modal('show');
        });
    });

    // Permanent delete button click
    document.querySelectorAll('.permanently-delete-cashbook').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            currentCashbookId = this.dataset.id;
            currentCashbookName = this.dataset.name;
            currentRow = this.closest('tr'); // Store the row reference

            // Get transaction count for this cashbook
            fetch(window.CASHBOOK_URLS.getTransactionCount + '/' + currentCashbookId, {
                headers: {
                    'X-CSRF-Token': window.CSRF_TOKEN
                }
            })
                .then(response => response.json())
                .then(data => {
                    currentTransactionCount = data.count || 0;

                    document.getElementById('deleteCashbookName').textContent = currentCashbookName;
                    document.getElementById('deleteTransactionCount').textContent = currentTransactionCount;

                    $('#permanentDeleteCashbookModal').modal('show');
                })
                .catch(error => {
                    console.error('Error getting transaction count:', error);
                    $('#permanentDeleteCashbookModal').modal('show');
                });
        });
    });

    // Confirm restore
    document.getElementById('confirmRestoreCashbook')?.addEventListener('click', function () {
        const btn = this;
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="icon-spinner2 spinner"></i> Restoring...';

        fetch(window.CASHBOOK_URLS.restore + '/' + currentCashbookId, {
            method: 'POST',
            headers: {
                'X-CSRF-Token': window.CSRF_TOKEN
            }
        })
            .then(response => response.json())
            .then(data => {
                $('#restoreCashbookModal').modal('hide');

                if (data.success) {
                    if (typeof Notify !== 'undefined') {
                        Notify.success(data.message || 'Cashbook restored successfully');
                    } else {
                        alert('Cashbook restored successfully');
                    }

                    // Remove the row using stored reference
                    if (currentRow && currentRow.parentNode) {
                        currentRow.remove();
                    }

                    // Check if table is empty
                    const tbody = document.querySelector('tbody');
                    if (tbody && tbody.children.length === 0) {
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    }
                } else {
                    if (typeof Notify !== 'undefined') {
                        Notify.error(data.message || 'Restore failed');
                    } else {
                        alert(data.message || 'Restore failed');
                    }
                }
            })
            .catch(error => {
                console.error('Restore error:', error);
                alert('Network error during restore');
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                currentRow = null; // Clear the stored reference
            });
    });

    // Confirm permanent delete
    document.getElementById('confirmPermanentDeleteCashbook')?.addEventListener('click', function () {
        const btn = this;
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="icon-spinner2 spinner"></i> Deleting...';

        fetch(window.CASHBOOK_URLS.permanentDelete + '/' + currentCashbookId, {
            method: 'POST',
            headers: {
                'X-CSRF-Token': window.CSRF_TOKEN
            }
        })
            .then(response => response.json())
            .then(data => {
                $('#permanentDeleteCashbookModal').modal('hide');

                if (data.success) {
                    if (typeof Notify !== 'undefined') {
                        Notify.success(data.message || 'Cashbook permanently deleted');
                    } else {
                        alert('Cashbook permanently deleted');
                    }

                    // Remove the row using stored reference
                    if (currentRow && currentRow.parentNode) {
                        currentRow.remove();
                    }

                    // Check if table is empty
                    const tbody = document.querySelector('tbody');
                    if (tbody && tbody.children.length === 0) {
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    }
                } else {
                    if (typeof Notify !== 'undefined') {
                        Notify.error(data.message || 'Delete failed');
                    } else {
                        alert(data.message || 'Delete failed');
                    }
                }
            })
            .catch(error => {
                console.error('Delete error:', error);
                alert('Network error during delete');
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                currentRow = null;
            });
    });

    // Modal cleanup
    $('#restoreCashbookModal').on('hidden.bs.modal', function () {
        currentCashbookId = null;
        currentCashbookName = '';
        currentRow = null;
    });

    $('#permanentDeleteCashbookModal').on('hidden.bs.modal', function () {
        currentCashbookId = null;
        currentCashbookName = '';
        currentTransactionCount = 0;
        currentRow = null;
    });
});