<?php $this->assign('title', 'Settings'); ?>

<div class="panel panel-flat">
    <!-- Panel Header -->
    <div class="panel-heading">
        <h5 class="panel-title">System Settings</h5>
    </div>

    <div class="panel-body">

        <?= $this->Flash->render() ?>

        <div class="row">
            <div class="col-md-12">
                <h6 class="text-semibold">
                    <i class="icon-database position-left"></i>
                    Backup & Restore
                </h6>
                <p class="text-muted">
                    Download a full backup of your cashbooks and restore them when needed.
                    Backup includes only your cashbooks, transactions, categories, and related data.
                </p>
                <hr>
            </div>
        </div>

        <div class="row">
            <!-- Download Backup -->
            <div class="col-md-6">
                <div class="panel panel-default panel-body">
                    <h6 class="no-margin-top text-semibold">
                        <i class="icon-download position-left"></i>
                        Download Backup
                    </h6>
                    <p class="text-muted">
                        Create and download a complete backup of your financial data.
                        Keep this file safe for recovery purposes.
                    </p>

                    <!-- Button to trigger modal -->
                    <button type="button" class="btn btn-success" data-toggle="modal" data-target="#downloadBackupModal">
                        <i class="icon-download"></i> Download Backup
                    </button>
                </div>
            </div>

            <!-- Restore Backup -->
            <div class="col-md-6">
                <div class="panel panel-default panel-body">
                    <h6 class="no-margin-top text-semibold">
                        <i class="icon-upload position-left"></i>
                        Restore Backup
                    </h6>
                    <p class="text-muted">
                        Restore your system using a previously downloaded backup file.
                        Only your data will be restored. Existing data may be replaced.
                    </p>

                    <!-- Button to trigger modal -->
                    <button type="button" class="btn btn-warning" data-toggle="modal" data-target="#restoreBackupModal">
                        <i class="icon-upload position-left"></i> Restore Backup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Panel Footer -->
    <div class="panel-footer text-center">
        <small class="text-muted">
            <?php if (!empty($lastBackup)) : ?>
                Last Backup:
                <?php if ($lastBackup->status === 'success') : ?>
                    <span class="text-success">
                        <i class="icon-checkmark-circle"></i> Successful
                    </span>
                <?php else : ?>
                    <span class="text-danger">
                        <i class="icon-cancel-circle2"></i> Failed
                    </span>
                <?php endif; ?>
                on <?= h($lastBackup->created->format('d M Y, h:i A')) ?>
            <?php else : ?>
                No backup has been taken yet.
            <?php endif; ?>
        </small>
    </div>
</div>

<!-- ========================= -->
<!-- Download Backup Modal -->
<!-- ========================= -->
<div class="modal fade" id="downloadBackupModal" tabindex="-1" role="dialog" aria-labelledby="downloadBackupLabel">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="downloadBackupLabel">Confirm Download</h4>
            </div>
            <div class="modal-body">
                This will download a backup of all your data. Make sure you save it safely. Do you want to continue?
            </div>
            <div class="modal-footer">
                <?= $this->Form->create(null, [
                    'url' => ['action' => 'downloadBackup'],
                    'type' => 'get',
                    'id' => 'downloadBackupForm'
                ]) ?>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <?= $this->Form->button('Download Backup', [
                        'class' => 'btn btn-success',
                        'id' => 'downloadBackupBtn'
                    ]) ?>
                <?= $this->Form->end() ?>
            </div>
        </div>
    </div>
</div>

<!-- ========================= -->
<!-- Restore Backup Modal -->
<!-- ========================= -->
<div class="modal fade" id="restoreBackupModal" tabindex="-1" role="dialog" aria-labelledby="restoreBackupLabel">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="restoreBackupLabel">Confirm Restore</h4>
            </div>
            <div class="modal-body">
                This will overwrite your current data. Make sure you have a backup. Do you want to continue?
            </div>
            <div class="modal-footer">
                <?= $this->Form->create(null, [
                    'url' => ['action' => 'restoreBackup'],
                    'type' => 'post',
                    'enctype' => 'multipart/form-data'
                ]) ?>

                    <!-- File input -->
                    <div class="form-group">
                        <input type="file" name="backup_file" class="form-control" required>
                        <small class="text-muted">Select your JSON backup file.</small>
                    </div>

                    <!-- Buttons -->
                    <div class="form-group" style="margin-top: 15px;">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <?= $this->Form->button('Restore Backup', ['class' => 'btn btn-warning']) ?>
                    </div>

                <?= $this->Form->end() ?>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    var session = <?= json_encode($this->getRequest()->getSession()->read()) ?>;

    if (session.jgrowl && session.jgrowl.success) {
        Notify.success(session.jgrowl.success, 4000);
        <?php $this->getRequest()->getSession()->delete('jgrowl.success'); ?>
    }

    if (session.jgrowl && session.jgrowl.error) {
        Notify.error(session.jgrowl.error, 4000);
        <?php $this->getRequest()->getSession()->delete('jgrowl.error'); ?>
    }
    
    $('#downloadBackupForm').on('submit', function(e) {
        $('#downloadBackupModal').modal('hide');
        
        Notify.info('Preparing backup file for download...', 3000);
        // Let the form submit naturally
        return true;
    });
});
</script>