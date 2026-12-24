<?php

namespace Kanboard\Analytic;

use Kanboard\Core\Base;

/**
 * User Distribution
 *
 * @package  analytic
 * @author   Frederic Guillot
 */
class UserDistributionAnalytic extends Base
{
    /**
     * Build Report
     *
     * @access public
     * @param  integer   $project_id
     * @return array
     */
    public function build($project_id)
    {
        $metrics = [];
        $total = 0;
        $tasks = $this->taskFinderModel->getAll($project_id);
        $users = $this->projectUserRoleModel->getAssignableUsersList($project_id);

        foreach ($tasks as $task) {
            // The assignee may no longer be assignable in this project (removed member, viewer, disabled user)
            if (! isset($users[$task['owner_id']])) {
                $owner = $this->userModel->getById($task['owner_id']);
                $users[$task['owner_id']] = $owner ? $this->helper->user->getFullname($owner) : $users[0];
            }

            $user = $users[$task['owner_id']];
            $total++;

            $metrics[$user] ??= [
                'nb_tasks' => 0,
                'percentage' => 0,
                'user' => $user,
            ];

            $metrics[$user]['nb_tasks']++;
        }

        if ($total === 0) {
            return [];
        }

        foreach ($metrics as &$metric) {
            $metric['percentage'] = round(($metric['nb_tasks'] * 100) / $total, 2);
        }

        ksort($metrics);

        return array_values($metrics);
    }
}
