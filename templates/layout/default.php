<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $this->fetch('title') ?> | <?= $systemName ?></title>
<?= $this->Html->meta('csrf-token', $this->request->getAttribute('csrfToken')) ?>
<!-- Fonts -->
<link href="https://fonts.googleapis.com/css?family=Roboto:400,300,100,500,700,900" rel="stylesheet">

<style>
.table-responsive {
    overflow-x: auto;
}

.panel-body {
    overflow: hidden;
}

.icons-list .dropdown-menu {
    z-index: 1050;
}

</style>
<!-- CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<?= $this->Html->css([
    'bootstrap.css',
    'core.css',
	'switchery.min.css',
    'components.css',
    'colors.css',
    'icons/icomoon/styles.css',
	'table-pagination.css',
	'general.css',
]) ?>


<!-- JS -->
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<?= $this->Html->script('jquery.min.js') ?>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<?= $this->Html->script('select2.min.js') ?>
<?= $this->Html->script('jgrowl.min.js') ?>
<?= $this->Html->script('bootstrap.min.js') ?>
<?= $this->Html->script('plugins/forms/styling/uniform.min.js') ?>
<?= $this->Html->script('app.js') ?>
<?= $this->Html->script('moment.min.js') ?>
<?= $this->Html->script('switchery.min.js') ?>

</head>

