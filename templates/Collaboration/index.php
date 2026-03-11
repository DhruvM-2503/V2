<?php $this->assign('title', 'Collaboration Hub'); ?>

<script>
window.CSRF_TOKEN = <?= json_encode($this->request->getAttribute('csrfToken')) ?>;
window.COLLABORATION_URLS = {
    invite: '<?= $this->Url->build(['action' => 'invite']) ?>',
    acceptInvitation: '<?= $this->Url->build(['action' => 'acceptInvitation']) ?>/',
    declineInvitation: '<?= $this->Url->build(['action' => 'declineInvitation']) ?>/',
    cancelInvitation: '<?= $this->Url->build(['action' => 'cancelInvitation']) ?>/',
    removeMember: '<?= $this->Url->build(['action' => 'removeMember']) ?>/',
    leave: '<?= $this->Url->build(['action' => 'leave']) ?>/',
    index: '<?= $this->Url->build(['action' => 'index']) ?>'
};
</script>

<!-- Pending Invitations Alert -->
<?php if (!empty($receivedInvitations) || !empty($sentInvitations)): ?>
<div class="alert alert-warning alert-styled-left alert-arrow-left alert-component mb-20">
    <button type="button" class="close" data-dismiss="alert"><span>×</span></button>
    <h6 class="alert-heading text-semibold">Pending Invitations</h6>
    <?php if (!empty($receivedInvitations)): ?>
        <p><i class="icon-envelop"></i> You have <?= count($receivedInvitations) ?> pending invitation(s) waiting for your response.</p>
    <?php endif; ?>
    <?php if (!empty($sentInvitations)): ?>
        <p><i class="icon-envelop2"></i> You have <?= count($sentInvitations) ?> pending invitation(s) waiting for others to respond.</p>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="row">
    <!-- Left Column - My Cashbooks (as Owner) -->
    <div class="col-md-6">
        <div class="panel panel-flat">
            <div class="panel-heading">
                <h5 class="panel-title">
                    <i class="icon-star-full2 text-warning position-left"></i> 
                    My Cashbooks (Owner)
                </h5>
                <div class="heading-elements">
                    <span class="badge badge-primary"><?= count($myCashbooks) ?></span>
                </div>
            </div>

            <div class="panel-body">
                <?php if (!empty($myCashbooks)): ?>
                    <?php foreach ($myCashbooks as $cashbook): ?>
                        <div class="panel panel-default mb-15">
                            <div class="panel-heading" style="background-color: #f5f5f5;">
                                <h6 class="panel-title">
                                    <i class="icon-file-text2 text-primary-400"></i>
                                    <strong><?= h($cashbook->name) ?></strong>
                                </h6>
                                <div class="heading-elements">
                                    <button type="button" class="btn btn-primary btn-sm" 
                                            onclick="$('#invite-modal-<?= $cashbook->id ?>').modal('show')">
                                        <i class="icon-user-plus"></i> Invite
                                    </button>
                                </div>
                            </div>

                            <div class="panel-body">
                                <!-- Members List -->
                                <h6 class="text-semibold">Members:</h6>
                                <?php 
                                $members = $cashbookMembers[$cashbook->id] ?? [];
                                if (!empty($members)): 
                                ?>
                                    <ul class="media-list">
                                        <?php foreach ($members as $member): ?>
                                            <li class="media">
                                                <div class="media-left">
                                                    <i class="icon-user icon-1x text-muted"></i>
                                                </div>
                                                <div class="media-body">
                                                    <div class="media-heading text-semibold">
                                                        <?= h($member->user->username ?? $member->user->email) ?>
                                                    </div>
                                                    <span class="text-muted"><?= h($member->user->email) ?></span>
                                                    <span class="label bg-slate-400 ml-10">
                                                        <?= h($member->cashbook_role->role_name ?? 'Member') ?>
                                                    </span>
                                                </div>
                                                <div class="media-right">
                                                    <button type="button" class="btn btn-danger btn-xs remove-member-btn" 
                                                            data-member-id="<?= $member->id ?>"
                                                            data-member-name="<?= h($member->user->username ?? $member->user->email) ?>"
                                                            data-cashbook-name="<?= h($cashbook->name) ?>">
                                                        <i class="icon-user-minus"></i>
                                                    </button>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p class="text-muted">No members yet. Invite someone to collaborate!</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Invite Modal for this Cashbook -->
                        <div id="invite-modal-<?= $cashbook->id ?>" class="modal fade">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <?= $this->Form->create(null, ['url' => ['action' => 'invite']]) ?>
                                    <div class="modal-header">
                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                        <h5 class="modal-title">
                                            <i class="icon-user-plus"></i> 
                                            Invite Member to: <?= h($cashbook->name) ?>
                                        </h5>
                                    </div>

                                    <div class="modal-body">
                                        <?= $this->Form->hidden('cashbook_id', ['value' => $cashbook->id]) ?>
                                        
                                        <div class="form-group">
                                            <label class="control-label">Select User:</label>
                                            <?= $this->Form->select('user_id', $allUsers, [
                                                'class' => 'form-control select-search',
                                                'empty' => '-- Select User --',
                                                'required' => true
                                            ]) ?>
                                        </div>

                                        <div class="alert alert-info">
                                            <i class="icon-info22"></i>
                                            Invited users will automatically receive the default <strong>Member</strong> role permissions.
                                        </div>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-default" data-dismiss="modal">
                                            <i class="icon-cross"></i> Cancel
                                        </button>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="icon-paperplane"></i> Send Invitation
                                        </button>
                                    </div>
                                    <?= $this->Form->end() ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info text-center">
                        <i class="icon-info22"></i> You haven't created any cashbooks yet.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right Column - Shared With Me (as Member) -->
    <div class="col-md-6">
        <div class="panel panel-flat">
            <div class="panel-heading">
                <h5 class="panel-title">
                    <i class="icon-folder-open2 text-success position-left"></i> 
                    Shared With Me (Member)
                </h5>
                <div class="heading-elements">
                    <span class="badge badge-success"><?= count($sharedCashbooks) ?></span>
                </div>
            </div>

            <div class="panel-body">
                <?php if (!empty($sharedCashbooks)): ?>
                    <?php foreach ($sharedCashbooks as $cashbook): ?>
                        <div class="panel panel-default mb-15">
                            <div class="panel-heading" style="background-color: #f5f5f5;">
                                <h6 class="panel-title">
                                    <i class="icon-file-text2 text-success-400"></i>
                                    <strong><?= h($cashbook->name) ?></strong>
                                </h6>
                                <div class="heading-elements">
                                    <span class="label bg-slate-400">Member</span>
                                </div>
                            </div>

                            <div class="panel-body">
                                <ul class="list-inline list-inline-separate text-muted mb-10">
                                    <li>
                                        <i class="icon-user"></i> Owner: 
                                        <strong><?= h($cashbook->user->username ?? 'Unknown') ?></strong>
                                    </li>
                                    <li>
                                        <i class="icon-users"></i> 
                                        <?= $cashbook->member_count ?? 1 ?> members
                                    </li>
                                </ul>

                                <div class="text-right">
                                    <a href="<?= $this->Url->build(['controller' => 'Transactions', 'action' => 'index', '?' => ['cashbook_id' => $cashbook->id]]) ?>" 
                                       class="btn btn-primary btn-sm">
                                        <i class="icon-folder-open"></i> Open Cashbook
                                    </a>
                                    <button type="button" class="btn btn-danger btn-sm leave-cashbook-btn" 
                                            data-cashbook-id="<?= $cashbook->id ?>" 
                                            data-cashbook-name="<?= h($cashbook->name) ?>">
                                        <i class="icon-exit"></i> Leave
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info text-center">
                        <i class="icon-info22"></i> No cashbooks have been shared with you yet.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Invitations Section (Pending Only) -->
