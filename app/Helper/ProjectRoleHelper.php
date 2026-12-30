<?php

namespace Kanboard\Helper;

use Kanboard\Core\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ColumnRestrictionModel;
use Kanboard\Model\ProjectRoleRestrictionModel;

/**
 * Class ProjectRoleHelper
 *
 * @package Kanboard\Helper
 * @author  Frederic Guillot
 */
class ProjectRoleHelper extends Base
{
    /**
     * Get project role for the current user
     *
     * @access public
     * @param  integer $projectId
     * @return string
     */
    public function getProjectUserRole($projectId)
    {
        $userId = $this->userSession->getId();
        $roles = $this->memoryCache->get('active_project_roles:'.$userId);

        return $roles[$projectId] ?? $this->memoryCache->proxy($this->projectUserRoleModel, 'getUserRole', $projectId, $userId);
    }

    public function canManageTaskLinks($projectId): bool
    {
        return $projectId > 0 && $this->helper->user->hasProjectAccess('TaskInternalLinkController', 'edit', $projectId);
    }

    /**
     * Load roles together so checking link permissions does not query each project.
     */
    public function getActiveProjectIdsForTaskLinks(): array
    {
        $userId = $this->userSession->getId();
        $roles = $this->projectUserRoleModel->getActiveProjectRolesByUser($userId);
        $this->memoryCache->set('active_project_roles:'.$userId, $roles);

        return array_filter(array_keys($roles), [$this, 'canManageTaskLinks']);
    }

    /**
     * Return true if the user can see the integration settings stored in the project metadata
     */
    public function canAccessIntegrations($projectId): bool
    {
        return $this->helper->user->hasProjectAccess('ProjectViewController', 'integrations', $projectId);
    }

    /**
     * Load roles together so checking integration access does not query each project.
     */
    public function getActiveProjectIdsForIntegrations(): array
    {
        $userId = $this->userSession->getId();
        $roles = $this->projectUserRoleModel->getActiveProjectRolesByUser($userId);
        $this->memoryCache->set('active_project_roles:'.$userId, $roles);

        return array_values(array_filter(array_keys($roles), [$this, 'canAccessIntegrations']));
    }

    /**
     * Return true if the task can be moved by the logged user
     *
     * @return bool
     */
    public function isDraggable(array &$task)
    {
        if ($task['is_active'] == 1 && $this->helper->user->hasProjectAccess('BoardAjaxController', 'save', $task['project_id'])) {
            return $this->isSortableColumn($task['project_id'], $task['column_id'], $task['owner_id']);
        }

        return false;
    }

    /**
     * Return true is the column is sortable
     *
     * @param  int $projectId
     * @param  int $columnId
     * @param  int $assigneeId
     * @return bool
     */
    public function isSortableColumn($projectId, $columnId, $assigneeId = null)
    {
        $role = $this->getProjectUserRole($projectId);

        if ($this->role->isCustomProjectRole($role)) {
            $sortableColumns = $this->columnMoveRestrictionCacheDecorator->getSortableColumns($projectId, $role);

            foreach ($sortableColumns as $column) {
                if ($column['src_column_id'] == $columnId || $column['dst_column_id'] == $columnId) {
                    if ($column['only_assigned'] == 1 && $assigneeId !== null && $assigneeId != $this->userSession->getId()) {
                        continue;
                    }

                    return true;
                }
            }

            return empty($sortableColumns) && $this->isAllowedToMoveTask($projectId, $role);
        }

        return true;
    }

    /**
     * Check if the user can move a task
     *
     * @param  int      $projectId
     * @param  int      $srcColumnId
     * @param  int      $dstColumnId
     * @param  int|null $assigneeId
     * @return bool|int
     */
    public function canMoveTask($projectId, $srcColumnId, $dstColumnId, $assigneeId = null)
    {
        $role = $this->getProjectUserRole($projectId);

        if ($this->role->isCustomProjectRole($role)) {
            if ($srcColumnId == $dstColumnId) {
                return $this->isSortableColumn($projectId, $srcColumnId, $assigneeId);
            }

            $sortableColumns = $this->columnMoveRestrictionCacheDecorator->getSortableColumns($projectId, $role);

            foreach ($sortableColumns as $column) {
                if (
                    ($column['src_column_id'] == $srcColumnId && $column['dst_column_id'] == $dstColumnId) ||
                    ($column['dst_column_id'] == $srcColumnId && $column['src_column_id'] == $dstColumnId)
                ) {
                    if ($column['only_assigned'] == 1 && $assigneeId !== null && $assigneeId != $this->userSession->getId()) {
                        continue;
                    }

                    return true;
                }
            }

            return empty($sortableColumns) && $this->isAllowedToMoveTask($projectId, $role);
        }

        return true;
    }

