<?php

namespace Kanboard\Pagination;

use Kanboard\Core\Base;
use Kanboard\Core\Paginator;
use Kanboard\Model\UserModel;

/**
 * Class UserPagination
 *
 * @package Kanboard\Pagination
 * @author  Frederic Guillot
 */
class UserPagination extends Base
{
    public const ALLOWED_ORDERS = [
        'users.id', 'users.username', 'users.name', 'users.email', 'users.is_ldap_user',
        'users.role', 'users.twofactor_activated', 'users.is_active',
    ];

    /**
     * Get user listing pagination
     *
     * @access public
     * @return Paginator
     */
    public function getListingPaginator()
    {
        return $this->paginator
            ->setUrl('UserListController', 'show')
            ->setMax(30)
            ->setOrder(UserModel::TABLE.'.username')
            ->setAllowedOrders(self::ALLOWED_ORDERS)
            ->setQuery($this->userModel->getQuery())
            ->calculate();
    }
}
