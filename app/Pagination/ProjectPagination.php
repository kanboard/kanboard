<?php

namespace Kanboard\Pagination;

use Kanboard\Core\Base;
use Kanboard\Core\Paginator;
use Kanboard\Model\ProjectModel;

/**
 * Class ProjectPagination
 *
 * @package Kanboard\Pagination
 * @author  Frederic Guillot
 */
class ProjectPagination extends Base
{
    public const ALLOWED_ORDERS = [
        'projects.id', 'projects.name', 'projects.is_active', 'projects.start_date',
        'projects.end_date', 'projects.is_public', 'projects.is_private',
    ];

    /**
     * Get dashboard pagination
     *
     * @access public
     * @param  integer $user_id
     * @param  string  $method
     * @param  integer $max
     * @return Paginator
     */
    public function getDashboardPaginator($user_id, $method, $max)
    {
        $query = $this->projectModel->getQueryColumnStats($this->projectPermissionModel->getActiveProjectIds($user_id));
        $this->hook->reference('pagination:dashboard:project:query', $query);

        return $this->paginator
            ->setUrl('DashboardController', $method, ['pagination' => 'projects', 'user_id' => $user_id])
            ->setMax($max)
            ->setOrder(ProjectModel::TABLE.'.name')
            ->setAllowedOrders(self::ALLOWED_ORDERS)
            ->setQuery($query)
            ->calculateOnlyIf($this->request->getStringParam('pagination') === 'projects');
    }
}
