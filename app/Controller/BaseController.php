<?php

namespace Kanboard\Controller;

use Kanboard\Core\Base;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Controller\PageNotFoundException;
use Kanboard\Model\TaskModel;

/**
 * Base Controller
 *
 * @package  Kanboard\Controller
 * @author   Frederic Guillot
 */
abstract class BaseController extends Base
{
    /**
     * Check if the CSRF token from the URL is correct
     *
     * @access protected
     */
    protected function checkCSRFParam()
    {
        if (! $this->token->validateCSRFToken($this->request->getStringParam('csrf_token'))) {
            throw new AccessForbiddenException();
        }
    }

    protected function checkReusableCSRFParam()
    {
        if (! $this->token->validateReusableCSRFToken($this->request->getRawValue('csrf_token'))) {
            throw new AccessForbiddenException();
        }
    }

    protected function checkReusableGETCSRFParam()
    {
        if (! $this->token->validateReusableCSRFToken($this->request->getStringParam('csrf_token'))) {
            throw new AccessForbiddenException();
        }
    }

    protected function checkCSRFForm()
    {
        if (! $this->token->validateCSRFToken($this->request->getRawValue('csrf_token'))) {
            throw new AccessForbiddenException();
        }
    }

    /**
     * Check webhook token
     *
     * @access protected
     */
    protected function checkWebhookToken()
    {
        $token = $this->configModel->get('webhook_token');

        if ($token === '' || ! hash_equals($token, $this->request->getStringParam('token'))) {
            throw AccessForbiddenException::getInstance()->withoutLayout();
        }
    }

    /**
     * Return true if the user can create a task in the destination of a task copy or move
     *
     * The column is resolved like the duplication models do, so the column restrictions
     * of the column where the task will land are applied.
     *
     * @access protected
     * @param  integer $project_id Destination project id
     * @param  integer $column_id  Requested column id
     * @param  array   $task       Task to copy or move
     * @return bool
     */
    protected function canCreateTaskInDestination($project_id, $column_id, array $task)
    {
        $column_id = $this->taskDuplicationModel->getDestinationColumnId($project_id, $column_id);
        return $this->helper->projectRole->canCreateTaskInColumn($project_id, $column_id) &&
            $this->canCreateRecurringTask($project_id, $task);
    }

    /**
     * Check that the user can create a task in the destination of a task copy or move
     *
     * @access protected
     * @param  integer $project_id Destination project id
     * @param  integer $column_id  Requested column id
     * @param  array   $task       Task to copy or move
     * @throws AccessForbiddenException
     */
    protected function checkDestinationTaskCreation($project_id, $column_id, array $task)
    {
        if (! $this->canCreateTaskInDestination($project_id, $column_id, $task)) {
            throw new AccessForbiddenException();
        }
    }

    /**
     * Return true if the task is not recurring or if the user can create its next occurrence
     *
     * Recurring tasks are created in the first column of the project.
     *
     * @access protected
     * @param  integer $project_id Project id
     * @param  array   $task       Task values
     * @return bool
     */
    protected function canCreateRecurringTask($project_id, array $task)
    {
        if (! isset($task['recurrence_status']) || (int) $task['recurrence_status'] !== TaskModel::RECURRING_STATUS_PENDING) {
            return true;
        }

        return $this->helper->projectRole->canCreateTaskInColumn($project_id, $this->columnModel->getFirstColumnId($project_id));
    }

    /**
     * Check that the user can create the tasks of a recurrence enabled by the submitted values
     *
     * @access protected
     * @param  integer $project_id Project id
     * @param  array   $values     Submitted task values
     * @param  array   $task       Current task, empty for a new task
     * @throws AccessForbiddenException
     */
    protected function checkRecurringTaskCreation($project_id, array $values, array $task = [])
    {
        if (isset($task['recurrence_status']) && (int) $task['recurrence_status'] === TaskModel::RECURRING_STATUS_PENDING) {
            return;
        }

        if (! $this->canCreateRecurringTask($project_id, $values)) {
            throw new AccessForbiddenException();
        }
    }

