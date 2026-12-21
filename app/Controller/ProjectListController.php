<?php

namespace Kanboard\Controller;

use Kanboard\Pagination\ProjectPagination;

/**
 * Class ProjectListController
 *
 * @package Kanboard\Controller
 * @author  Frederic Guillot
 */
class ProjectListController extends BaseController
{
    /**
     * List of projects
     *
     * @access public
     */
    public function show()
    {
        if ($this->userSession->isAdmin()) {
            $projectIds = $this->projectModel->getAllIds();
        } else {
            $projectIds = $this->projectPermissionModel->getProjectIds($this->userSession->getId());
        }

        $query = $this->projectModel->getQueryByProjectIds($projectIds);
        $search = $this->request->getStringParam('search');

        if ($search !== '') {
            $query->ilike('projects.name', '%' . $search . '%');
        }

        $paginator = $this->paginator
            ->setUrl('ProjectListController', 'show')
            ->setMax(20)
            ->setOrder('projects.name')
            ->setAllowedOrders(ProjectPagination::ALLOWED_ORDERS)
            ->setQuery($query)
            ->calculate();

        $this->response->html($this->helper->layout->app('project_list/listing', [
            'paginator'   => $paginator,
            'title'       => t('Projects') . ' (' . $paginator->getTotal() . ')',
            'values'      => ['search' => $search],
        ]));
    }
}
