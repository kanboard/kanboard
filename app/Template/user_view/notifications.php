<div class="page-header">
    <h2><?= t('Notifications') ?></h2>
</div>

<form method="post" action="<?= $this->url->href('UserViewController', 'notifications', array('user_id' => $user['id'])) ?>" autocomplete="off">
    <?= $this->form->csrf() ?>

    <h4><?= t('Notification methods:') ?></h4>
    <?= $this->form->checkboxes('notification_types', $types, $notifications) ?>
    <?php if (isset($types[\Kanboard\Notification\MailDigestNotification::TYPE], $digest_delay)): ?>
        <p class="form-help"><?= t('Email (grouped per task): the notifications of a task are sent together in one email, at most %d minute(s) after the first one. Mentions, closing and reopening a task are sent at once. If both email methods are selected, only the grouped one is used.', max(1, (int) ceil($digest_delay / 60))) ?></p>
    <?php endif ?>

    <hr>
    <h4><?= t('I want to receive notifications for:') ?></h4>
    <?= $this->form->radios('notifications_filter', $filters, $notifications) ?>

    <hr>
    <?php if (! empty($projects)): ?>
        <h4><?= t('I only want to receive notifications for these projects:') ?></h4>
        <?= $this->form->checkboxes('notification_projects', $projects, $notifications) ?>
    <?php endif ?>

    <?= $this->modal->submitButtons() ?>
</form>