    /**
     * Check if the user can reorder all tasks of a column and swimlane
     *
     * @param  int $projectId
     * @param  int $swimlaneId
     * @param  int $columnId
     * @return bool
     */
    public function canReorderColumn($projectId, $swimlaneId, $columnId)
    {
        $role = $this->getProjectUserRole($projectId);

        if (! $this->role->isCustomProjectRole($role)) {
            return true;
        }

        if (! $this->isSortableColumn($projectId, $columnId)) {
            return false;
        }

        foreach ($this->taskFinderModel->getOwnerIdsByColumnAndSwimlaneId($projectId, $columnId, $swimlaneId) as $ownerId) {
            if (! $this->isSortableColumn($projectId, $columnId, $ownerId)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Return true if the user can move a task out of the project
     *
     * @param  int $projectId
     * @return bool
     */
    public function canMoveTaskToAnotherProject($projectId)
    {
        $role = $this->getProjectUserRole($projectId);

        if ($this->role->isCustomProjectRole($role)) {
            $sortableColumns = $this->columnMoveRestrictionCacheDecorator->getSortableColumns($projectId, $role);
            return empty($sortableColumns) && $this->isAllowedToMoveTask($projectId, $role);
        }

        return true;
    }

    /**
     * Moving the original task must not give the user new rights over it.
     * The destination includes the effective assignee and the original creator.
     */
    public function canTransferTask(array $task, array $destination): bool
    {
        if (! $this->canMoveTaskToAnotherProject($task['project_id'])) {
            return false;
        }

        if (! $this->canRemoveTask($task) && $this->canRemoveTask($destination)) {
            return false;
        }

        if (! $this->canUpdateTask($task) && $this->canUpdateTask($destination)) {
            return false;
        }

        if (! $this->canChangeAssignee($task) && $this->canChangeAssignee($destination)) {
            return false;
        }

        // The user can move the task between columns before or after the transfer.
        return $this->canChangeTaskStatusInAnyColumn($task['project_id']) ||
            ! $this->canChangeTaskStatusInAnyColumn($destination['project_id']);
    }

    private function canChangeTaskStatusInAnyColumn($projectId): bool
    {
        $columns = $this->memoryCache->proxy($this->columnModel, 'getList', $projectId);

        foreach (array_keys($columns) as $columnId) {
            if ($this->canChangeTaskStatusInColumn($projectId, $columnId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Return true if the user can create a task for the given column
     *
     * @param  int $projectId
     * @param  int $columnId
     * @return bool
     */
    public function canCreateTaskInColumn($projectId, $columnId)
    {
        $role = $this->getProjectUserRole($projectId);

        if ($this->role->isCustomProjectRole($role)) {
            if (empty($columnId)) {
                $columnId = $this->columnModel->getFirstColumnId($projectId);
            }

            if (! $this->isAllowedToCreateTask($projectId, $columnId, $role)) {
                return false;
            }
        }

        return $this->helper->user->hasProjectAccess('TaskCreationController', 'show', $projectId);
    }

    /**
     * Return true if the user can open or close a task in the given column
     *
     * @param  int $projectId
     * @param  int $columnId
     * @return bool
     */
    public function canChangeTaskStatusInColumn($projectId, $columnId)
    {
        $role = $this->getProjectUserRole($projectId);

        if ($this->role->isCustomProjectRole($role)) {
            if (! $this->isAllowedToChangeTaskStatus($projectId, $columnId, $role)) {
                return false;
            }
        }

        return $this->helper->user->hasProjectAccess('TaskStatusController', 'close', $projectId);
    }

    /**
     * Return true if the user can remove a task
     *
     * Regular users can't remove tasks from other people
     *
     * @public
     * @return bool
     */
    public function canRemoveTask(array $task)
    {
        $role = $this->getProjectUserRole($task['project_id']);

        if ($this->hasRestriction($task['project_id'], $role, ProjectRoleRestrictionModel::RULE_TASK_SUPPRESSION)) {
            return false;
        }

        if (isset($task['creator_id']) && $task['creator_id'] == $this->userSession->getId()) {
            return true;
        }

        if ($this->userSession->isAdmin() || $this->getProjectUserRole($task['project_id']) === Role::PROJECT_MANAGER) {
            return true;
        }

        return false;
    }

    /**
     * Return true if the user can change assignee
     *
     * @public
     * @return bool
     */
    public function canChangeAssignee(array $task)
    {
        $role = $this->getProjectUserRole($task['project_id']);

        if ($this->role->isCustomProjectRole($role) && $this->hasRestriction($task['project_id'], $role, ProjectRoleRestrictionModel::RULE_TASK_CHANGE_ASSIGNEE)) {
            return false;
        }

        return true;
    }

    /**
     * Return true if the user can update a task
     *
     * @public
     * @return bool
     */
    public function canUpdateTask(array $task)
    {
        $role = $this->getProjectUserRole($task['project_id']);

        if ($this->role->isCustomProjectRole($role) && $task['owner_id'] != $this->userSession->getId() && $this->hasRestriction($task['project_id'], $role, ProjectRoleRestrictionModel::RULE_TASK_UPDATE_ASSIGNED)) {
            return false;
        }

        return true;
    }

    /**
     * Check project access
     *
     * @param  string  $controller
     * @param  string  $action
     * @param  integer $projectId
     * @return bool
     */
    public function checkProjectAccess($controller, $action, $projectId)
    {
        if (! $this->userSession->isLogged()) {
            return false;
        }

        if ($this->userSession->isAdmin()) {
            return true;
        }

        if (! $this->helper->user->hasAccess($controller, $action)) {
            return false;
        }

        $role = $this->getProjectUserRole($projectId);

        if ($this->role->isCustomProjectRole($role)) {
            $result = $this->projectAuthorization->isAllowed($controller, $action, Role::PROJECT_MEMBER);
        } else {
            $result = $this->projectAuthorization->isAllowed($controller, $action, $role);
        }

        return $result;
    }

    /**
     * Check authorization for a custom project role to change the task status
     *
     * @param  int    $projectId
     * @param  int    $columnId
     * @param  string $role
     * @return bool
     */
    protected function isAllowedToChangeTaskStatus($projectId, $columnId, $role)
    {
        $columnRestrictions = $this->columnRestrictionCacheDecorator->getAllByRole($projectId, $role);

        foreach ($columnRestrictions as $restriction) {
            if ($restriction['column_id'] == $columnId) {
                if ($restriction['rule'] == ColumnRestrictionModel::RULE_ALLOW_TASK_OPEN_CLOSE) {
                    return true;
                } elseif ($restriction['rule'] == ColumnRestrictionModel::RULE_BLOCK_TASK_OPEN_CLOSE) {
                    return false;
                }
            }
        }

        return ! $this->hasRestriction($projectId, $role, ProjectRoleRestrictionModel::RULE_TASK_OPEN_CLOSE);
    }

    /**
     * Check authorization for a custom project role to create a task
     *
     * @param  int    $projectId
     * @param  int    $columnId
     * @param  string $role
     * @return bool
     */
    protected function isAllowedToCreateTask($projectId, $columnId, $role)
    {
        $columnRestrictions = $this->columnRestrictionCacheDecorator->getAllByRole($projectId, $role);

        foreach ($columnRestrictions as $restriction) {
            if ($restriction['column_id'] == $columnId) {
                if ($restriction['rule'] == ColumnRestrictionModel::RULE_ALLOW_TASK_CREATION) {
                    return true;
                } elseif ($restriction['rule'] == ColumnRestrictionModel::RULE_BLOCK_TASK_CREATION) {
                    return false;
                }
            }
        }

        return ! $this->hasRestriction($projectId, $role, ProjectRoleRestrictionModel::RULE_TASK_CREATION);
    }

    /**
     * Check if the role can move task in the given project
     *
     * @param  int     $projectId
     * @param  string  $role
     * @return bool
     */
    protected function isAllowedToMoveTask($projectId, $role)
    {
        $projectRestrictions = $this->projectRoleRestrictionCacheDecorator->getAllByRole($projectId, $role);

        foreach ($projectRestrictions as $restriction) {
            if ($restriction['rule'] == ProjectRoleRestrictionModel::RULE_TASK_MOVE) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if given role has a restriction
     *
     * @param  integer $projectId
     * @param  string  $role
     * @param  string  $rule
     * @return bool
     */
    protected function hasRestriction($projectId, $role, $rule)
    {
        $projectRestrictions = $this->projectRoleRestrictionCacheDecorator->getAllByRole($projectId, $role);

        foreach ($projectRestrictions as $restriction) {
            if ($restriction['rule'] == $rule) {
                return true;
            }
        }

        return false;
    }
}