<body>
	<!-- Main navbar -->
	<div class="navbar navbar-inverse">
		<div class="navbar-header">
			<a class="navbar-brand" href="<?= $this->Url->build('/') ?>">
				<img src="" alt="">
			</a>		

			<ul class="nav navbar-nav visible-xs-block">
				<li><a data-toggle="collapse" data-target="#navbar-mobile"><i class="icon-tree5"></i></a></li>
				<li><a class="sidebar-mobile-main-toggle"><i class="icon-paragraph-justify3"></i></a></li>
			</ul>
		</div>

		<div class="navbar-collapse collapse" id="navbar-mobile">
			<ul class="nav navbar-nav">
				<li><a class="sidebar-control sidebar-main-toggle hidden-xs"><i class="icon-paragraph-justify3"></i></a>
				</li>
			</ul>

			<ul class="nav navbar-nav navbar-right">
				<li class="dropdown dropdown-user">
					<a class="dropdown-toggle" data-toggle="dropdown">
						<img src="" alt="">
						<?php if (!empty($authUser)): ?>
							<span><?= h($authUser->username) ?></span>
						<?php endif; ?>

						<i class="caret"></i>
					</a>

					<ul class="dropdown-menu dropdown-menu-right">
						<li> <?= $this->Html->link(
							'<i class="icon-user-plus"></i> My Profile',
							['prefix' => false, 'controller' => 'Users', 'action' => 'edit'],
							['escape' => false]
						) ?></li>
						<li><?= $this->Html->link(
							'<i class="icon-switch2"></i> Logout',
							['prefix' => false, 'controller' => 'Users', 'action' => 'logout'],
							['escape' => false]
						) ?></li>
					</ul>
				</li>
			</ul>
		</div>
	</div>
	<!-- /main navbar -->


	<!-- Page container -->
	<div class="page-container">

		<!-- Page content -->
		<div class="page-content">

			<!-- Main sidebar -->
			<div class="sidebar sidebar-main">
				<div class="sidebar-content">

					<!-- User menu -->
					<div class="sidebar-user">
				<div class="category-content">
					<div class="media">

						<a href="#" class="media-left">
							<?= $this->Html->image('user.jpg', [
								'class' => 'img-circle img-sm',
								'alt' => 'User'
							]) ?>
						</a>

						<div class="media-body media-middle">
							<?php if (!empty($authUser)): ?>
								<span class="media-heading text-semibold">
									<?= h($authUser->username) ?>
								</span>
							<?php endif; ?>
						</div>

					</div>
				</div>
			</div>
					<!-- Main navigation -->
					<div class="sidebar-category sidebar-category-visible">
						<div class="category-content no-padding">
							<ul class="navigation navigation-main navigation-accordion">
								<!-- Main -->
								<li class="navigation-header"><span>Main</span> <i class="icon-menu" title="Main pages"></i></li>
									<li>
										<a href="#"><i class="icon-book3"></i> <span>My Cashbooks</span></a>
										<ul>
											<?php if (!empty($cashbookMenuItems)): ?>
												<?php foreach ($cashbookMenuItems as $encodedId => $name): ?>
													<li>
														<?= $this->Html->link(
															'<i class="icon-file-text2"></i> ' . h($name),
															['prefix' => false, 'controller' => 'Transactions', 'action' => 'index', '?' => ['cashbook_id' => $encodedId]],
															['escape' => false]
														) ?>
													</li>
												<?php endforeach; ?>
											<?php else: ?>
												<li>
													<?= $this->Html->link(
														'<i class="icon-grid6"></i> View All Cashbooks',
														['prefix' => false, 'controller' => 'Transactions', 'action' => 'index'],
														['escape' => false]
													) ?>
												</li>
											<?php endif; ?>
										</ul>
									</li>
								<li>
									<?= $this->Html->link(
										'<i class="icon-archive"></i> <span>Archived Books</span>',
										['prefix' => false, 'controller' => 'Cashbooks', 'action' => 'archived'],
										['escape' => false]
									) ?>
								</li>
								<li>
                                    <?= $this->Html->link(
												'<i class="icon-stats-growth"></i> <span>Stats & Reports</span>',
												['prefix' => false, 'controller' => 'Statistics', 'action' => 'index'],
												['escape' => false]
											) ?>
								</li>
								<li>
                                    <a href="#"><i class=" icon-cog7"></i> <span>Settings</span></a>
									<ul>
										<li>
											<?= $this->Html->link(
												'<i class="icon-inbox-alt"></i> Data Backup & Restore',
												['prefix' => false, 'controller' => 'Settings', 'action' => 'index'],
												['escape' => false]
											) ?>
										</li>
										
									</ul>
								</li>
								<li>
									<?php
									$invitationBadge = '';
									if (isset($unreadNotificationCount) && $unreadNotificationCount > 0) {
										$invitationBadge = '<span class="badge badge-danger">' . $unreadNotificationCount . '</span>';
									}
									?>
									<?= $this->Html->link(
										'<i class="icon-collaboration"></i> Collaboration Hub ' . $invitationBadge,
										['prefix' => false, 'controller' => 'Collaboration', 'action' => 'index'],
										['escape' => false]
									) ?>
								</li>
								<?php if($isAdmin): ?>
								<li>
									<a href="#"><i class="icon-user-tie"></i> <span>Admin</span></a>
									<ul>
										<li>
											<?= $this->Html->link(
												'<i class="icon-users"></i> Dashboard',
												['prefix' => 'Admin', 'controller' => 'Dashboard', 'action' => 'index'],
												['escape' => false]
											) ?>
										</li>
										<li>
											<?= $this->Html->link(
												'<i class="icon-users"></i> Users',
												['prefix' => 'Admin', 'controller' => 'Users', 'action' => 'index'],
												['escape' => false]
											) ?>
										</li>
										<li>
											<?= $this->Html->link(
												'<i class="icon-file-download2"></i> Reports',
												['prefix' => 'Admin', 'controller' => 'Reports', 'action' => 'index'],
												['escape' => false]
											) ?>
										</li>
									</ul>
								</li>
								<?php endif; ?>
								<!-- /main -->
							</ul>
						</div>
					</div>
					<!-- /main navigation -->
				</div>
			</div>
			<!-- /main sidebar -->
			<!-- Main content -->
			<div class="content-wrapper">
				<!-- Content area -->
				<div class="content">
					<?= $this->Flash->render() ?>
                    <?= $this->fetch('content') ?>

					<!-- Footer -->
				<div class="footer text-muted" style="padding: 10px 20px; border-top: 1px solid #ddd; text-align: center;">
					&copy; 2026 <a href="#">Cashbook</a> by <a href="https://www.queueloopsolutions.com" target="_blank">Queueloop</a>
				</div>
				<!-- /content area -->
			</div>
			<!-- /main content -->

		</div>
		<!-- /page content -->

	</div>
	<!-- /page container -->

<!-- <script>
document.addEventListener('DOMContentLoaded', function () {
    flatpickr('.js-datetime-picker', {
        enableTime: true,           
        dateFormat: 'Y-m-d H:i',  
        time_24hr: true,            
        maxDate: 'today',          
        allowInput: true,          
        disableMobile: true,       
        position: 'auto',
        defaultDate: new Date()    
    });
});
</script> -->
<?= $this->Html->script('sidebarActive.js') ?>
<?= $this->Html->script('ajaxHelper.js') ?>
<?= $this->Html->script('notificationHelper.js') ?>
<?= $this->Html->script('modalManager.js') ?>

</body>

</html>