/**
 * Notification Helper - Standardizes all notifications
 * 
 * Usage:
 *   Notify.success('Operation completed!');
 *   Notify.error('Something went wrong');
 *   Notify.warning('Please check your input');
 *   Notify.info('New feature available');
 */

const Notify = (function () {

    /**
     * Show success message
     * @param {string} message - Message to display
     * @param {number} duration - Time in milliseconds (default: 3000)
     */
    function success(message, duration = 3000) {
        show(message, 'bg-success', duration);
    }

    /**
     * Show error message
     * @param {string} message - Message to display
     * @param {number} duration - Time in milliseconds (default: 5000)
     */
    function error(message, duration = 5000) {
        show(message, 'bg-danger', duration);
    }

    /**
     * Show warning message
     * @param {string} message - Message to display
     * @param {number} duration - Time in milliseconds (default: 4000)
     */
    function warning(message, duration = 4000) {
        show(message, 'bg-warning', duration);
    }

    /**
     * Show info message
     * @param {string} message - Message to display
     * @param {number} duration - Time in milliseconds (default: 3000)
     */
    function info(message, duration = 3000) {
        show(message, 'bg-info', duration);
    }

    /**
     * Show notification using jGrowl
     * @private
     */
    function show(message, theme, life) {
        if (typeof $ !== 'undefined' && $.jGrowl) {
            $.jGrowl(message, { theme, life });
        } else {
            console.log(`[${theme}] ${message}`);

            if (theme === 'bg-danger') {
                alert('Error: ' + message);
            }
        }
    }

    // Public API
    return {
        success,
        error,
        warning,
        info
    };
})();