    /**
     * Check that a custom role belongs to the project
     *
     * @access protected
     * @param  integer $role_id
     * @throws AccessForbiddenException
     */
    protected function checkProjectRole(array $project, $role_id)
    {
        if (empty($this->projectRoleModel->getById($project['id'], $role_id))) {
            throw new AccessForbiddenException();
        }
    }

    /**
     * Check that a column belongs to the project
     *
     * @access protected
     * @param  integer $column_id
     * @throws AccessForbiddenException
     */
    protected function checkProjectColumn(array $project, $column_id)
    {
        if ((int) $this->columnModel->getProjectId($column_id) !== (int) $project['id']) {
            throw new AccessForbiddenException();
        }
    }

    /**
     * Common method to get a task for task views
     *
     * @access protected
     * @return array
     * @throws PageNotFoundException
     * @throws AccessForbiddenException
     */
    protected function getTask()
    {
        $project_id = $this->request->getIntegerParam('project_id');
        $task = $this->taskFinderModel->getDetails($this->request->getIntegerParam('task_id'));

        if (empty($task)) {
            throw new PageNotFoundException();
        }

        if ($project_id !== 0 && $project_id != $task['project_id']) {
            throw new AccessForbiddenException();
        }

        return $task;
    }

    /**
     * Get Task or Project file
     *
     * @access protected
     * @return array
     * @throws PageNotFoundException
     */
    protected function getFile()
    {
        $project_id = $this->request->getIntegerParam('project_id');
        $task_id = $this->request->getIntegerParam('task_id');
        $file_id = $this->request->getIntegerParam('file_id');
        $model = 'projectFileModel';

        if ($task_id > 0) {
            $model = 'taskFileModel';
        }

        $file = $this->$model->getById($file_id);

        if (empty($file)) {
            throw new PageNotFoundException();
        }

        if (isset($file['task_id']) && $file['task_id'] != $task_id) {
            throw new PageNotFoundException();
        }

        if ($model === 'taskFileModel') {
            // The table task_has_files has no project_id column, the owner project comes from the task
            $file['project_id'] = $this->taskFileModel->getProjectId($file['id']);

            // Task files are also linked from URLs that do not carry any project_id
            if ($project_id == 0) {
                $project_id = $file['project_id'];
            }
        }

        if (empty($file['project_id']) || $file['project_id'] != $project_id) {
            throw new PageNotFoundException();
        }

        $file['model'] = $model;
        return $file;
    }

    /**
     * Common method to get a project
     *
     * @access protected
     * @param  integer      $project_id    Default project id
     * @return array
     * @throws PageNotFoundException
     */
    protected function getProject($project_id = 0)
    {
        $project_id = $this->request->getIntegerParam('project_id', $project_id);
        $project = $this->projectModel->getByIdWithOwnerAndTaskCount($project_id);

        if (empty($project)) {
            throw new PageNotFoundException();
        }

        return $project;
    }

    /**
     * Common method to get the user
     *
     * @access protected
     * @return array
     * @throws PageNotFoundException
     * @throws AccessForbiddenException
     */
    protected function getUser()
    {
        $user = $this->userModel->getById($this->request->getIntegerParam('user_id', $this->userSession->getId()));

        if (empty($user)) {
            throw new PageNotFoundException();
        }

        if (! $this->userSession->isAdmin() && $this->userSession->getId() != $user['id']) {
            // Always returns a 404 otherwise people might guess which user exist.
            throw new PageNotFoundException();
        }

        return $user;
    }

    protected function getSubtask(array $task)
    {
        $subtask = $this->subtaskModel->getById($this->request->getIntegerParam('subtask_id'));

        if (empty($subtask)) {
            throw new PageNotFoundException();
        }

        if ($subtask['task_id'] != $task['id']) {
            throw new AccessForbiddenException();
        }

        return $subtask;
    }

