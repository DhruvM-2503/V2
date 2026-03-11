/**
 * AJAX Helper - Standardizes all AJAX calls
 * 
 * Usage:
 *   Ajax.get(url, params).then(data => {...});
 *   Ajax.post(url, data).then(data => {...});
 *   Ajax.postForm(url, formData).then(data => {...});
 *   Ajax.download(url, params);
 */

const Ajax = (function () {

    /**
     * Make a GET request
     * @param {string} url - The URL to request
     * @param {object} params - Query parameters (will be converted to URL params)
     * @returns {Promise}
     */
    function get(url, params = {}) {
        const fullUrl = buildUrl(url, params);

        return fetch(fullUrl, {
            method: 'GET',
            headers: getHeaders(),
            credentials: 'same-origin'
        })
            .then(handleResponse)
            .catch(handleError);
    }

    /**
     * Make a POST request with JSON data
     * @param {string} url - The URL to request
     * @param {object} data - Data to send (will be JSON.stringify'd)
     * @returns {Promise}
     */
    function post(url, data = {}) {
        return fetch(url, {
            method: 'POST',
            headers: getHeaders(true),
            body: JSON.stringify(data),
            credentials: 'same-origin'
        })
            .then(handleResponse)
            .catch(handleError);
    }

    /**
     * Make a POST request with FormData (for file uploads)
     * @param {string} url - The URL to request
     * @param {FormData} formData - FormData object
     * @returns {Promise}
     */
    function postForm(url, formData) {
        // Don't set Content-Type header - browser will set it with boundary
        const headers = {
            'X-CSRF-Token': getCsrfToken(),
            'X-Requested-With': 'XMLHttpRequest'
        };

        return fetch(url, {
            method: 'POST',
            headers: headers,
            body: formData,
            credentials: 'same-origin'
        })
            .then(handleResponse)
            .catch(handleError);
    }

    /**
     * Trigger a file download
     * @param {string} url - The URL to request
     * @param {object} params - Query parameters
     */
    function download(url, params = {}) {
        const fullUrl = buildUrl(url, params);

        // Create hidden iframe for download
        const iframe = document.createElement('iframe');
        iframe.style.display = 'none';
        iframe.src = fullUrl;
        document.body.appendChild(iframe);

        // Clean up after 5 seconds
        setTimeout(() => {
            if (document.body.contains(iframe)) {
                document.body.removeChild(iframe);
            }
        }, 5000);
    }

    /**
     * Build URL with query parameters
     * @private
     */
    function buildUrl(url, params) {
        if (!params || Object.keys(params).length === 0) {
            return url;
        }

        const queryString = new URLSearchParams();

        Object.keys(params).forEach(key => {
            const value = params[key];

            if (Array.isArray(value)) {
                value.forEach(item => queryString.append(key + '[]', item));
            } else if (value !== null && value !== undefined && value !== '') {
                queryString.set(key, value);
            }
        });

        const query = queryString.toString();
        return url + (query ? '?' + query : '');
    }

    /**
     * Get headers for request
     * @private
     */
    function getHeaders(isJson = false) {
        const headers = {
            'X-CSRF-Token': getCsrfToken(),
            'X-Requested-With': 'XMLHttpRequest'
        };

        if (isJson) {
            headers['Content-Type'] = 'application/json';
            headers['Accept'] = 'application/json';
        }

        return headers;
    }

    /**
     * Get CSRF token from meta tag or global variable
     * @private
     */
    function getCsrfToken() {
        // Try from meta tag first
        const metaTag = document.querySelector('meta[name="csrfToken"]');
        if (metaTag) {
            return metaTag.getAttribute('content');
        }

        // Try from global variable
        if (window.CSRF_TOKEN) {
            return window.CSRF_TOKEN;
        }

        console.warn('CSRF token not found');
        return '';
    }

    /**
     * Handle response
     * @private
     */
    async function handleResponse(response) {
        const contentType = response.headers.get('content-type');

        // Handle CSV download
        if (contentType && contentType.includes('text/csv')) {
            return response;
        }

        // Handle JSON response
        if (contentType && contentType.includes('application/json')) {
            const data = await response.json();

            if (!response.ok) {
                const error = new Error(data.message || 'Request failed');
                error.response = response;
                error.data = data;
                throw error;
            }

            return data;
        }

        // Handle other response types
        const text = await response.text();

        if (!response.ok) {
            const error = new Error(text || 'Request failed');
            error.response = response;
            throw error;
        }

        return text;
    }

    /**
     * Handle error
     * @private
     */
    function handleError(error) {
        console.error('AJAX Error:', error);

        // Re-throw for caller to handle
        throw error;
    }

    // Public API
    return {
        get,
        post,
        postForm,
        download
    };
})();