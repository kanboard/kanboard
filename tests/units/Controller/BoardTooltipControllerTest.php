<?php

namespace KanboardTests\units\Controller;

use Kanboard\Controller\BoardTooltipController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\SwimlaneModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskLinkModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class BoardTooltipControllerTest extends Base
{
    public function testTaskLinksDoNotExposeTasksOfInaccessibleProjects()
    {
        $this->createProjects();
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskLinkModel = new TaskLinkModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(array('username' => 'viewer')));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_VIEWER));
        $this->assertEquals(1, $taskCreationModel->create(array('project_id' => 1, 'title' => 'Task A1')));
        $this->assertEquals(2, $taskCreationModel->create(array('project_id' => 1, 'title' => 'Task A2')));
        $this->assertEquals(3, $taskCreationModel->create(array('project_id' => 2, 'title' => 'Task B1')));
        $this->assertNotFalse($taskLinkModel->create(1, 2, 1));
        $this->assertNotFalse($taskLinkModel->create(1, 3, 1));

        $_SESSION['user'] = $userModel->getById(2);
        $this->container['request'] = new Request($this->container, array('REQUEST_METHOD' => 'GET'), array('task_id' => 1));

        $html = null;
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs(array($this->container))
            ->onlyMethods(array('html'))
            ->getMock();
        $this->container['response']
            ->expects($this->once())
            ->method('html')
            ->willReturnCallback(function ($data) use (&$html) {
                $html = $data;
            });

        (new BoardTooltipController($this->container))->tasklinks();

        $this->assertStringContainsString('Task A2', $html);
        $this->assertStringNotContainsString('Task B1', $html);
        $this->assertStringNotContainsString('Project B', $html);
    }

    public function testSwimlaneFromAnotherProjectIsForbidden()
    {
        $this->createProjects();
        $swimlaneModel = new SwimlaneModel($this->container);
        $foreignSwimlane = $swimlaneModel->getFirstActiveSwimlane(2);

        $this->buildRequest(array('project_id' => 1, 'swimlane_id' => $foreignSwimlane['id']));

        $this->expectException(AccessForbiddenException::class);
        (new BoardTooltipController($this->container))->swimlane();
    }

    private function buildRequest(array $params)
    {
        $this->container['request'] = new Request($this->container, array('REQUEST_METHOD' => 'GET'), $params);
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs(array($this->container))
            ->onlyMethods(array('html'))
            ->getMock();

        $this->container['response']
            ->expects($this->never())
            ->method('html');
    }

    private function createProjects()
    {
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(array('name' => 'Project A')));
        $this->assertEquals(2, $projectModel->create(array('name' => 'Project B')));
    }
}
