<?php $this->assign('title', 'Edit Profile'); ?>

<script>
window.CSRF_TOKEN = <?= json_encode($this->request->getAttribute('csrfToken')) ?>;
window.verifyPasswordUrl = '<?= $this->Url->build(['controller' => 'Users', 'action' => 'verify-password']) ?>';
window.checkUsernameUrl = '<?= $this->Url->build(['controller' => 'Users', 'action' => 'checkUsername']) ?>';
window.checkUsernameProfileUrl = '<?= $this->Url->build(['controller' => 'Users', 'action' => 'checkUsernameForProfile']) ?>'; // ADD THIS LINE
window.editProfileUrl = '<?= $this->Url->build(['controller' => 'Users', 'action' => 'edit']) ?>';
window.checkEmailProfileUrl = '<?= $this->Url->build(['controller' => 'Users', 'action' => 'checkEmailForProfile']) ?>';
window.currentUsername = <?= json_encode($user->username) ?>;
window.currentEmail = <?= json_encode($user->email) ?>;
</script>

<div class="row">
    <!-- Profile Information Section -->
    <div class="col-md-6">
        <div class="panel panel-flat">
            <div class="panel-heading">
                <h6 class="panel-title">Profile Information</h6>
            </div>

            <div class="panel-body">
                <?= $this->Form->create($user, [
                    'type' => 'file',
                    'id' => 'profileForm',
                    'url' => ['action' => 'edit']
                ]) ?>

                <!-- Username -->
                <div class="form-group">
                    <?= $this->Form->control('username', [
                        'label' => 'Username',
                        'class' => 'form-control',
                        'required' => true,
                        'id' => 'username'
                    ]) ?>
                    <div id="usernameError" class="error-container"></div>
                </div>

                <!-- Email -->
                <div class="form-group">
                    <?= $this->Form->control('email', [
                        'class' => 'form-control',
                        'label' => 'Email Address',
                        'required' => true,
                        'id' => 'email'
                    ]) ?>
                    <div id="emailError" class="error-container"></div>
                </div>

                <!-- Phone Number -->
                <div class="form-group">
                    <?= $this->Form->control('phone_number', [
                        'class' => 'form-control',
                        'label' => 'Phone Number',
                        'required' => false,
                        'id' => 'phone_number'
                    ]) ?>
                    <div id="phoneError" class="error-container"></div>
                </div>

                <!-- Save Profile Button -->
                <div class="form-group">
                    <?= $this->Form->button(
                        'Update Profile',
                        ['class' => 'btn btn-primary', 'id' => 'saveProfileBtn']
                    ) ?>
                </div>

                <?= $this->Form->end() ?>
            </div>
        </div>
    </div>

    <!-- Change Password Section -->
    <div class="col-md-6">
        <div class="panel panel-flat">
            <div class="panel-heading">
                <h6 class="panel-title">Change Password</h6>
            </div>

            <div class="panel-body">
                <?= $this->Form->create(null, [
                    'id' => 'passwordForm',
                    'url' => ['action' => 'edit']
                ]) ?>

                <!-- Old Password -->
                <div class="form-group">
                    <?= $this->Form->control('old_password', [
                        'type' => 'password',
                        'label' => 'Current Password',
                        'class' => 'form-control',
                        'required' => true,
                        'placeholder' => 'Enter current password',
                        'id' => 'old-password'
                    ]) ?>
                    <div id="currentPasswordStatus" class="status-container"></div>
                </div>

                <!-- New Password -->
                <div class="form-group">
                    <?= $this->Form->control('new_password', [
                        'type' => 'password',
                        'label' => 'New Password',
                        'class' => 'form-control',
                        'required' => true,
                        'placeholder' => 'Enter new password',
                        'id' => 'new-password'
                    ]) ?>
                    <div id="newPasswordError" class="error-container"></div>
                    <small class="text-muted password-hint">Password must be at least 8 characters long with uppercase, lowercase, number & special character</small>
                </div>

                <!-- Confirm New Password -->
                <div class="form-group">
                    <?= $this->Form->control('confirm_password', [
                        'type' => 'password',
                        'label' => 'Confirm New Password',
                        'class' => 'form-control',
                        'required' => true,
                        'placeholder' => 'Re-enter new password',
                        'id' => 'confirm-password'
                    ]) ?>
                    <div id="confirmPasswordError" class="error-container"></div>
                </div>

                <!-- Hidden field to indicate password change -->
                <?= $this->Form->hidden('change_password', ['value' => 1]) ?>

                <!-- Change Password Button -->
                <div class="form-group">
                    <?= $this->Form->button(
                        'Change Password',
                        ['class' => 'btn btn-warning', 'id' => 'changePasswordBtn']
                    ) ?>
                </div>

                <?= $this->Form->end() ?>
            </div>
        </div>
    </div>