<?php if (!empty($receivedInvitations) || !empty($sentInvitations)): ?>
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-flat">
            <div class="panel-heading">
                <h5 class="panel-title">
                    <i class="icon-envelop3 text-warning position-left"></i>
                    Pending Invitations
                </h5>
            </div>

            <div class="panel-body">
                <div class="row">
                    <!-- Received Invitations -->
                    <?php if (!empty($receivedInvitations)): ?>
                        <div class="col-md-6">
                            <h6 class="text-semibold mb-20">
                                <i class="icon-download text-warning"></i> 
                                Received (<?= count($receivedInvitations) ?>)
                            </h6>
                            <?php foreach ($receivedInvitations as $invitation): ?>
                                <div class="panel panel-body border-top-warning mb-10">
                                    <div class="media">
                                        <div class="media-left">
                                            <i class="icon-envelop text-warning icon-2x"></i>
                                        </div>
                                        <div class="media-body">
                                            <h6 class="media-heading">
                                                <strong><?= h($invitation->cashbook->name) ?></strong>
                                            </h6>
                                            <ul class="list-inline list-inline-separate text-muted">
                                                <li>From: <?= h($invitation->invited_by_user->username ?? $invitation->invited_by_user->email) ?></li>
                                                <li><?= $invitation->invited_at->format('d M Y') ?></li>
                                            </ul>
                                            <div class="mt-10">
                                                <a href="<?= $this->Url->build(['action' => 'acceptInvitation', $invitation->id]) ?>" 
                                                   class="btn btn-success btn-xs accept-invitation"
                                                   data-invitation-id="<?= $invitation->id ?>">
                                                    <i class="icon-checkmark"></i> Accept
                                                </a>
                                                <a href="<?= $this->Url->build(['action' => 'declineInvitation', $invitation->id]) ?>" 
                                                   class="btn btn-danger btn-xs decline-invitation"
                                                   data-invitation-id="<?= $invitation->id ?>"
                                                   onclick="return confirm('Decline this invitation?');">
                                                    <i class="icon-cross"></i> Decline
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Sent Invitations -->
                    <?php if (!empty($sentInvitations)): ?>
                        <div class="col-md-6">
                            <h6 class="text-semibold mb-20">
                                <i class="icon-upload text-info"></i> 
                                Sent (<?= count($sentInvitations) ?>)
                            </h6>
                            <?php foreach ($sentInvitations as $invitation): ?>
                                <div class="panel panel-body border-top-info mb-10">
                                    <div class="media">
                                        <div class="media-left">
                                            <i class="icon-envelop2 text-info icon-2x"></i>
                                        </div>
                                        <div class="media-body">
                                            <h6 class="media-heading">
                                                <strong><?= h($invitation->cashbook->name) ?></strong>
                                            </h6>
                                            <ul class="list-inline list-inline-separate text-muted">
                                                <li>To: <?= h($invitation->user->username ?? $invitation->user->email) ?></li>
                                                <li><?= $invitation->invited_at->format('d M Y') ?></li>
                                            </ul>
                                            <div class="mt-10">
                                                <a href="<?= $this->Url->build(['action' => 'cancelInvitation', $invitation->id]) ?>" 
                                                   class="btn btn-danger btn-xs cancel-invitation"
                                                   data-invitation-id="<?= $invitation->id ?>"
                                                   onclick="return confirm('Cancel this invitation?');">
                                                    <i class="icon-cross"></i> Cancel
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
$(document).ready(function() {
    // Initialize select2 for user search in modals
    $('.select-search').select2({
        placeholder: 'Search for a user...',
        width: '100%'
    });

    // Remove member
    $('.remove-member-btn').on('click', function() {
        var memberId = $(this).data('member-id');
        var memberName = $(this).data('member-name');
        var cashbookName = $(this).data('cashbook-name');
        
        if (confirm('Remove "' + memberName + '" from "' + cashbookName + '"?')) {
            window.location.href = window.COLLABORATION_URLS.removeMember + memberId;
        }
    });

    // Leave cashbook
    $('.leave-cashbook-btn').on('click', function() {
        var cashbookId = $(this).data('cashbook-id');
        var cashbookName = $(this).data('cashbook-name');
        
        if (confirm('Are you sure you want to leave "' + cashbookName + '"?')) {
            window.location.href = window.COLLABORATION_URLS.leave + cashbookId;
        }
    });
    
    // Optional: AJAX version for accept/decline to avoid page reload
    $('.accept-invitation').on('click', function(e) {
        e.preventDefault();
        var invitationId = $(this).data('invitation-id');
        window.location.href = window.COLLABORATION_URLS.acceptInvitation + invitationId;
    });
    
    $('.decline-invitation').on('click', function(e) {
        e.preventDefault();
        if (confirm('Decline this invitation?')) {
            var invitationId = $(this).data('invitation-id');
            window.location.href = window.COLLABORATION_URLS.declineInvitation + invitationId;
        }
    });
    
    $('.cancel-invitation').on('click', function(e) {
        e.preventDefault();
        if (confirm('Cancel this invitation?')) {
            var invitationId = $(this).data('invitation-id');
            window.location.href = window.COLLABORATION_URLS.cancelInvitation + invitationId;
        }
    });
});
</script>

<style>
.mb-20 { margin-bottom: 20px; }
.mb-15 { margin-bottom: 15px; }
.mb-10 { margin-bottom: 10px; }
.mt-10 { margin-top: 10px; }
.ml-10 { margin-left: 10px; }
.bg-slate-400 {
    background-color: #6c7a89;
    color: white;
    padding: 3px 8px;
    border-radius: 3px;
    font-size: 11px;
}
.select2-container--default .select2-selection--single {
    height: 34px;
    border: 1px solid #ddd;
}

.select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height: 18px;
}
</style>

<!-- <?= $this->Html->css('select2.min.css') ?> -->
<?= $this->Html->script('select2.min.js') ?>