/**
 * Modal Manager - Standardizes modal operations
 * 
 * Usage:
 *   Modal.open('#myModal');
 *   Modal.close('#myModal');
 *   Modal.setContent('#myModal', 'New content');
 *   Modal.setTitle('#myModal', 'New Title');
 */

const ModalManager = (function () {

    /**
     * Open a modal
     * @param {string} modalId - Modal ID (with or without #)
     */
    function open(modalId) {
        const id = normalizeId(modalId);

        try {
            // Try jQuery first
            if (typeof $ !== 'undefined' && $.fn && $.fn.modal) {
                $(id).modal('show');
                return;
            }

            // Try Bootstrap 5
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                const modalEl = document.getElementById(id.replace('#', ''));
                if (modalEl) {
                    const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                    modal.show();
                    return;
                }
            }

            // Fallback
            const modal = document.getElementById(id.replace('#', ''));
            if (modal) {
                modal.style.display = 'block';
                modal.classList.add('show');
                document.body.classList.add('modal-open');
            }
        } catch (e) {
            console.error(`Error opening modal ${modalId}:`, e);
        }
    }

    /**
     * Close a modal
     * @param {string} modalId - Modal ID (with or without #)
     */
    function close(modalId) {
        const id = normalizeId(modalId);

        try {
            // Try jQuery first
            if (typeof $ !== 'undefined' && $.fn && $.fn.modal) {
                $(id).modal('hide');
                return;
            }

            // Try Bootstrap 5
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                const modalEl = document.getElementById(id.replace('#', ''));
                if (modalEl) {
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                    return;
                }
            }

            // Fallback
            const modal = document.getElementById(id.replace('#', ''));
            if (modal) {
                modal.style.display = 'none';
                modal.classList.remove('show');
                document.body.classList.remove('modal-open');
            }
        } catch (e) {
            console.error(`Error closing modal ${modalId}:`, e);
        }
    }

    /**
     * Set modal content
     * @param {string} modalId - Modal ID
     * @param {string} content - HTML content
     * @param {string} selector - Content selector (default: '.modal-body')
     */
    function setContent(modalId, content, selector = '.modal-body') {
        const id = normalizeId(modalId);
        const modal = document.getElementById(id.replace('#', ''));

        if (modal) {
            const target = modal.querySelector(selector);
            if (target) {
                target.innerHTML = content;
            }
        }
    }

    /**
     * Set modal title
     * @param {string} modalId - Modal ID
     * @param {string} title - New title
     */
    function setTitle(modalId, title) {
        const id = normalizeId(modalId);
        const modal = document.getElementById(id.replace('#', ''));

        if (modal) {
            const titleEl = modal.querySelector('.modal-title');
            if (titleEl) {
                titleEl.textContent = title;
            }
        }
    }

    /**
     * Show loading state in modal
     * @param {string} modalId - Modal ID
     */
    function showLoading(modalId) {
        const loadingHtml = `
            <div class="text-center p-4">
                <i class="icon-spinner2 spinner" style="font-size: 32px;"></i>
                <p class="mt-2">Loading...</p>
            </div>
        `;
        setContent(modalId, loadingHtml);
    }

    /**
     * Hide loading state (restore original content)
     * @param {string} modalId - Modal ID
     * @param {string} originalContent - Original content to restore
     */
    function hideLoading(modalId, originalContent) {
        if (originalContent) {
            setContent(modalId, originalContent);
        }
    }

    /**
     * Normalize modal ID (add # if missing)
     * @private
     */
    function normalizeId(modalId) {
        return modalId.startsWith('#') ? modalId : '#' + modalId;
    }

    // Public API
    return {
        open,
        close,
        setContent,
        setTitle,
        showLoading,
        hideLoading
    };
})();