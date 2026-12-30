<?php

namespace Kanboard\Model;

use Kanboard\Core\Base;

/**
 * Task Modification
 *
 * @package  Kanboard\Model
 * @author   Frederic Guillot
 */
class TaskModificationModel extends Base
{
    /**
     * Update a task
     *
     * @access public
     * @param  boolean   $fire_events
     * @return boolean
     */
    public function update(array $values, $fire_events = true)
    {
        $task = $this->taskFinderModel->getById($values['id']);

        if (empty($task)) {
            return false;
        }

        if (isset($values['project_id']) && (int) $values['project_id'] !== (int) $task['project_id']) {
            return false;
        }

        if (! $this->taskModel->hasValidProjectReferences($task['project_id'], $values)) {
            return false;
        }

        $tags_before = null;

        if (isset($values['tags'])) {
            $tags_before = $this->taskTagModel->getTagsByTask($task['id']);
        }

        if (isset($values['tags_only_add_new']) && $values['tags_only_add_new'] == 1) {
            $this->updateTags($values, $task, false);
        } else {
            $this->updateTags($values, $task);
        }

        $tags = null;

        if ($tags_before !== null) {
            $tags_after = $this->taskTagModel->getTagsByTask($task['id']);

            if ($this->tagsChanged($tags_before, $tags_after)) {
                $tags = $tags_after;
            }
        }

        $this->prepare($values);
        $result = $this->db->table(TaskModel::TABLE)->eq('id', $task['id'])->update($values);

        if ($fire_events && $result) {
            if ($tags !== null) {
                $values['tags'] = $tags;
            }

            $this->fireEvents($task, $values);
        }

        return $result;
    }

    /**
     * Compare two tag lists by id, ignoring order
     *
     * @access protected
     * @param  array $before
     * @param  array $after
     * @return bool
     */
    protected function tagsChanged(array $before, array $after)
    {
        $before_ids = array_map('intval', array_column($before, 'id'));
        $after_ids = array_map('intval', array_column($after, 'id'));

        sort($before_ids);
        sort($after_ids);

        return $before_ids !== $after_ids;
    }

    /**
     * Fire events
     *
     * @access protected
     */
    protected function fireEvents(array $task, array $changes)
    {
        $events = [];

        if ($this->isAssigneeChanged($task, $changes)) {
            $events[] = TaskModel::EVENT_ASSIGNEE_CHANGE;
        } elseif ($this->isModified($task, $changes)) {
            $events[] = TaskModel::EVENT_CREATE_UPDATE;
            $events[] = TaskModel::EVENT_UPDATE;
        }

        if (! empty($events)) {
            $this->queueManager->push(
                $this->taskEventJob
                ->withParams($task['id'], $events, $changes, [], $task)
            );
        }
    }

    /**
     * Return true if the task have been modified
     *
     * @access protected
     * @return bool
     */
    protected function isModified(array $task, array $changes)
    {
        $diff = array_diff_assoc($changes, $task);
        unset($diff['date_modification']);
        return count($diff) > 0;
    }

    /**
     * Return true if the assignee is the only modified value, tags aside
     *
     * @access protected
     * @return bool
     */
    protected function isAssigneeChanged(array $task, array $changes)
    {
        $diff = array_diff_assoc($changes, $task);
        unset($diff['date_modification'], $diff['tags']);
        return isset($changes['owner_id']) && $task['owner_id'] != $changes['owner_id'] && count($diff) === 1;
    }

    /**
     * Prepare data before task modification
     *
     * @access protected
     */
    protected function prepare(array &$values)
    {
        $values = $this->dateParser->convert($values, ['date_due'], true);
        $values = $this->dateParser->convert($values, ['date_started'], true);

        $this->helper->model->removeFields($values, ['id']);
        $this->helper->model->resetFields($values, ['date_due', 'date_started', 'score', 'category_id', 'time_estimated', 'time_spent']);
        $this->helper->model->convertIntegerFields($values, ['priority', 'is_active', 'recurrence_status', 'recurrence_trigger', 'recurrence_factor', 'recurrence_timeframe', 'recurrence_basedate']);

        $values['date_modification'] = time();

        $this->hook->reference('model:task:modification:prepare', $values);
    }

    /**
     * Update tags
     *
     * @access protected
     */
    protected function updateTags(array &$values, array $original_task, $remove_other_tags = true)
    {
        if (isset($values['tags'])) {
            $this->taskTagModel->save($original_task['project_id'], $values['id'], $values['tags'], $remove_other_tags);
            unset($values['tags']);
        }

        unset($values['tags_only_add_new']);
    }
}
