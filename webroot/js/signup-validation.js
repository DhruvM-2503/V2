/**
 * Signup Page Validation
 * Handles real-time validation and form submission for user registration
 */

$(document).ready(function () {
    let usernameCheckTimeout;
    let isUsernameAvailable = false;
    let isUsernameChecking = false;

    // ========== USERNAME VALIDATION ==========
    $('#username').on('keyup', function () {
        let username = $(this).val();

        // Clear previous timeout
        clearTimeout(usernameCheckTimeout);

        // Basic length validation first
        if (username.length < 5) {
            $('#usernameError').text('Username must be at least 5 characters');
            $(this).addClass('error-border');
            isUsernameAvailable = false;
            isUsernameChecking = false;
            return;
        } else {
            $(this).removeClass('error-border');
        }

        // Show checking status
        $('#usernameError').html('<span style="color: #666;"><i class="icon-spinner2 spinner"></i> Checking availability...</span>');
        isUsernameChecking = true;

        // Debounce the AJAX call
        usernameCheckTimeout = setTimeout(function () {
            checkUsernameAvailability(username);
        }, 500);
    });

    // Username availability check function
    function checkUsernameAvailability(username) {
        $.ajax({
            url: window.checkUsernameUrl,
            type: 'POST',
            data: { username: username },
            dataType: 'json',
            headers: {
                'X-CSRF-Token': window.CSRF_TOKEN
            },
            success: function (response) {
                isUsernameChecking = false;
                if (response.available) {
                    $('#usernameError').text('');
                    $('#username').removeClass('error-border').addClass('success-border');
                    isUsernameAvailable = true;
                } else {
                    $('#usernameError').text('This username is already taken. Please choose another one.');
                    $('#username').removeClass('success-border').addClass('error-border');
                    isUsernameAvailable = false;
                }
            },
            error: function () {
                isUsernameChecking = false;
                $('#usernameError').text('Error checking username availability');
                $('#username').addClass('error-border');
                isUsernameAvailable = false;
            }
        });
    }

    // ========== EMAIL VALIDATION ==========
    $('#email').on('keyup', function () {
        let email = $(this).val();
        let emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (email.length > 0) {
            if (!emailPattern.test(email)) {
                $('#emailError').text('Enter a valid email address');
                $(this).addClass('error-border').removeClass('success-border');
            } else {
                $('#emailError').text('');
                $(this).removeClass('error-border').addClass('success-border');
            }
        } else {
            $('#emailError').text('');
            $(this).removeClass('error-border success-border');
        }
    });

    // ========== PASSWORD VALIDATION ==========
    $('#password').on('keyup', function () {
        let password = $(this).val();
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

        if (password.length > 0) {
            if (errors.length > 0) {
                $('#passwordError').html(errors.join('<br>'));
                $(this).addClass('error-border').removeClass('success-border');
            } else {
                $('#passwordError').text('');
                $(this).removeClass('error-border').addClass('success-border');
            }
        } else {
            $('#passwordError').text('');
            $(this).removeClass('error-border success-border');
        }
    });

    // ========== CONFIRM PASSWORD VALIDATION ==========
    $('#confirm_password').on('keyup', function () {
        let confirmPassword = $(this).val();
        let password = $('#password').val();

        if (confirmPassword.length > 0) {
            if (confirmPassword !== password) {
                $('#confirmPasswordError').text('Passwords do not match');
                $(this).addClass('error-border').removeClass('success-border');
            } else if (confirmPassword.length < 8) {
                $('#confirmPasswordError').text('Confirm password must be at least 8 characters');
                $(this).addClass('error-border').removeClass('success-border');
            } else {
                $('#confirmPasswordError').text('');
                $(this).removeClass('error-border').addClass('success-border');
            }
        } else {
            $('#confirmPasswordError').text('');
            $(this).removeClass('error-border success-border');
        }
    });

    // Also validate confirm password when password changes
    $('#password').on('keyup', function () {
        let password = $(this).val();
        let confirmPassword = $('#confirm_password').val();

        if (confirmPassword.length > 0) {
            if (confirmPassword !== password) {
                $('#confirmPasswordError').text('Passwords do not match');
                $('#confirm_password').addClass('error-border').removeClass('success-border');
            } else if (confirmPassword.length < 8) {
                $('#confirmPasswordError').text('Confirm password must be at least 8 characters');
                $('#confirm_password').addClass('error-border').removeClass('success-border');
            } else {
                $('#confirmPasswordError').text('');
                $('#confirm_password').removeClass('error-border').addClass('success-border');
            }
        }
    });

    // ========== PHONE VALIDATION ==========
    $('#phone_number').on('keyup', function () {
        let phone = $(this).val();
        let phonePattern = /^\+?[0-9]{10,15}$/;

        if (phone.length > 0) {
            if (!phonePattern.test(phone)) {
                $('#phoneError').text('Enter a valid phone number (10-15 digits, optional +)');
                $(this).addClass('error-border').removeClass('success-border');
            } else {
                $('#phoneError').text('');
                $(this).removeClass('error-border').addClass('success-border');
            }
        } else {
            $('#phoneError').text('');
            $(this).removeClass('error-border success-border');
        }
    });

    // ========== FORM SUBMISSION ==========
    $('#signupForm').on('submit', function (e) {
        e.preventDefault();

        let isValid = true;
        let errorMessages = [];

        // Validate username
        let username = $('#username').val();
        if (username.length < 5) {
            errorMessages.push('Username must be at least 5 characters');
            isValid = false;
        } else if (isUsernameChecking) {
            Notify.warning('Please wait for username availability check to complete');
            return false;
        } else if (!isUsernameAvailable) {
            errorMessages.push('Username is already taken or invalid');
            isValid = false;
        }

        // Validate email
        let email = $('#email').val();
        let emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailPattern.test(email)) {
            errorMessages.push('Enter a valid email address');
            isValid = false;
        }

        // Validate password
        let password = $('#password').val();
        let passwordErrors = [];
        if (password.length < 8) passwordErrors.push('Minimum 8 characters');
        if (!/[a-z]/.test(password)) passwordErrors.push('At least 1 lowercase letter');
        if (!/[A-Z]/.test(password)) passwordErrors.push('At least 1 uppercase letter');
        if (!/[0-9]/.test(password)) passwordErrors.push('At least 1 number');
        if (!/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password)) passwordErrors.push('At least 1 special character');

        if (passwordErrors.length > 0) {
            errorMessages.push('Password requirements: ' + passwordErrors.join(', '));
            isValid = false;
        }

        let confirmPassword = $('#confirm_password').val();
        if (confirmPassword !== password) {
            errorMessages.push('Passwords do not match');
            isValid = false;
        } else if (confirmPassword.length < 8) {
            errorMessages.push('Confirm password must be at least 8 characters');
            isValid = false;
        }

        // Validate phone
        let phone = $('#phone_number').val();
        if (phone.length > 0) {
            let phonePattern = /^\+?[0-9]{10,15}$/;
            if (!phonePattern.test(phone)) {
                errorMessages.push('Enter a valid phone number (10-15 digits, optional +)');
                isValid = false;
            }
        }

        // If validation fails, show errors and stop submission
        if (!isValid) {
            Notify.warning(errorMessages.join('<br>'), {
                multiline: true,
                timeout: 5000
            });
            return false;
        }

        // If validation passes, submit the form
        submitSignupForm();
    });

    // ========== AJAX FORM SUBMISSION ==========
    function submitSignupForm() {
        // Disable button and show loading
        $('#registerBtn').prop('disabled', true).text('Registering...');

        var formData = {
            username: $('#username').val(),
            email: $('#email').val(),
            password: $('#password').val(),
            confirm_password: $('#confirm_password').val(),
            phone_number: $('#phone_number').val()
        };

        $.ajax({
            url: window.signupUrl,
            type: 'POST',
            data: formData,
            dataType: 'json',
            headers: {
                'X-CSRF-Token': window.CSRF_TOKEN
            },
            success: function (response) {
                if (response.success) {
                    Notify.success(response.message || 'Registration successful! Redirecting to login...');
                    setTimeout(function () {
                        window.location.href = response.redirect || window.loginUrl || '/login';
                    }, 2000);
                } else {
                    Notify.error(response.message || 'Registration failed. Please try again.');
                    $('#registerBtn').prop('disabled', false).text('Register');

                    // If there are field-specific errors, highlight them
                    if (response.errors) {
                        highlightFieldErrors(response.errors);
                    }
                }
            },
            error: function (xhr) {
                let response = xhr.responseJSON;
                if (response && response.message) {
                    Notify.error(response.message);
                } else {
                    Notify.error('Unable to register. Please check your connection.');
                }
                $('#registerBtn').prop('disabled', false).text('Register');
            }
        });
    }

    // ========== HELPER FUNCTIONS ==========
    function highlightFieldErrors(errors) {
        // Clear previous error borders
        $('.form-control').removeClass('error-border');

        // Add error borders to fields with errors
        $.each(errors, function (field, messages) {
            $('#' + field).addClass('error-border');
            if (messages && messages.length > 0) {
                $('#' + field + 'Error').text(messages[0] || 'Invalid value');
            }
        });
    }

    // Clear validation styles on focus
    $('input').on('focus', function () {
        $(this).removeClass('error-border success-border');
    });

    // Add success class if field is valid on blur
    $('input').on('blur', function () {
        let fieldId = $(this).attr('id');
        let errorField = $('#' + fieldId + 'Error');

        if (errorField.text().trim() === '' && $(this).val().trim() !== '') {
            $(this).addClass('success-border');
        }
    });
});