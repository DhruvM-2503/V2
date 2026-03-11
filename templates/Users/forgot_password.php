<?php $this->assign('title', 'Forgot Password'); ?>
<div class="page-container">

    <!-- Page content -->
    <div class="page-content">

        <!-- Main content -->
        <div class="content-wrapper">

            <!-- Content area -->
            <div class="content">

                <!-- Flash / jGrowl notification -->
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

                <!-- Password recovery -->
                <?= $this->Form->create(null, ['class' => 'login-form']) ?>
                    <div class="panel panel-body login-form">
                        <div class="text-center">
                            <div class="icon-object border-warning text-warning">
                                <i class="icon-spinner11"></i>
                            </div>
                            <h5 class="content-group">
                                Password recovery 
                                <small class="display-block">We'll send you instructions in email</small>
                            </h5>
                        </div>

                        <div class="form-group has-feedback">
                            <?= $this->Form->control('email', [
                                'type' => 'email',
                                'class' => 'form-control',
                                'placeholder' => 'Your email',
                                'label' => false,
                                'required' => true
                            ]) ?>
                            <div class="form-control-feedback">
                                <i class="icon-mail5 text-muted"></i>
                            </div>
                        </div>

                        <?= $this->Form->button(
                            'Reset password <i class="icon-arrow-right14 position-right"></i>',
                            ['class' => 'btn bg-blue btn-block', 'escapeTitle' => false]
                        ) ?>
                    </div>
                <?= $this->Form->end() ?>
                <!-- /password recovery -->

            </div>
            <!-- /content area -->

        </div>
        <!-- /main content -->

    </div>
    <!-- /page content -->

</div>
