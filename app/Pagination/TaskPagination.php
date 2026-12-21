<?php

namespace Kanboard\Pagination;

use Kanboard\Core\Base;
use Kanboard\Core\Paginator;
use Kanboard\Model\TaskModel;

/**
 * Class TaskPagination
 *
 * @package Kanboard\Pagination
 * @author  Frederic Guillot
 */
class TaskPagination extends Base
{
    public const ALLOWED_ORDERS = [
        'tasks.id', 'swimlane_name', 'column_name', 'category_name', 'tasks.priority',
        'tasks.position', 'tasks.title', 'assignee_name', 'tasks.date_due',
        'tasks.date_started', 'tasks.is_active', 'tasks.reference',
    ];

    /**
     * Get dashboard pagination
     *
     * @access public
     * @param  integer $userId
     * @param  string  $method
     * @param  integer $max
     * @return Paginator
     */
    public function getDashboardPaginator($userId, $method, $max)
    {
        $query = $this->taskFinderModel->getUserQuery($userId);
        $this->hook->reference('pagination:dashboard:task:query', $query);

        return $this->paginator
            ->setUrl('DashboardController', $method, ['pagination' => 'tasks', 'user_id' => $userId])
            ->setMax($max)
            ->setOrder(TaskModel::TABLE.'.id')
            ->setAllowedOrders(self::ALLOWED_ORDERS)
            ->setQuery($query)
            ->setFormatter($this->taskListFormatter)
            ->calculateOnlyIf($this->request->getStringParam('pagination') === 'tasks');
    }
}
