<?php $this->assign('title', 'Login'); ?>

<div class="page-container">

    <!-- Page content -->
    <div class="page-content">

        <!-- Main content -->
        <div class="content-wrapper">

            <!-- Content area -->
            <div class="content">

                <!-- Simple login form -->
                <?= $this->Form->create(null, [
                    'url' => ['controller' => 'Users', 'action' => 'login'],
                    'class' => 'login-form'
                ]) ?>

                <div class="panel panel-body login-form">
                    <div class="text-center">
                        <div class="icon-object border-slate-300 text-slate-300">
                            <i class="icon-reading"></i>
                        </div>
                        <h5 class="content-group">
                            Just login
                            <small class="display-block">Enter your credentials below</small>
                        </h5>
                    </div>

                    <!-- Display account-level error if any (like inactive account) -->
                    <?php if (!empty($errors['account'])): ?>
                        <div class="alert alert-danger alert-styled-left alert-bordered">
                            <?= h($errors['account']) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Email -->
                    <div class="form-group has-feedback has-feedback-left <?= !empty($errors['email']) ? 'has-error' : '' ?>">
                        <?= $this->Form->control('email', [
                            'type' => 'email',
                            'class' => 'form-control',
                            'placeholder' => 'Email',
                            'label' => false,
                            'value' => $submittedEmail ?? '',
                            'error' => false // Disable automatic error display
                        ]) ?>
                        <div class="form-control-feedback">
                            <i class="icon-user text-muted"></i>
                        </div>
                        <?php if (!empty($errors['email'])): ?>
                            <span class="help-block text-danger">
                                <i class="icon-cancel-circle2"></i> <?= h($errors['email']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Password -->
                    <div class="form-group has-feedback has-feedback-left <?= !empty($errors['password']) ? 'has-error' : '' ?>">
                        <?= $this->Form->control('password', [
                            'type' => 'password',
                            'class' => 'form-control',
                            'placeholder' => 'Password',
                            'label' => false,
                            'error' => false // Disable automatic error display
                        ]) ?>
                        <div class="form-control-feedback">
                            <i class="icon-lock2 text-muted"></i>
                        </div>
                        <?php if (!empty($errors['password'])): ?>
                            <span class="help-block text-danger">
                                <i class="icon-cancel-circle2"></i> <?= h($errors['password']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Remember Me & Forgot -->
                    <div class="form-group login-options">
                        <div class="row">
                            <div class="col-sm-6">
                                <label class="checkbox-inline remember-me-label">
                                    <?= $this->Form->checkbox('remember_me', [
                                        'class' => 'styled remember-me-checkbox',
                                        'value' => 1
                                    ]) ?>
                                    <span class="remember-me-text">Remember me</span>
                                </label>
                            </div>

                            <div class="col-sm-6 text-right">
                                <a href="<?= $this->Url->build(['controller' => 'Users', 'action' => 'forgotPassword']) ?>">
                                    Forgot password?
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Submit -->
                    <div class="form-group">
                        <?= $this->Form->button('Sign in <i class="icon-circle-right2 position-right"></i>', [
                            'class' => 'btn btn-primary btn-block',
                            'escapeTitle' => false
                        ]) ?>
                    </div>

                    <div class="content-divider text-muted form-group">
                        <span>Don't have an account?</span>
                    </div>

                    <div class="form-group">
                        <a href="<?= $this->Url->build(['controller' => 'Users', 'action' => 'signup']) ?>"
                        class="btn bg-teal btn-block btn-lg">
                            Register
                        </a>
                    </div>
                </div>

                <?= $this->Form->end() ?>
                <!-- /simple login form -->

            </div>
            <!-- /content area -->

        </div>
        <!-- /main content -->

    </div>
    <!-- /page content -->

</div>

<style>
/* Remember Me styling */
.remember-me-label {
    display: flex;
    align-items: center;
    cursor: pointer;
    font-size: 13px;
    color: #555;
}

.remember-me-checkbox {
    margin: 0 !important;
}

.remember-me-text {
    margin-top: 1px;  /* subtle vertical alignment fix */
}

/* Error styling */
.has-error .form-control {
    border-color: #d84315;
    box-shadow: inset 0 1px 1px rgba(0,0,0,.075), 0 0 6px #d84315;
}

.help-block.text-danger {
    color: #d84315;
    font-size: 12px;
    margin-top: 5px;
    margin-bottom: 0;
    display: block;
}

.help-block.text-danger i {
    font-size: 12px;
    margin-right: 3px;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const rememberCheckbox = document.querySelector('.remember-me-checkbox');

    if (rememberCheckbox) {
        rememberCheckbox.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.checked = !this.checked; 
                this.form.submit(); 
            }
        });
    }
});
</script>