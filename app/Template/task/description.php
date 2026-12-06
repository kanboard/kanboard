<details class="accordion-section" <?= empty($task['description']) ? '' : 'open' ?>>
    <summary class="accordion-title"><?= t('Description') ?></summary>
    <div class="accordion-content">
        <article class="markdown">
            <?= $this->text->markdown($task['description'], isset($is_public) && $is_public, $task['project_id']) ?>
        </article>
    </div>
</details>
