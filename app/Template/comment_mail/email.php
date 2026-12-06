<?= $this->text->markdown($email['comment'], true, $task['project_id']) ?>

<?= $this->render('notification/footer', array('task' => $task)) ?>
