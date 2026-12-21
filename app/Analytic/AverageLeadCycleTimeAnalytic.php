<?php

namespace Kanboard\Analytic;

use Kanboard\Core\Base;
use Kanboard\Model\TaskModel;

/**
 * Average Lead and Cycle Time
 *
 * @package  analytic
 * @author   Frederic Guillot
 */
class AverageLeadCycleTimeAnalytic extends Base
{
    /**
     * Build report
     *
     * @access public
     * @param  integer   $project_id    Project id
     * @return array
     */
    public function build($project_id)
    {
        $stats = [
            'count' => 0,
            'total_lead_time' => 0,
            'total_cycle_time' => 0,
            'avg_lead_time' => 0,
            'avg_cycle_time' => 0,
        ];

        $tasks = $this->getTasks($project_id);
        $cycle_time_count = 0;

        foreach ($tasks as &$task) {
            $stats['count']++;
            $stats['total_lead_time'] += $this->calculateLeadTime($task);

            // Tasks without a valid start date have no cycle time
            $cycle_time = $this->calculateCycleTime($task);

            if ($cycle_time !== null) {
                $cycle_time_count++;
                $stats['total_cycle_time'] += $cycle_time;
            }
        }

        $stats['avg_lead_time'] = $this->calculateAverage($stats['total_lead_time'], $stats['count']);
        $stats['avg_cycle_time'] = $this->calculateAverage($stats['total_cycle_time'], $cycle_time_count);

        return $stats;
    }

    /**
     * Calculate average
     *
     * @access private
     * @param  integer|float $total
     * @param  integer       $count
     * @return integer
     */
    private function calculateAverage(int|float $total, int $count): int
    {
        if ($count > 0) {
            return (int) ($total / $count);
        }

        return 0;
    }

    /**
     * Calculate lead time
     *
     * @access private
     * @param  array  &$task
     * @return integer
     */
    private function calculateLeadTime(array &$task)
    {
        $end = $task['date_completed'] ?: time();
        $start = $task['date_creation'];

        return $end - $start;
    }

    /**
     * Calculate cycle time
     *
     * @access private
     * @param  array  &$task
     * @return integer|null
     */
    private function calculateCycleTime(array &$task): ?int
    {
        $end = (int) $task['date_completed'] ?: time();
        $start = (int) $task['date_started'];

        // Start date can be in the future when defined with the Gantt chart
        if ($start === 0 || $start > $end) {
            return null;
        }

        return $end - $start;
    }

    /**
     * Get the 1000 last created tasks
     *
     * @access private
     * @param  integer $project_id
     * @return array
     */
    private function getTasks($project_id)
    {
        return $this->db
            ->table(TaskModel::TABLE)
            ->columns('date_completed', 'date_creation', 'date_started')
            ->eq('project_id', $project_id)
            ->desc('id')
            ->limit(1000)
            ->findAll();
    }
}
