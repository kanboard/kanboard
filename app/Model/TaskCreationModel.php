<?php

namespace Kanboard\Model;

use Kanboard\Core\Base;

/**
 * Task Creation
 *
 * @package  Kanboard\Model
 * @author   Frederic Guillot
 */
class TaskCreationModel extends Base
{
    /**
     * Create a task
     *
     * @access public
     * @param  array    $values        Form values
     * @param  boolean  $fire_events   False if the caller has more to save first, and then calls fireEvents()
     * @return integer
     */
    public function create(array $values, $fire_events = true)
    {
        $position = empty($values['position']) ? 0 : $values['position'];
        $tags = [];

        if (isset($values['tags'])) {
            $tags = $values['tags'];
            unset($values['tags']);
        }

        $this->prepare($values);

        if (! $this->taskModel->hasValidProjectReferences($values['project_id'], $values)) {
            return 0;
        }

        $task_id = $this->db->table(TaskModel::TABLE)->persist($values);

        if ($task_id !== false) {
            if ($position > 0 && $values['position'] > 1) {
                $this->taskPositionModel->movePosition($values['project_id'], $task_id, $values['column_id'], $position, $values['swimlane_id'], false);
            }

            if (! empty($tags)) {
                $this->taskTagModel->save($values['project_id'], $task_id, $tags);
            }

            if ($fire_events) {
                $this->fireEvents($task_id);
            }
        }

        $this->hook->reference('model:task:creation:aftersave', $task_id);

        return (int) $task_id;
    }

    /**
     * Fire the creation events
     *
     * @access public
     * @param  integer  $task_id
     */
    public function fireEvents($task_id)
    {
        $this->queueManager->push($this->taskEventJob->withParams(
            $task_id,
            [TaskModel::EVENT_CREATE_UPDATE, TaskModel::EVENT_CREATE]
        ));
    }

    /**
     * Prepare data
     *
     * @access protected
     * @param  array    $values    Form values
     */
    protected function prepare(array &$values)
    {
        $values = $this->dateParser->convert($values, ['date_due'], true);
        $values = $this->dateParser->convert($values, ['date_started'], true);

        $this->helper->model->removeFields($values, ['another_task', 'duplicate_multiple_projects']);
        $this->helper->model->resetFields($values, ['creator_id', 'owner_id', 'date_due', 'date_started', 'score', 'category_id', 'time_estimated', 'time_spent']);

        if (empty($values['column_id'])) {
            $values['column_id'] = $this->columnModel->getFirstColumnId($values['project_id']);
        }

        if (empty($values['color_id'])) {
            $values['color_id'] = $this->colorModel->getDefaultColor();
        }

        if (empty($values['title'])) {
            $values['title'] = t('Untitled');
        }

        // Note: Do not override the creator_id if the task is imported
        if (empty($values['creator_id']) && $this->userSession->isLogged()) {
            $values['creator_id'] = $this->userSession->getId();
        }

        $values['swimlane_id'] = empty($values['swimlane_id']) ? $this->swimlaneModel->getFirstActiveSwimlaneId($values['project_id']) : $values['swimlane_id'];
        $values['date_creation'] = time();
        $values['date_modification'] = $values['date_creation'];
        $values['date_moved'] = $values['date_creation'];
        $values['position'] = $this->taskFinderModel->countByColumnAndSwimlaneId($values['project_id'], $values['column_id'], $values['swimlane_id']) + 1;

        if (($values['is_active'] ?? TaskModel::STATUS_OPEN) === TaskModel::STATUS_CLOSED) {
            $values['date_completed'] ??= $values['date_creation'];
        }

        $this->hook->reference('model:task:creation:prepare', $values);
    }
}
