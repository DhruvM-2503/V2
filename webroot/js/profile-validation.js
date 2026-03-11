/**
 * Profile Page Validation
 * Handles real-time validation for profile updates and password changes
 */

$(document).ready(function () {

    // ========== PASSWORD VALIDATION ==========

    // Password strength validation function
    function validatePasswordStrength(password) {
        let errors = [];

        if (password.length < 8) {
            errors.push('Minimum 8 characters');
        }
        if (!/[a-z]/.test(password)) {
            errors.push('At least 1 lowercase letter');
        }
        if (!/[A-Z]/.test(password)) {
            errors.push('At least 1 uppercase letter');
        }
        if (!/[0-9]/.test(password)) {
            errors.push('At least 1 number');
        }
        if (!/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password)) {
            errors.push('At least 1 special character');
        }

        return errors;
    }

    // New Password validation
    $('#new-password').on('keyup', function () {
        let password = $(this).val();
        let errors = validatePasswordStrength(password);
        let $errorContainer = $('#newPasswordError');

        if (password.length > 0) {
            if (errors.length > 0) {
                $errorContainer.html(errors.join('<br>')).show();
                $(this).addClass('error-border').removeClass('success-border');
            } else {
                $errorContainer.hide().empty();
                $(this).removeClass('error-border').addClass('success-border');
            }
        } else {
            $errorContainer.hide().empty();
            $(this).removeClass('error-border success-border');
        }

        // Trigger confirm password validation if it has value
        if ($('#confirm-password').val().length > 0) {
            $('#confirm-password').trigger('keyup');
        }
    });

    // Confirm Password validation (only shows when not matching)
    $('#confirm-password').on('keyup', function () {
        let newPassword = $('#new-password').val();
        let confirmPassword = $(this).val();
        let $errorContainer = $('#confirmPasswordError');

        // Only validate if user has started typing in confirm field
        if (confirmPassword.length > 0) {
            if (newPassword !== confirmPassword) {
                $errorContainer.text('Passwords do not match').show();
                $(this).addClass('error-border').removeClass('success-border');
            } else {
                // Also check if new password meets strength requirements
                let passwordErrors = validatePasswordStrength(newPassword);
                if (passwordErrors.length === 0) {
                    $errorContainer.hide().empty();
                    $(this).removeClass('error-border').addClass('success-border');
                } else {
                    // If new password isn't valid yet, don't show match error
                    $errorContainer.hide().empty();
                    $(this).removeClass('error-border success-border');
                }
            }
        } else {
            $errorContainer.hide().empty();
            $(this).removeClass('error-border success-border');
        }
    });

    // ========== CURRENT PASSWORD VALIDATION ==========

    let currentPasswordCheckTimeout;

    $('#old-password').on('keyup', function () {
        let currentPassword = $(this).val();
        let $statusContainer = $('#currentPasswordStatus');

        // Clear previous timeout
        clearTimeout(currentPasswordCheckTimeout);

        if (currentPassword.length > 0) {
            // Show checking indicator
            $statusContainer.html('<span><i class="icon-spinner2 spinner"></i> Checking...</span>').show();

            // Debounce the AJAX call
            currentPasswordCheckTimeout = setTimeout(function () {
                checkCurrentPassword(currentPassword);
            }, 500);
        } else {
            $statusContainer.hide().empty();
            $(this).removeClass('error-border success-border');
        }
    });

    // Function to check if current password is correct
    function checkCurrentPassword(password) {
        $.ajax({
            url: window.verifyPasswordUrl,
            type: 'POST',
            data: { password: password },
            dataType: 'json',
            headers: {
                'X-CSRF-Token': window.CSRF_TOKEN
            },
            success: function (response) {
                let $statusContainer = $('#currentPasswordStatus');
                let $input = $('#old-password');

                if (response.valid) {
                    $statusContainer.html('<span style="color: #28a745;"><i class="icon-checkmark-circle"></i> Password matched</span>').show();
                    $input.removeClass('error-border').addClass('success-border');
                } else {
                    $statusContainer.html('<span style="color: #dc3545;"><i class="icon-cancel-circle2"></i> Incorrect password</span>').show();
                    $input.removeClass('success-border').addClass('error-border');
                }
            },
            error: function () {
                $('#currentPasswordStatus').html('<span style="color: #dc3545;">Error verifying password</span>').show();
                $('#old-password').addClass('error-border');
            }
        });
    }

    // ========== PROFILE INFORMATION VALIDATION ==========

    // Username validation for profile (excludes current user)
    let usernameCheckTimeout;

    $('#username').on('keyup', function () {
        let username = $(this).val();
        let $errorContainer = $('#usernameError');
        let currentUsername = window.currentUsername;

        clearTimeout(usernameCheckTimeout);

        // Check minimum length
        if (username.length < 4) {
            $errorContainer.text('Username must be at least 4 characters').show();
            $(this).addClass('error-border').removeClass('success-border');
            return;
        }

        // If username hasn't changed, it's automatically valid
        if (username === currentUsername) {
            $errorContainer.hide().empty();
            $(this).removeClass('error-border').addClass('success-border');
            return;
        }

        // Show checking indicator
        $errorContainer.html('<span style="color: #666;"><i class="icon-spinner2 spinner"></i> Checking availability...</span>').show();

        // Check username availability using profile-specific URL
        usernameCheckTimeout = setTimeout(function () {
            checkUsernameForProfile(username);
        }, 500);
    });

    // Profile-specific username check function
    function checkUsernameForProfile(username) {
        $.ajax({
            url: window.checkUsernameProfileUrl,
            type: 'POST',
            data: { username: username },
            dataType: 'json',
            headers: {
                'X-CSRF-Token': window.CSRF_TOKEN
            },
            success: function (response) {
                let $errorContainer = $('#usernameError');
                let $input = $('#username');

                if (response.available) {
                    $errorContainer.hide().empty();
                    $input.removeClass('error-border').addClass('success-border');
                } else {
                    $errorContainer.text('This username is already taken by another user').show();
                    $input.removeClass('success-border').addClass('error-border');
                }
            },
            error: function () {
                $('#usernameError').text('Error checking username').show();
                $('#username').addClass('error-border');
            }
        });
    }

    // ========== EMAIL VALIDATION FOR PROFILE ==========

    let emailCheckTimeout;

    $('#email').on('keyup', function () {
        let email = $(this).val();
        let $errorContainer = $('#emailError');
        let currentEmail = window.currentEmail;
        let emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        clearTimeout(emailCheckTimeout);

        // Check email format
        if (email.length > 0) {
            if (!emailPattern.test(email)) {
                $errorContainer.text('Enter a valid email address').show();
                $(this).addClass('error-border').removeClass('success-border');
                return;
            }
        } else {
            $errorContainer.hide().empty();
            $(this).removeClass('error-border success-border');
            return;
        }

        // If email hasn't changed, it's automatically valid
        if (email === currentEmail) {
            $errorContainer.hide().empty();
            $(this).removeClass('error-border').addClass('success-border');
            return;
        }

        // Show checking indicator
        $errorContainer.html('<span style="color: #666;"><i class="icon-spinner2 spinner"></i> Checking availability...</span>').show();

        // Check email availability using profile-specific URL
        emailCheckTimeout = setTimeout(function () {
            checkEmailForProfile(email); // This calls the function above
        }, 500);
    });

    // Profile-specific email check function
    function checkEmailForProfile(email) {
        $.ajax({
            url: window.checkEmailProfileUrl,
            type: 'POST',
            data: { email: email },
            dataType: 'json',
            headers: {
                'X-CSRF-Token': window.CSRF_TOKEN
            },
            success: function (response) {
                let $errorContainer = $('#emailError');
                let $input = $('#email');

                if (response.available) {
                    $errorContainer.hide().empty();
                    $input.removeClass('error-border').addClass('success-border');
                } else {
                    $errorContainer.text('This email is already registered by another user').show();
                    $input.removeClass('success-border').addClass('error-border');
                }
            },
            error: function () {
                $('#emailError').text('Error checking email').show();
                $('#email').addClass('error-border');
            }
        });
    }

    // Phone validation
    $('#phone_number').on('keyup', function () {
        let phone = $(this).val();
        let phonePattern = /^\+?[0-9]{10,15}$/;
        let $errorContainer = $('#phoneError');

        if (phone.length > 0) {
            if (!phonePattern.test(phone)) {
                $errorContainer.text('Enter a valid phone number (10-15 digits, optional +)').show();
                $(this).addClass('error-border').removeClass('success-border');
            } else {
                $errorContainer.hide().empty();
                $(this).removeClass('error-border').addClass('success-border');
            }
        } else {
            $errorContainer.hide().empty();
            $(this).removeClass('error-border success-border');
        }
    });

    // ========== FORM SUBMISSION VALIDATION ==========

    // Profile form validation
    $('#profileForm').on('submit', function (e) {
        let isValid = true;
        let errorMessages = [];

        // Validate username
        let username = $('#username').val();
        let currentUsername = window.currentUsername;

        if (username.length < 4) {
            errorMessages.push('Username must be at least 4 characters');
            isValid = false;
        } else if (username !== currentUsername) {
            // Only check for "already taken" if username changed
            let errorText = $('#usernameError').text();
            if (errorText.includes('already taken by another user')) {
                errorMessages.push(errorText);
                isValid = false;
            }
        }

        // Validate email
        let email = $('#email').val();
        let currentEmail = window.currentEmail;
        let emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (!emailPattern.test(email)) {
            errorMessages.push('Enter a valid email address');
            isValid = false;
        } else if (email !== currentEmail) {
            // Only check for "already registered" if email changed
            let errorText = $('#emailError').text();
            if (errorText.includes('already registered by another user')) {
                errorMessages.push(errorText);
                isValid = false;
            }
        }

        // Validate phone (if not empty)
        let phone = $('#phone_number').val();
        if (phone.length > 0) {
            let phonePattern = /^\+?[0-9]{10,15}$/;
            if (!phonePattern.test(phone)) {
                errorMessages.push('Enter a valid phone number (10-15 digits, optional +)');
                isValid = false;
            }
        }

        if (!isValid) {
            e.preventDefault();
            if (typeof Notify !== 'undefined') {
                Notify.warning(errorMessages.join('<br>'), { multiline: true });
            } else {
                alert(errorMessages.join('\n'));
            }
        }
    });

    // Password form validation
    $('#passwordForm').on('submit', function (e) {
        let isValid = true;
        let errorMessages = [];

        // Check current password
        let oldPassword = $('#old-password').val();
        if (!oldPassword) {
            errorMessages.push('Current password is required');
            isValid = false;
        } else if ($('#currentPasswordStatus').text().includes('Incorrect')) {
            errorMessages.push('Current password is incorrect');
            isValid = false;
        }

        // Check new password
        let newPassword = $('#new-password').val();
        if (!newPassword) {
            errorMessages.push('New password is required');
            isValid = false;
        } else {
            let passwordErrors = validatePasswordStrength(newPassword);
            if (passwordErrors.length > 0) {
                errorMessages.push('Password must meet requirements: ' + passwordErrors.join(', '));
                isValid = false;
            }
        }

        // Check confirm password
        let confirmPassword = $('#confirm-password').val();
        if (!confirmPassword) {
            errorMessages.push('Please confirm your new password');
            isValid = false;
        } else if (newPassword !== confirmPassword) {
            errorMessages.push('Passwords do not match');
            isValid = false;
        }

        if (!isValid) {
            e.preventDefault();
            if (typeof Notify !== 'undefined') {
                Notify.warning(errorMessages.join('<br>'), { multiline: true });
            } else {
                alert(errorMessages.join('\n'));
            }
        }
    });

    // Clear validation styles on focus
    $('input').on('focus', function () {
        $(this).removeClass('error-border success-border');
    });
});