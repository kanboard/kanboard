<?php

namespace Kanboard\Controller;

use Kanboard\Filter\TaskProjectFilter;
use Kanboard\Model\TaskModel;
use Kanboard\Pagination\TaskPagination;

/**
 * Task List Controller
 *
 * @package  Kanboard\Controller
 * @author   Frederic Guillot
 */
class TaskListController extends BaseController
{
    /**
     * Show list view for projects
     *
     * @access public
     */
    public function show()
    {
        $project = $this->getProject();
        $search = $this->helper->projectHeader->getSearchQuery($project);

        if ($this->request->getIntegerParam('show_subtasks') !== 0 ||
            $this->request->getIntegerParam('hide_subtasks') !== 0 ||
            $this->request->getStringParam('direction') !== '' ||
            $this->request->getStringParam('order') !== '') {
            $this->checkReusableGETCSRFParam();
        }

        if ($this->request->getIntegerParam('show_subtasks')) {
            session_set('subtaskListToggle', true);
        } elseif ($this->request->getIntegerParam('hide_subtasks')) {
            session_set('subtaskListToggle', false);
        }

        if ($this->userSession->hasSubtaskListActivated()) {
            $formatter = $this->taskListSubtaskFormatter;
        } else {
            $formatter = $this->taskListFormatter;
        }

        $paginator = $this->paginator
            ->setUrl('TaskListController', 'show', ['project_id' => $project['id'], 'csrf_token' => $this->token->getReusableCSRFToken()])
            ->setMax(30)
            ->setOrder(TaskModel::TABLE.'.id')
            ->setDirection('DESC')
            ->setAllowedOrders(TaskPagination::ALLOWED_ORDERS)
            ->applySorting(...$this->userSession->getListOrder($project['id']))
            ->setFormatter($formatter)
            ->setQuery(
                $this->taskLexer
                ->build($search)
                ->withFilter(new TaskProjectFilter($project['id']))
                ->getQuery()
            )
            ->calculate();

        $this->userSession->setListOrder($project['id'], ...$paginator->getSorting());

        $this->response->html($this->helper->layout->app('task_list/listing', [
            'project'     => $project,
            'title'       => $project['name'],
            'description' => $this->helper->projectHeader->getDescription($project),
            'paginator'   => $paginator,
        ]));
    }
}
