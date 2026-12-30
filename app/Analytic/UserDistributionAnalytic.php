<?php

namespace Kanboard\Analytic;

use Kanboard\Core\Base;
use Kanboard\Model\TaskModel;
use Kanboard\Model\UserModel;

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
        // Unassigned tasks and tasks of deleted users have no matching user, they are grouped under NULL
        $rows = $this->db->table(TaskModel::TABLE)
            ->columns(
                UserModel::TABLE.'.id',
                UserModel::TABLE.'.username',
                UserModel::TABLE.'.name',
                'COUNT(*) AS nb_tasks'
            )
            ->join(UserModel::TABLE, 'id', 'owner_id')
            ->eq(TaskModel::TABLE.'.project_id', $project_id)
            ->eq(TaskModel::TABLE.'.is_active', TaskModel::STATUS_OPEN)
            ->groupBy(UserModel::TABLE.'.id', UserModel::TABLE.'.username', UserModel::TABLE.'.name')
            ->asc(UserModel::TABLE.'.id')
            ->findAll();

        $total = array_sum(array_column($rows, 'nb_tasks'));
        $metrics = [];

        foreach ($rows as $row) {
            $metrics[] = [
                'nb_tasks' => (int) $row['nb_tasks'],
                'percentage' => round(($row['nb_tasks'] * 100) / $total, 2),
                'user' => $row['id'] ? $this->helper->user->getFullname($row) : t('Unassigned'),
            ];
        }

        usort($metrics, fn ($a, $b) => $a['user'] <=> $b['user']);

        return $metrics;
    }
}
