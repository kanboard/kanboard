<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\TaskListController;
use Kanboard\Core\Http\Response;
use KanboardTests\units\Base;

class TaskListControllerTest extends Base
{
    public function testOnlyValidSortingIsRemembered(): void
    {
        $_SESSION['user'] = $this->container['userModel']->getById(1);
        $projectId = $this->container['projectModel']->create(['name' => 'Project']);
        $this->container['taskCreationModel']->create(['project_id' => $projectId, 'title' => 'Task']);
        $this->container['response'] = $this->createStub(Response::class);
        $this->container['request']->setParams(['project_id' => $projectId]);
        $session = $this->container['userSession'];
        $controller = new TaskListController($this->container);

        $session->setListOrder($projectId, 'nonexistent.column', 'ASC');
        $controller->show();
        $this->assertSame(['tasks.id', 'DESC'], $session->getListOrder($projectId));

        $this->container['request']->setParams([
            'csrf_token' => $this->container['token']->getReusableCSRFToken(),
            'order' => 'column_name',
            'direction' => 'asc',
        ]);
        $controller->show();
        $this->assertSame(['column_name', 'ASC'], $session->getListOrder($projectId));

        $this->container['request']->setParams(['order' => 'users.username', 'direction' => 'DESC']);
        $controller->show();
        $this->assertSame(['column_name', 'ASC'], $session->getListOrder($projectId));
    }
}
