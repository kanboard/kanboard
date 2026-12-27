<?php

namespace Kanboard\Controller;

use Kanboard\Core\Controller\AccessForbiddenException;

/**
 * Task Duplication controller
 *
 * @package  Kanboard\Controller
 * @author   Frederic Guillot
 */
class TaskDuplicationController extends BaseController
{
    /**
     * Duplicate a task
     *
     * @access public
     */
    public function duplicate()
    {
        $task = $this->getTask();

        if (! $this->helper->projectRole->canCreateTaskInColumn($task['project_id'], $task['column_id'])) {
            throw new AccessForbiddenException();
        }

        $this->checkRecurringTaskCreation($task['project_id'], $task);

        if ($this->request->getStringParam('confirmation') === 'yes') {
            $this->checkCSRFParam();
            $task_id = $this->taskDuplicationModel->duplicate($task['id']);

            if ($task_id > 0) {
                $this->flash->success(t('Task created successfully.'));
                return $this->response->redirect($this->helper->url->to('TaskViewController', 'show', ['task_id' => $task_id]));
            } else {
                $this->flash->failure(t('Unable to create this task.'));
                return $this->response->redirect($this->helper->url->to('TaskDuplicationController', 'duplicate', ['task_id' => $task['id']]), true);
            }
        }

        return $this->response->html($this->template->render('task_duplication/duplicate', [
            'task' => $task,
        ]));
    }

    /**
     * Move a task to another project
     *
     * @access public
     */
    public function move()
    {
        $task = $this->getTask();

        if (! $this->helper->projectRole->canMoveTaskToAnotherProject($task['project_id'])) {
            throw new AccessForbiddenException(e('You are not allowed to move this task.'));
        }

        if ($this->request->isPost()) {
            $values = $this->request->getValues();
            list($valid, ) = $this->taskValidator->validateProjectModification($values);

            if ($valid) {
                $column_id = $values['column_id'] ?? $task['column_id'];
                $this->checkDestinationTaskCreation($values['project_id'], $column_id, $task);

                if (! $this->taskProjectMoveModel->moveToProject(
                    $task['id'],
                    $values['project_id'],
                    $values['swimlane_id'] ?? null,
                    $column_id,
                    $this->canEditTask($task, move: true) ? ($values['category_id'] ?? null) : null,
                    $this->getDestinationOwnerId($task, $values, move: true),
                    $this->canChangeTaskStatus($task, $values['project_id'], $column_id)
                )) {
                    throw new AccessForbiddenException(e('You are not allowed to move this task.'));
                }

                $this->flash->success(t('Task updated successfully.'));
                return $this->response->redirect($this->helper->url->to('TaskViewController', 'show', ['task_id' => $task['id']]));
            }

            $this->flash->failure(t('Unable to update your task.'));
        }

        return $this->chooseDestination($task, move: true);
    }

    /**
     * Duplicate a task to another project
     *
     * @access public
     */
    public function copy()
    {
        $task = $this->getTask();

        if ($this->request->isPost()) {
            $values = $this->request->getValues();
            list($valid, ) = $this->taskValidator->validateProjectModification($values);

            if ($valid) {
                $this->checkDestinationTaskCreation($values['project_id'], $values['column_id'] ?? $task['column_id'], $task);

                $task_id = $this->taskProjectDuplicationModel->duplicateToProject(
                    $task['id'],
                    $values['project_id'],
                    $values['swimlane_id'],
                    $values['column_id'],
                    $values['category_id'],
                    $this->getDestinationOwnerId($task, $values, move: false)
                );

                if ($task_id > 0) {
                    $this->flash->success(t('Task created successfully.'));
                    return $this->response->redirect($this->helper->url->to('BoardViewController', 'show', ['project_id' => $task['project_id']]), true);
                }
            }

            $this->flash->failure(t('Unable to create your task.'));
        }

        return $this->chooseDestination($task, move: false);
    }

