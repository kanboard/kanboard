<html>
<body>
<h2><?= $this->text->e($task['title']) ?> (#<?= $task['id'] ?>)</h2>

<p><?= t('%d updates on this task:', count($items)) ?></p>

<?php foreach ($items as $item): ?>
<hr/>
<h3><?= $this->text->e($item['date']) ?> &mdash; <?= $this->text->e($item['title']) ?></h3>
<?= $item['content'] ?>

<?php endforeach ?>

<?= $this->render('notification/footer', array('task' => $task)) ?>
</body>
</html>
