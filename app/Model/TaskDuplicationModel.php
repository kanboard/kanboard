<?php

namespace Kanboard\Model;

use Kanboard\Core\Base;

/**
 * Task Duplication
 *
 * @package  Kanboard\Model
 * @author   Frederic Guillot
 */
class TaskDuplicationModel extends Base
{
    /**
     * Fields to copy when duplicating a task
     *
     * @access protected
     * @var string[]
     */
    protected $fieldsToDuplicate = [
        'title',
        'description',
        'date_due',
        'color_id',
        'project_id',
        'column_id',
        'owner_id',
        'score',
        'priority',
        'category_id',
        'time_estimated',
        'swimlane_id',
        'recurrence_status',
        'recurrence_trigger',
        'recurrence_factor',
        'recurrence_timeframe',
        'recurrence_basedate',
        'external_provider',
        'external_uri',
        'reference',
    ];

    /**
     * Duplicate a task to the same project
     *
     * @access public
     * @param  integer             $task_id      Task id
     * @return boolean|integer                   Duplicated task id
     */
    public function duplicate($task_id)
    {
        $values = $this->copyFields($task_id);
        $values['title'] = t('[DUPLICATE]').' '.$values['title'];

        $new_task_id = $this->save($task_id, $values);

        if ($new_task_id !== false) {
            $this->taskLinkModel->create($new_task_id, $task_id, 4);

            $externalLinks = $this->taskExternalLinkModel->getAll($task_id);
            foreach ($externalLinks as $externalLink) {
                $this->taskExternalLinkModel->create([
                    'task_id' => $new_task_id,
                    'creator_id' => $externalLink['creator_id'],
                    'dependency' => $externalLink['dependency'],
                    'title' => $externalLink['title'],
                    'link_type' => $externalLink['link_type'],
                    'url' => $externalLink['url'],
                ]);
            }
        }

        $hook_values = ['source_task_id' => $task_id, 'destination_task_id' => $new_task_id];
        $this->hook->reference('model:task:duplication:aftersave', $hook_values);

        return $new_task_id;
    }

    /**
     * Check if the assignee and the category are available in the destination project
     *
     * @access public
     * @return array
     */
    public function checkDestinationProjectValues(array &$values)
    {
        foreach (['owner_id', 'category_id'] as $field) {
            if (isset($values[$field])) {
                $values[$field] = $this->getIntegerValue($values[$field]);
            }
        }

        // Check if the assigned user is allowed for the destination project
        if ($values['owner_id'] > 0 && ! $this->projectPermissionModel->isUserAllowed($values['project_id'], $values['owner_id'])) {
            $values['owner_id'] = 0;
        }

        // Check if the category exists for the destination project
        if ($values['category_id'] > 0) {
            $values['category_id'] = $this->categoryModel->getIdByName(
                $values['project_id'],
                $this->categoryModel->getNameById($values['category_id'])
            );
        }

        // Check if the swimlane exists for the destination project
        $values['swimlane_id'] = $this->swimlaneModel->getIdByName(
            $values['project_id'],
            $this->swimlaneModel->getNameById($values['swimlane_id'])
        );

        if ($values['swimlane_id'] == 0) {
            $values['swimlane_id'] = $this->swimlaneModel->getFirstActiveSwimlaneId($values['project_id']);
        }

        // Check if the column exists for the destination project
        if ($values['column_id'] > 0) {
            $values['column_id'] = $this->getDestinationColumnId($values['project_id'], $values['column_id']);
        }

        // Check if priority exists for destination project
        $values['priority'] = $this->projectTaskPriorityModel->getPriorityForProject(
            $values['project_id'],
            empty($values['priority']) ? 0 : $values['priority']
        );

        return $values;
    }

    /**
     * Get the column of the destination project that matches the title of the given column
     *
     * Falls back to the first column of the destination project when no title matches.
     *
     * @access public
     * @param  integer $project_id Destination project id
     * @param  integer $column_id  Column id from any project
     * @return integer
     */
    public function getDestinationColumnId($project_id, $column_id)
    {
        $destination_column_id = $this->columnModel->getColumnIdByTitle(
            $project_id,
            $this->columnModel->getColumnTitleById($column_id)
        );

        return $destination_column_id ?: $this->columnModel->getFirstColumnId($project_id);
    }

    /**
     * Get the value as an integer, or 0 when it is not an integer or a string of digits
     *
     * @access private
     * @param  mixed $value
     * @return integer
     */
    private function getIntegerValue($value): int
    {
        if (is_int($value)) {
            return $value;
        }

        return is_string($value) && preg_match('/^-?[0-9]+\z/', $value) ? (int) $value : 0;
    }

    /**
     * Duplicate fields for the new task
     *
     * @access protected
     * @param  integer       $task_id      Task id
     * @return array
     */
    protected function copyFields($task_id)
    {
        $task = $this->taskFinderModel->getById($task_id);
        $values = [];

        foreach ($this->fieldsToDuplicate as $field) {
            $values[$field] = $task[$field];
        }

        return $values;
    }

    /**
     * Create the new task and duplicate tags and subtasks
     *
     * @access protected
     * @param  integer            $task_id      Task id
     * @param  array              $values       Form values
     * @return boolean|integer
     */
    protected function save($task_id, array $values)
    {
        $new_task_id = $this->taskCreationModel->create($values, false);

        if ($new_task_id > 0) {
            // The events contain the tags, so copy them first
            $this->duplicateTags($task_id, $new_task_id, $values['project_id']);
            $this->taskCreationModel->fireEvents($new_task_id);
        }

        if ($new_task_id !== false) {
            $this->subtaskModel->duplicate($task_id, $new_task_id);
        }

        return $new_task_id;
    }

    /**
     * Duplicate the tags of a task
     *
     * @access protected
     * @param  integer   $task_id
     * @param  integer   $new_task_id
     * @param  integer   $project_id     Project id of the new task
     */
    protected function duplicateTags($task_id, $new_task_id, $project_id)
    {
        $this->tagDuplicationModel->duplicateTaskTags($task_id, $new_task_id);
    }
}
