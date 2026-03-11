<?php $this->assign('title', 'Signup'); ?>
<script>
window.CSRF_TOKEN = <?= json_encode($this->request->getAttribute('csrfToken')) ?>;
window.checkUsernameUrl = '<?= $this->Url->build(['controller' => 'Users', 'action' => 'check-username']) ?>';
window.signupUrl = '<?= $this->Url->build(['controller' => 'Users', 'action' => 'signup']) ?>';
window.loginUrl = '<?= $this->Url->build(['controller' => 'Users', 'action' => 'login']) ?>';
</script>

<div class="page-container">
    <div class="page-content">
        <div class="content-wrapper">
            <div class="content">

                <?= $this->Form->create($user, [
                    'class' => 'panel panel-body login-form',
                    'id' => 'signupForm',
                    'url' => ['action' => 'signup']
                ]) ?>

                <!-- Header -->
                <div class="text-center">
                    <div class="icon-object border-success text-success">
                        <i class="icon-plus3"></i>
                    </div>
                    <h5 class="content-group">
                        Create account
                        <small class="display-block">All fields are required</small>
                    </h5>
                </div>

                <!-- Credentials -->
                <div class="content-divider text-muted form-group"><span>Your credentials</span></div>

                <!-- Name -->
                <div class="form-group has-feedback has-feedback-left">
                    <?= $this->Form->control('username', [
                        'class' => 'form-control',
                        'placeholder' => 'Username',
                        'label' => false,
                        'id' => 'username',
                        'required' => true
                    ]) ?>
                    <div class="form-control-feedback"><i class="icon-user-check text-muted"></i></div>
                    <div class="help-block text-danger small" id="usernameError"></div>
                </div>

                <!-- Email -->
                <div class="form-group has-feedback has-feedback-left">
                    <?= $this->Form->control('email', [
                        'class' => 'form-control',
                        'placeholder' => 'Your email',
                        'label' => false,
                        'id' => 'email',
                        'required' => true
                    ]) ?>
                    <div class="form-control-feedback"><i class="icon-mention text-muted"></i></div>
                    <div class="help-block text-danger small" id="emailError"></div>
                </div>

                <!-- Password -->
                <div class="form-group has-feedback has-feedback-left">
                    <?= $this->Form->control('password', [
                        'class' => 'form-control',
                        'placeholder' => 'Password',
                        'type' => 'password',
                        'label' => false,
                        'id' => 'password',
                        'required' => true
                    ]) ?>
                    <div class="form-control-feedback"><i class="icon-user-lock text-muted"></i></div>
                    <div class="help-block text-danger small" id="passwordError"></div>
                    <small class="text-muted">Password must be at least 8 characters with uppercase, lowercase, number & special character</small>
                </div>

                <!-- Confirm Password -->
                <div class="form-group has-feedback has-feedback-left">
                    <?= $this->Form->control('confirm_password', [
                        'class' => 'form-control',
                        'placeholder' => 'Confirm Password',
                        'type' => 'password',
                        'label' => false,
                        'id' => 'confirm_password',
                        'required' => true
                    ]) ?>
                    <div class="form-control-feedback"><i class="icon-user-lock text-muted"></i></div>
                    <div class="help-block text-danger small" id="confirmPasswordError"></div>
                </div>

                <!-- Phone Number -->
                <div class="form-group has-feedback has-feedback-left">
                    <?= $this->Form->control('phone_number', [
                        'class' => 'form-control',
                        'placeholder' => '+91-123-456-7890',
                        'label' => false,
                        'id' => 'phone_number'
                    ]) ?>
                    <div class="form-control-feedback"><i class="icon-phone text-muted"></i></div>
                    <div class="help-block text-danger small" id="phoneError"></div>
                </div>

                <?= $this->Form->button(__('Register'), [
                    'class' => 'btn bg-teal btn-block btn-lg',
                    'id' => 'registerBtn'
                ]) ?>

                <div class="content-divider text-muted form-group mt-10"><span>Already registered?</span></div>

                <div class="text-center">
                    <p>
                        Already have an account?
                        <a href="<?= $this->Url->build(['action' => 'login']) ?>">Sign in here</a>
                    </p>
                </div>

                <?= $this->Form->end() ?>

            </div>
        </div>
    </div>
</div>

<!-- Include validation script -->
<?= $this->Html->script('signup-validation.js') ?>

<style>
/* Validation styles */
.error-border {
    border-color: #d9534f !important;
}

.help-block.text-danger {
    font-size: 12px;
    margin-top: 5px;
    min-height: 0;
}

.help-block.text-danger:empty {
    display: none;
}

.spinner {
    animation: spin 1s linear infinite;
    display: inline-block;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>