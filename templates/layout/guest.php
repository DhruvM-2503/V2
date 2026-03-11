<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $this->fetch('title') ?></title>

<!-- Fonts -->
<link href="https://fonts.googleapis.com/css?family=Roboto:400,300,100,500,700,900" rel="stylesheet">

<!-- CSS -->
<?= $this->Html->css([
    'bootstrap.css',
    'core.css',
    'components.css',
    'colors.css',
    'icons/icomoon/styles.css'
]) ?>

<!-- jGrowl CSS -->

<!-- JS -->
<?= $this->Html->script('jquery.min.js') ?>
<?= $this->Html->script('bootstrap.min.js') ?>
<?= $this->Html->script('plugins/forms/styling/uniform.min.js') ?>
<?= $this->Html->script('app.js') ?>
<?= $this->Html->script('reset-password.js') ?>
<?= $this->Html->script('jgrowl.min.js') ?>
<?= $this->Html->script('notificationHelper.js') ?>

<!-- jGrowl JS -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/jGrowl/1.4.8/jquery.jgrowl.min.css" rel="stylesheet">

</head>
<body class="login-container">

<!-- Main content -->
<?= $this->fetch('content') ?>

<!-- jGrowl Trigger -->
<?php
$flash = trim(strip_tags($this->Flash->render()));
?>

<script>
$(document).ready(function() {
    <?php if (!empty($notification)): ?>
        var type = '<?= $notification['type'] ?>';
        var msg = '<?= addslashes($notification['message']) ?>';
        if (type === 'success') {
            Notify.success(msg, 4000);
        } else {
            Notify.error(msg, 4000);
        }
    <?php endif; ?>
    <?php if (!empty($flash)): ?>
        Notify.error("<?= addslashes($flash) ?>", 4000);
    <?php endif; ?>
});
</script>

</body>
</html>
