<?php $this->assign('title', 'Manage Users'); ?>

<div class="panel panel-flat">
    <!-- Panel Heading with same style as trash -->
    <div class="panel-heading transactions-heading">
        <div class="transactions-header">
            <h5 class="panel-title">Manage Users</h5>
        </div>
    </div>

    <div class="panel-body">
        <?php if ($users->isEmpty()): ?>
            <!-- Empty state similar to trash -->
            <div class="empty-trash-state text-center">
                <div class="icon-lg text-muted mb-10">
                    <i class="icon-users" style="font-size: 48px;"></i>
                </div>
                <h4 class="text-muted mb-10">No Users Found</h4>
                <p class="text-muted mb-20">There are no users in the system yet.</p>
            </div>
        <?php else: ?>
            <!-- Users Table with same style as trash -->
            <div class="transactions-table-container" style="overflow-x: auto; -webkit-overflow-scrolling: touch;">
                <table class="table table-hover transactions-table" id="users-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th class="text-center">Toggle Status</th>
                            <th>Created On</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr data-id="<?= $user->id ?>">
                            <td data-label="ID"><?= h($user->id) ?></td>
                            <td data-label="Username"><?= h($user->username) ?></td>
                            <td data-label="Email"><?= h($user->email) ?></td>
                            <td data-label="Status">
                                <span class="label label-<?= $user->status === 'active' ? 'success' : 'default' ?>">
                                    <?= ucfirst($user->status) ?>
                                </span>
                            </td>
                            <td data-label="Toggle Status" class="text-center">
                                <div class="switchery-wrapper">
                                    <input
                                        type="checkbox"
                                        class="js-switch user-status-switch"
                                        data-user-id="<?= $user->id ?>"
                                        <?= ($user->status === 'active') ? 'checked' : '' ?>
                                    >
                                </div>
                            </td>
                            <td data-label="Created On"><?= $user->created->format('d M Y') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination Container (same as trash) -->
            <div id="pagination-container" class="mt-20"></div>
        <?php endif; ?>
    </div>
</div>