</div>

<style>
/* Validation styles - Only take space when content exists */
.error-border {
    border-color: #d9534f !important;
    box-shadow: inset 0 1px 1px rgba(0,0,0,.075), 0 0 6px #d9534f !important;
}

.success-border {
    border-color: #28a745 !important;
    box-shadow: inset 0 1px 1px rgba(0,0,0,.075), 0 0 6px #28a745 !important;
}

/* Error containers - No height when empty */
.error-container, .status-container {
    font-size: 12px;
    min-height: 0;
    line-height: 1.4;
    margin: 5px 0 0 0;
    padding: 0;
}

.error-container:empty, .status-container:empty {
    display: none;
}

.error-container {
    color: #d9534f;
}

.status-container {
    color: #666;
}

.spinner {
    animation: spin 1s linear infinite;
    display: inline-block;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Password hint styling */
.password-hint {
    display: block;
    margin-top: 5px;
    color: #999;
    font-size: 11px;
    line-height: 1.4;
}

/* Hide CakePHP default error messages */
.error-message {
    display: none !important;
}

/* Adjust form group spacing */
.form-group {
    margin-bottom: 20px;
}

.form-group:last-child {
    margin-bottom: 0;
}

/* Panel heading alignment */
.panel-heading {
    padding-left: 20px;
}

.panel-title {
    text-align: left;
}

/* Button alignment */
.btn {
    float: left;
}

/* Clear fix for button container */
.form-group::after {
    content: "";
    clear: both;
    display: table;
}
</style>

<?= $this->Html->script('profile-validation.js') ?>

<script>
$(document).ready(function() {
    
    // Profile Form Submission
    $('#profileForm').submit(function(e) {
        e.preventDefault();
        
        // Run validation first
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

        // Validate email - FIXED SECTION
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
            Notify.warning(errorMessages.join('<br>'), { multiline: true });
            return false;
        }
        
        $('#saveProfileBtn').prop('disabled', true).text('Saving...');
        
        var formData = new FormData(this);
        
        $.ajax({
            url: window.editProfileUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Notify.success(response.message);
                    // Update both currentUsername and currentEmail after successful save
                    window.currentUsername = $('#username').val();
                    window.currentEmail = $('#email').val();
                } else {
                    Notify.error(response.message || 'Failed to update profile');
                }
                $('#saveProfileBtn').prop('disabled', false).text('Update Profile');
            },
            error: function(xhr, status, error) {
                console.log('AJAX error:', xhr.responseText);
                Notify.error('Unable to save profile. Please check your connection.');
                $('#saveProfileBtn').prop('disabled', false).text('Update Profile');
            }
        });
        
        return false;
    });
    
    // Password Form Submission
    $('#passwordForm').submit(function(e) {
        e.preventDefault();
        
        // Run validation first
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
            // Password strength validation
            let passwordErrors = [];
            if (newPassword.length < 8) {
                passwordErrors.push('Minimum 8 characters');
            }
            if (!/[a-z]/.test(newPassword)) {
                passwordErrors.push('At least 1 lowercase letter');
            }
            if (!/[A-Z]/.test(newPassword)) {
                passwordErrors.push('At least 1 uppercase letter');
            }
            if (!/[0-9]/.test(newPassword)) {
                passwordErrors.push('At least 1 number');
            }
            if (!/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(newPassword)) {
                passwordErrors.push('At least 1 special character');
            }
            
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
            Notify.warning(errorMessages.join('<br>'), { multiline: true });
            return false;
        }
        
        $('#changePasswordBtn').prop('disabled', true).text('Changing Password...');
        
        var formData = new FormData(this);
        
        $.ajax({
            url: window.editProfileUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Notify.success(response.message);
                    $('#passwordForm')[0].reset();
                    $('#old-password, #new-password, #confirm-password').removeClass('success-border error-border');
                    $('#currentPasswordStatus, #newPasswordError, #confirmPasswordError').hide().empty();
                } else {
                    Notify.error(response.message || 'Failed to change password');
                }
                $('#changePasswordBtn').prop('disabled', false).text('Change Password');
            },
            error: function(xhr, status, error) {
                console.log('AJAX error:', xhr.responseText);
                Notify.error('Unable to change password. Please check your connection.');
                $('#changePasswordBtn').prop('disabled', false).text('Change Password');
            }
        });
        
        return false;
    });
    
});
</script>