<?php

namespace KanboardTests\units\Controller;

use Kanboard\Controller\TaskInternalLinkController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskLinkModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class TaskInternalLinkControllerTest extends Base
{
    public function testEditLinkToAccessibleTask()
    {
        $this->createLinkedTasks();

        $html = null;
        $this->buildRequest(array('task_id' => 1, 'link_id' => 1));
        $this->container['response']
            ->expects($this->once())
            ->method('html')
            ->willReturnCallback(function ($data) use (&$html) {
                $html = $data;
            });

        (new TaskInternalLinkController($this->container))->edit();

        $this->assertStringContainsString('#2 - Task A2', $html);
    }

    public function testEditLinkToTaskOfInaccessibleProjectIsForbidden()
    {
        $this->createLinkedTasks();

        $this->buildRequest(array('task_id' => 1, 'link_id' => 3));
        $this->container['response']
            ->expects($this->never())
            ->method('html');

        $this->expectException(AccessForbiddenException::class);
        (new TaskInternalLinkController($this->container))->edit();
    }

    private function buildRequest(array $params)
    {
        $this->container['request'] = new Request($this->container, array('REQUEST_METHOD' => 'GET'), $params);
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs(array($this->container))
            ->onlyMethods(array('html'))
            ->getMock();
    }

    private function createLinkedTasks()
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskLinkModel = new TaskLinkModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(array('username' => 'member')));
        $this->assertEquals(1, $projectModel->create(array('name' => 'Project A')));
        $this->assertEquals(2, $projectModel->create(array('name' => 'Project B')));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertEquals(1, $taskCreationModel->create(array('project_id' => 1, 'title' => 'Task A1')));
        $this->assertEquals(2, $taskCreationModel->create(array('project_id' => 1, 'title' => 'Task A2')));
        $this->assertEquals(3, $taskCreationModel->create(array('project_id' => 2, 'title' => 'Task B1')));
        $this->assertEquals(1, $taskLinkModel->create(1, 2, 1));
        $this->assertEquals(3, $taskLinkModel->create(1, 3, 1));

        $_SESSION['user'] = $userModel->getById(2);
    }
}