    protected function getComment(array $task)
    {
        $comment = $this->commentModel->getById($this->request->getIntegerParam('comment_id'));

        if (empty($comment)) {
            throw new PageNotFoundException();
        }

        if (! $this->userSession->isAdmin() && $comment['user_id'] != $this->userSession->getId()) {
            throw new AccessForbiddenException();
        }

        if ($comment['task_id'] != $task['id']) {
            throw new AccessForbiddenException();
        }

        return $comment;
    }

    protected function getExternalTaskLink(array $task)
    {
        $link = $this->taskExternalLinkModel->getById($this->request->getIntegerParam('link_id'));

        if (empty($link)) {
            throw new PageNotFoundException();
        }

        if ($link['task_id'] != $task['id']) {
            throw new AccessForbiddenException();
        }

        return $link;
    }

    protected function getInternalTaskLink(array $task)
    {
        $link = $this->taskLinkModel->getById($this->request->getIntegerParam('link_id'));

        if (empty($link)) {
            throw new PageNotFoundException();
        }

        if ($link['task_id'] != $task['id']) {
            throw new AccessForbiddenException();
        }

        if (! $this->helper->projectRole->canManageTaskLinks($this->taskFinderModel->getProjectId($link['opposite_task_id']))) {
            throw new AccessForbiddenException();
        }

        return $link;
    }

    protected function getColumn(array $project)
    {
        $column = $this->columnModel->getById($this->request->getIntegerParam('column_id'));

        if (empty($column)) {
            throw new PageNotFoundException();
        }

        if ($column['project_id'] != $project['id']) {
            throw new AccessForbiddenException();
        }

        return $column;
    }

    protected function getSwimlane(array $project)
    {
        $swimlane = $this->swimlaneModel->getById($this->request->getIntegerParam('swimlane_id'));

        if (empty($swimlane)) {
            throw new PageNotFoundException();
        }

        if ($swimlane['project_id'] != $project['id']) {
            throw new AccessForbiddenException();
        }

        return $swimlane;
    }

    protected function getCategory(array $project)
    {
        $category = $this->categoryModel->getById($this->request->getIntegerParam('category_id'));

        if (empty($category)) {
            throw new PageNotFoundException();
        }

        if ($category['project_id'] != $project['id']) {
            throw new AccessForbiddenException();
        }

        return $category;
    }

    protected function getProjectTag(array $project)
    {
        $tag = $this->tagModel->getById($this->request->getIntegerParam('tag_id'));

        if (empty($tag)) {
            throw new PageNotFoundException();
        }

        if ($tag['project_id'] != $project['id']) {
            throw new AccessForbiddenException();
        }

        return $tag;
    }

    protected function getAction(array $project)
    {
        $action = $this->actionModel->getById($this->request->getIntegerParam('action_id'));

        if (empty($action)) {
            throw new PageNotFoundException();
        }

        if ($action['project_id'] != $project['id']) {
            throw new AccessForbiddenException();
        }

        return $action;
    }

    protected function getCustomFilter(array $project)
    {
        $filter = $this->customFilterModel->getById($this->request->getIntegerParam('filter_id'));

        if (empty($filter)) {
            throw new PageNotFoundException();
        }

        if ($filter['project_id'] != $project['id']) {
            throw new AccessForbiddenException();
        }

        return $filter;
    }

    /**
     * Redirect the user after the authentication
     *
     * @access protected
     */
    protected function redirectAfterLogin()
    {
        $redirectUri = $this->helper->url->to('DashboardController', 'show');

        if (session_exists('redirectAfterLogin')) {
            if ($this->request->isSafeRedirectUri(session_get('redirectAfterLogin'))) {
                $redirectUri = session_get('redirectAfterLogin');
            }
            session_remove('redirectAfterLogin');
        }

        $this->response->redirect($redirectUri);
    }
}
