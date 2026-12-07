<?php

namespace KanboardTests\units\Controller;

use Kanboard\Controller\TaskViewController;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskLinkModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class TaskViewControllerTest extends Base
{
    public function testShowDoesNotExposeLinksToInaccessibleProjects()
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskLinkModel = new TaskLinkModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(array('username' => 'viewer')));
        $this->assertEquals(1, $projectModel->create(array('name' => 'Project A')));
        $this->assertEquals(2, $projectModel->create(array('name' => 'Private project', 'is_private' => 1)));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_VIEWER));
        $this->assertEquals(1, $taskCreationModel->create(array('project_id' => 1, 'title' => 'Task A1')));
        $this->assertEquals(2, $taskCreationModel->create(array('project_id' => 1, 'title' => 'Task A2')));
        $this->assertEquals(3, $taskCreationModel->create(array('project_id' => 2, 'title' => 'Private task')));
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

        (new TaskViewController($this->container))->show();

        $this->assertStringContainsString('Task A2', $html);
        $this->assertStringNotContainsString('Private task', $html);
        $this->assertStringNotContainsString('Private project', $html);
    }

    public function testPublicTaskDoesNotExposeLinksToOtherProjects()
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskLinkModel = new TaskLinkModel($this->container);

        $this->assertEquals(1, $projectModel->create(array('name' => 'Public project')));
        $this->assertEquals(2, $projectModel->create(array('name' => 'Private project')));
        $this->assertTrue($projectModel->enablePublicAccess(1));
        $this->assertEquals(1, $taskCreationModel->create(array('project_id' => 1, 'title' => 'Public task')));
        $this->assertEquals(2, $taskCreationModel->create(array('project_id' => 2, 'title' => 'Private task')));
        $this->assertNotFalse($taskLinkModel->create(1, 2, 1));

        $project = $projectModel->getById(1);
        $this->container['request'] = new Request($this->container, array('REQUEST_METHOD' => 'GET'), array(
            'task_id' => 1,
            'token' => $project['token'],
        ));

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

        (new TaskViewController($this->container))->readonly();

        $this->assertStringContainsString('Public task', $html);
        $this->assertStringNotContainsString('Private task', $html);
        $this->assertStringNotContainsString('Private project', $html);
    }
}
