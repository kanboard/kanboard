<?php

namespace Kanboard\Model;

/**
 * Task Project Move
 *
 * @package  Kanboard\Model
 * @author   Frederic Guillot
 */
class TaskProjectMoveModel extends TaskDuplicationModel
{
    /**
     * Move a task to another project
     *
     * @access public
     * @param  integer    $task_id
     * @param  integer    $project_id
     * @param  integer    $swimlane_id
     * @param  integer    $column_id
     * @param  integer    $category_id
     * @param  integer    $owner_id
     * @param  boolean    $reopen       Open the task if it is closed
     * @param  boolean    $automatic    Move configured by a project manager as an automatic action
     * @return boolean
     */
    public function moveToProject($task_id, $project_id, $swimlane_id = null, $column_id = null, $category_id = null, $owner_id = null, $reopen = true, bool $automatic = false)
    {
        $task = $this->taskFinderModel->getById($task_id);
        $values = $this->prepare($project_id, $swimlane_id, $column_id, $category_id, $owner_id, $task);

        if ($reopen) {
            $values['is_active'] = 1;
        }

        $this->checkDestinationProjectValues($values);

        // Web and user API requests must pass the same check before any tags or task data change.
        if (! $automatic && $this->userSession->isLogged() && ! $this->helper->projectRole->canTransferTask($task, $values + $task)) {
            return false;
        }

        $values['position'] = $this->getBottomPosition($project_id, $values['column_id'], $values['swimlane_id']);
        $this->tagDuplicationModel->syncTaskTagsToAnotherProject($task_id, $project_id);

        if ($this->db->table(TaskModel::TABLE)->eq('id', $task_id)->update($values)) {
            $this->queueManager->push($this->taskEventJob->withParams($task_id, [TaskModel::EVENT_MOVE_PROJECT], $values));
        }

        return true;
    }

    /**
     * Get the position after the last task of a column and swimlane
     *
     * Positions can have gaps (closed, removed or moved out tasks), so the
     * highest position is used instead of the number of tasks.
     *
     * @access protected
     * @param  integer $project_id
     * @param  integer $column_id
     * @param  integer $swimlane_id
     * @return integer
     */
    protected function getBottomPosition($project_id, $column_id, $swimlane_id)
    {
        $result = $this->db->table(TaskModel::TABLE)
            ->eq('project_id', $project_id)
            ->eq('swimlane_id', $swimlane_id)
            ->eq('column_id', $column_id)
            ->columns('MAX(position) AS pos')
            ->findOne();

        return empty($result) ? 1 : (int) $result['pos'] + 1;
    }

    /**
     * Prepare new task values
     *
     * @access protected
     * @param  integer $project_id
     * @param  integer $swimlane_id
     * @param  integer $column_id
     * @param  integer $category_id
     * @param  integer $owner_id
     * @return array
     */
    protected function prepare($project_id, $swimlane_id, $column_id, $category_id, $owner_id, array $task)
    {
        $values = [];
        $values['project_id'] = $project_id;
        $values['column_id'] = $column_id ?? $task['column_id'];
        $values['swimlane_id'] = $swimlane_id ?? $task['swimlane_id'];
        $values['category_id'] = $category_id ?? $task['category_id'];
        $values['owner_id'] = $owner_id ?? $task['owner_id'];
        $values['priority'] = $task['priority'];
        return $values;
    }
}