<!-- CSS - Same styles as trash -->
<style>
/* Spinner animation */
.icon-spinner2.spinner {
    animation: spin 1s linear infinite;
    display: inline-block;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Pagination styles matching trash */
.table-pagination-wrapper {
    margin-top: 20px;
    text-align: center;
}

.table-pagination-wrapper .pagination {
    margin: 0;
    padding: 0;
    display: inline-flex;
    list-style: none;
    border-radius: 4px;
}

.table-pagination-wrapper .pagination .page-item {
    margin: 0 2px;
}

.table-pagination-wrapper .pagination .page-link {
    display: block;
    padding: 8px 12px;
    border: 1px solid #ddd;
    background: #fff;
    color: #333;
    text-decoration: none;
    border-radius: 4px;
    transition: all 0.2s ease;
}

.table-pagination-wrapper .pagination .page-link:hover {
    background: #f5f5f5;
    border-color: #ccc;
}

.table-pagination-wrapper .pagination .active .page-link {
    background: #1AB394;
    border-color: #1AB394;
    color: #fff;
}

.table-pagination-wrapper .pagination .disabled .page-link {
    color: #999;
    pointer-events: none;
    background: #f5f5f5;
}

/* Loading state */
.users-spinner td {
    padding: 40px !important;
}

/* Error state */
.text-danger {
    color: #dc3545;
}
</style>

<!-- JavaScript -->
<script>
window.CSRF_TOKEN = <?= json_encode($this->request->getAttribute('csrfToken')) ?>;
window.USER_URLS = {
    index: '<?= $this->Url->build(['action' => 'index']) ?>',
    toggleStatus: '<?= $this->Url->build('/admin/users/toggle-status/') ?>'
};

// User list state for pagination
window.userState = {
    page: 1
};

document.addEventListener('DOMContentLoaded', function() {
    // ================= INIT SWITCHERY =================
    function initSwitchery() {
        document.querySelectorAll('.user-status-switch').forEach(function(element) {
            if (!element.switchery) {
                element.switchery = new Switchery(element, {
                    size: 'small',
                    color: '#1AB394'
                });
            }
        });
    }

    initSwitchery();

    // ================= HANDLE STATUS TOGGLE =================
    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('user-status-switch')) {
            const checkbox = e.target;
            const switchery = checkbox.switchery;
            const userId = checkbox.dataset.userId;
            
            const previousState = !checkbox.checked;
            const newStatus = checkbox.checked ? 'active' : 'inactive';
            
            checkbox.disabled = true;
            
            fetch(window.USER_URLS.toggleStatus + userId, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': window.CSRF_TOKEN
                },
                body: JSON.stringify({ status: newStatus })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Notify.success('Status updated successfully');
                    
                    // Update the status label in the table
                    const row = checkbox.closest('tr');
                    const statusCell = row.querySelector('td[data-label="Status"]');
                    const statusLabel = statusCell.querySelector('.label');
                    
                    if (newStatus === 'active') {
                        statusLabel.className = 'label label-success';
                        statusLabel.textContent = 'Active';
                    } else {
                        statusLabel.className = 'label label-default';
                        statusLabel.textContent = 'Inactive';
                    }
                } else {
                    revertSwitch();
                    Notify.error(data.message || 'Failed to update status');
                }
                checkbox.disabled = false;
            })
            .catch(error => {
                revertSwitch();
                Notify.error('Unable to update status. Please try again.');
                checkbox.disabled = false;
            });
            
            function revertSwitch() {
                checkbox.checked = previousState;
                switchery.setPosition(false);
            }
        }
    });

    // ================= SAFE ESCAPE FUNCTION =================
    function safeEscape(value) {
        if (value === null || value === undefined) {
            return '';
        }
        if (typeof value !== 'string') {
            value = String(value);
        }
        return value
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // ================= AJAX PAGINATION FOR USERS =================
    
    // Load users via AJAX
    window.loadUsers = async function(page = 1) {
        window.userState.page = page;
        
        showLoadingState();

        try {
            const params = new URLSearchParams({
                page: page,
                limit: 5,
                ajax: 1
            });

            const response = await fetch(`${window.USER_URLS.index}?${params.toString()}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) throw new Error('Network response was not ok');

            const data = await response.json();

            if (data.success) {
                updateUsersTable(data.users);
                updatePagination(data.pagination);
                updateURLWithoutReload(page);
                initSwitchery(); 
            } else {
                showErrorState('Error loading users');
            }

        } catch (error) {
            console.error('Error loading users:', error);
            showErrorState('Network error. Please try again.');
        }
    };

    // Show loading state
    function showLoadingState() {
        const tbody = document.querySelector('#users-table tbody');
        if (tbody && !tbody.querySelector('.users-spinner')) {
            tbody.innerHTML = `
                <tr class="users-spinner">
                    <td colspan="6" class="text-center">
                        <i class="icon-spinner2 spinner" style="font-size: 24px;"></i>
                        <p>Loading users...</p>
                    </td>
                </tr>`;
        }
    }

    // Show error state
    function showErrorState(message) {
        const tbody = document.querySelector('#users-table tbody');
        if (tbody) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center text-danger">
                        <i class="icon-warning" style="font-size: 24px;"></i>
                        <p>${safeEscape(message)}</p>
                    </td>
                </tr>`;
        }
    }

    function updateUsersTable(users) {
        const tbody = document.querySelector('#users-table tbody');
        if (!tbody) return;

        if (!users?.length) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center">
                        <p>No users found.</p>
                    </td>
                </tr>`;
            return;
        }

        let html = '';
        users.forEach(user => {
            const statusClass = user.status === 'active' ? 'success' : 'default';
            const statusText = user.status === 'active' ? 'Active' : 'Inactive';
            const checkedAttr = user.status === 'active' ? 'checked' : '';
            
            // Format the date properly
            let formattedDate = user.created;
            if (user.created && user.created.includes('T')) {
                const date = new Date(user.created);
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                const day = date.getDate().toString().padStart(2, '0');
                const month = months[date.getMonth()];
                const year = date.getFullYear();
                formattedDate = `${day} ${month} ${year}`;
            }
            
            html += `
                <tr data-id="${safeEscape(user.id)}">
                    <td data-label="ID">${safeEscape(user.id)}</td>
                    <td data-label="Username">${safeEscape(user.username)}</td>
                    <td data-label="Email">${safeEscape(user.email)}</td>
                    <td data-label="Status">
                        <span class="label label-${statusClass}">
                            ${statusText}
                        </span>
                    </td>
                    <td data-label="Toggle Status" class="text-center">
                        <div class="switchery-wrapper">
                            <input
                                type="checkbox"
                                class="js-switch user-status-switch"
                                data-user-id="${safeEscape(user.id)}"
                                ${checkedAttr}
                            >
                        </div>
                    </td>
                    <td data-label="Created On">${formattedDate}</td>
                </tr>`;
        });

        tbody.innerHTML = html;
    }

    // Update pagination
    function updatePagination(pagination) {
        let paginationWrapper = document.querySelector('.table-pagination-wrapper');
        const paginationContainer = document.getElementById('pagination-container');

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

        if (!pagination || pagination.totalPages <= 1) {
            paginationWrapper.style.display = 'none';
            if (paginationContainer) paginationContainer.style.display = 'none';
            return;
        }

        paginationWrapper.style.display = 'block';
        if (paginationContainer) paginationContainer.style.display = 'block';

        let html = '<ul class="pagination justify-content-center">';

        // Previous button
        if (pagination.hasPrev) {
            html += `<li class="page-item"><a href="#" class="page-link users-pagination-link" data-page="${pagination.currentPage - 1}">←</a></li>`;
        } else {
            html += '<li class="page-item disabled"><span class="page-link">←</span></li>';
        }

        // Page numbers
        for (let i = 1; i <= pagination.totalPages; i++) {
            if (i === pagination.currentPage) {
                html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
            } else {
                html += `<li class="page-item"><a href="#" class="page-link users-pagination-link" data-page="${i}">${i}</a></li>`;
            }
        }

        // Next button
        if (pagination.hasNext) {
            html += `<li class="page-item"><a href="#" class="page-link users-pagination-link" data-page="${pagination.currentPage + 1}">→</a></li>`;
        } else {
            html += '<li class="page-item disabled"><span class="page-link">→</span></li>';
        }

        html += '</ul>';

        paginationWrapper.innerHTML = html;

        // Attach event listeners
        document.querySelectorAll('.users-pagination-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const page = parseInt(this.dataset.page);
                window.loadUsers(page);
            });
        });
    }

    // Update URL without reload
    function updateURLWithoutReload(page) {
        const params = new URLSearchParams(window.location.search);
        params.set('page', page);

        const newUrl = window.location.pathname + '?' + params.toString();
        window.history.pushState({ page: page }, '', newUrl);
    }

    // Initialize pagination on page load
    function initPagination() {
        const usersTable = document.getElementById('users-table');
        const hasRows = usersTable && usersTable.querySelector('tbody tr') && 
                       !usersTable.querySelector('tbody tr td[colspan]');
        
        // Check if we have rows (not the empty state)
        const hasData = usersTable && usersTable.querySelector('tbody tr td:not([colspan])');
        
        if (hasData) {
            // Get page from URL
            const params = new URLSearchParams(window.location.search);
            const page = parseInt(params.get('page') || '1');

            // Load users via AJAX
            setTimeout(() => {
                window.loadUsers(page);
            }, 100);
        }
    }

    // Initialize on page load
    initPagination();

    // Handle browser back/forward
    window.addEventListener('popstate', function(event) {
        const params = new URLSearchParams(window.location.search);
        const page = parseInt(params.get('page') || '1');

        window.loadUsers(page);
    });
});
</script>