<?php

namespace Kanboard\Api\Authorization;

use JsonRPC\Exception\AccessDeniedException;

/**
 * Class TaskLinkAuthorization
 *
 * @package Kanboard\Api\Authorization
 * @author  Frederic Guillot
 */
class TaskLinkAuthorization extends ProjectAuthorization
{
    /**
     * Return the stored link after authorizing both tasks for the requested operation.
     */
    public function check($class, $method, $task_link_id)
    {
        $link = $this->taskLinkModel->getById($task_link_id);

        if (! $this->userSession->isLogged()) {
            return $link;
        }

        if (empty($link)) {
            throw new AccessDeniedException('Project Not Found');
        }

        $this->checkProjectPermission($class, $method, $this->taskFinderModel->getProjectId($link['task_id']));
        $this->checkOppositeTask($link['opposite_task_id'], $method === 'getTaskLinkById');

        return $link;
    }

    public function checkOppositeTask($taskId, bool $readOnly = false): void
    {
        if (! $this->userSession->isLogged()) {
            return;
        }

        $projectId = $this->taskFinderModel->getProjectId($taskId);

        if (! $projectId) {
            throw new AccessDeniedException('Project Not Found');
        }

        $allowed = $readOnly
            ? $this->projectPermissionModel->isUserAllowed($projectId, $this->userSession->getId())
            : $this->helper->projectRole->canManageTaskLinks($projectId);

        if (! $allowed) {
            throw new AccessDeniedException('Project Access Denied');
        }
    }
}
