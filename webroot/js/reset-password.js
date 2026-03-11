$(document).ready(function () {

    // Password validation
    $('#password').on('keyup', function () {
        let password = $(this).val();
        let errors = [];

        if (password.length < 8) {
            errors.push('Minimum 8 characters');
        }
        if (!/[A-Z]/.test(password)) {
            errors.push('At least 1 uppercase letter');
        }
        if (!/[0-9]/.test(password)) {
            errors.push('At least 1 number');
        }
        if (!/[!@#$%^&*]/.test(password)) {
            errors.push('At least 1 special character (!@#$%^&*)');
        }

        if (errors.length > 0) {
            $('#password-error').html(errors.join('<br>'));
        } else {
            $('#password-error').text('');
        }

        // Trigger confirm password validation on password change
        $('#confirm_password').trigger('keyup');
    });

    // Confirm password validation
    $('#confirm_password').on('keyup', function () {
        let confirmPassword = $(this).val();
        let password = $('#password').val();

        if (confirmPassword !== password) {
            $('#confirm-password-error').text('Passwords do not match');
        } else {
            $('#confirm-password-error').text('');
        }
    });

});