    /**
     * Choose destination when move/copy task to another project
     *
     * @access private
     */
    private function chooseDestination(array $task, bool $move): void
    {
        $values = [];
        $projects_list = $this->projectUserRoleModel->getActiveProjectsByUser($this->userSession->getId());

        unset($projects_list[$task['project_id']]);

        // Offer only the projects and columns that move() and copy() accept
        $projects_list = array_filter($projects_list, function ($project_id) use ($task, $move) {
            if ($move && ! $this->helper->projectRole->canTransferTask($task, ['project_id' => $project_id] + $task)) {
                return false;
            }

            return ! empty($this->getDestinationColumns($project_id, $task, firstOnly: true));
        }, ARRAY_FILTER_USE_KEY);

        if (! empty($projects_list)) {
            $dst_project_id = $this->request->getIntegerParam('dst_project_id', key($projects_list));

            if (! isset($projects_list[$dst_project_id])) {
                $dst_project_id = key($projects_list);
            }

            $swimlanes_list = $this->swimlaneModel->getList($dst_project_id, false, true);
            $columns_list = $this->getDestinationColumns($dst_project_id, $task);
            $categories_list = $this->categoryModel->getList($dst_project_id);
            $users_list = $this->projectUserRoleModel->getAssignableUsersList($dst_project_id);

            $values = ['project_id' => $dst_project_id] + $task;
            $this->taskDuplicationModel->checkDestinationProjectValues($values);
            $can_change_assignee = $this->canChangeAssignee($task, $dst_project_id, $move);
        } else {
            $swimlanes_list = [];
            $columns_list = [];
            $categories_list = [];
            $users_list = [];
            $can_change_assignee = false;
        }

        $this->response->html($this->template->render($move ? 'task_duplication/move' : 'task_duplication/copy', [
            'values' => $values,
            'task' => $task,
            'projects_list' => $projects_list,
            'swimlanes_list' => $swimlanes_list,
            'columns_list' => $columns_list,
            'categories_list' => $categories_list,
            'users_list' => $users_list,
            'can_change_assignee' => $can_change_assignee,
            'can_change_category' => $this->canEditTask($task, $move),
        ]));
    }

    /**
     * Get the assignee chosen in the form, or null to keep the current one when the user cannot change it
     *
     * @access private
     * @return integer|null
     */
    private function getDestinationOwnerId(array $task, array $values, bool $move)
    {
        if (! $this->canChangeAssignee($task, $values['project_id'], $move)) {
            return null;
        }

        return $values['owner_id'] ?? null;
    }

    /**
     * A move edits the original task, a copy creates a new one.
     */
    private function canEditTask(array $task, bool $move): bool
    {
        return ! $move || $this->helper->projectRole->canUpdateTask($task);
    }

    /**
     * Changing the assignee during a move also requires permission to edit the original task.
     *
     * @access private
     * @param  integer $dst_project_id
     * @return bool
     */
    private function canChangeAssignee(array $task, $dst_project_id, bool $move): bool
    {
        return $this->canEditTask($task, $move) &&
            $this->helper->projectRole->canChangeAssignee($task) &&
            $this->helper->projectRole->canChangeAssignee(['project_id' => $dst_project_id]);
    }

    /**
     * Return true if the user can open or close the task in the source and destination columns
     *
     * @access private
     * @param  integer $dst_project_id
     * @param  integer $column_id      Requested column id
     * @return bool
     */
    private function canChangeTaskStatus(array $task, $dst_project_id, $column_id): bool
    {
        $dst_column_id = $this->taskDuplicationModel->getDestinationColumnId($dst_project_id, $column_id);

        return $this->helper->projectRole->canChangeTaskStatusInColumn($task['project_id'], $task['column_id']) &&
            $this->helper->projectRole->canChangeTaskStatusInColumn($dst_project_id, $dst_column_id);
    }

    /**
     * Stop at the first allowed column when checking which projects to list.
     */
    private function getDestinationColumns($project_id, array $task, bool $firstOnly = false): array
    {
        $columns = [];
        $projectColumns = $this->memoryCache->proxy($this->columnModel, 'getList', $project_id);

        foreach ($projectColumns as $column_id => $title) {
            if (! $this->canCreateTaskInDestination($project_id, $column_id, $task)) {
                continue;
            }

            $columns[$column_id] = $title;
            if ($firstOnly) {
                break;
            }
        }

        return $columns;
    }
}
