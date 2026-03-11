<?php $this->assign('title', 'Reset Password'); ?>
<div class="page-container">

    <!-- Page content -->
    <div class="page-content">

        <!-- Main content -->
        <div class="content-wrapper">

            <!-- Content area -->
            <div class="content">

                <!-- jGrowl notification -->
                <?php if (!empty($notification)) : ?>
                    <script>
                        $(function () {
                            <?php if ($notification['type'] === 'success'): ?>
                                Notify.success("<?= addslashes(h($notification['message'])) ?>", 4000);
                            <?php else: ?>
                                Notify.error("<?= addslashes(h($notification['message'])) ?>", 4000);
                            <?php endif; ?>
                        });
                    </script>
                <?php endif; ?>

                <!-- Reset password form -->
                <?= $this->Form->create($user, ['class' => 'login-form']) ?>
                    <div class="panel panel-body login-form">
                        <div class="text-center">
                            <div class="icon-object border-info text-info">
                                <i class="icon-lock2"></i>
                            </div>
                            <h5 class="content-group">
                                Reset Password
                                <small class="display-block">Enter your new password</small>
                            </h5>
                        </div>

                        <div class="form-group has-feedback">
                            <?= $this->Form->control('password', [
                                'type' => 'password',
                                'class' => 'form-control',
                                'placeholder' => 'New Password',
                                'label' => false,
                                'required' => true,
                                'id' => 'password'
                            ]) ?>
                            <div class="form-control-feedback">
                                <i class="icon-key text-muted"></i>
                            </div>
                            <span id="password-error" class="text-danger small"></span>
                        </div>

                        <div class="form-group has-feedback">
                            <?= $this->Form->control('confirm_password', [
                                'type' => 'password',
                                'class' => 'form-control',
                                'placeholder' => 'Confirm Password',
                                'label' => false,
                                'required' => true,
                                'id' => 'confirm_password'
                            ]) ?>
                            <div class="form-control-feedback">
                                <i class="icon-key text-muted"></i>
                            </div>
                            <span id="confirm-password-error" class="text-danger small"></span>
                        </div>
                        
                        <?= $this->Form->button(
                            'Reset Password <i class="icon-arrow-right14 position-right"></i>',
                            ['class' => 'btn bg-blue btn-block', 'escapeTitle' => false]
                        ) ?>
                    </div>
                <?= $this->Form->end() ?>
                <!-- /Reset password form -->

            </div>
            <!-- /content area -->

        </div>
        <!-- /main content -->

    </div>
    <!-- /page content -->

</div>
