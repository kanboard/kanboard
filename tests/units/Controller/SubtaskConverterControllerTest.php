<?php

namespace KanboardTests\units\Controller;

use Kanboard\Controller\SubtaskConverterController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\SubtaskModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class SubtaskConverterControllerTest extends Base
{
    public function testSaveWithoutCSRFToken()
    {
        $this->createProject();
        $this->buildRequest(array('task_id' => 1, 'subtask_id' => 1), false);

        try {
            (new SubtaskConverterController($this->container))->save();
            $this->fail('The conversion must require a valid CSRF token');
        } catch (AccessForbiddenException $e) {
            $this->assertNotEmpty($this->container['subtaskModel']->getById(1));
            $this->assertEmpty($this->container['taskFinderModel']->getById(2));
        }
    }

    public function testSaveWithInvalidCSRFToken()
    {
        $this->createProject();
        $this->buildRequest(array('task_id' => 1, 'subtask_id' => 1, 'csrf_token' => 'invalid'), false);

        try {
            (new SubtaskConverterController($this->container))->save();
            $this->fail('The conversion must require a valid CSRF token');
        } catch (AccessForbiddenException $e) {
            $this->assertNotEmpty($this->container['subtaskModel']->getById(1));
            $this->assertEmpty($this->container['taskFinderModel']->getById(2));
        }
    }

    public function testSaveWithCSRFToken()
    {
        $this->createProject();
        $this->buildRequest(array(
            'task_id'    => 1,
            'subtask_id' => 1,
            'csrf_token' => $this->container['token']->getCSRFToken(),
        ), true);

        (new SubtaskConverterController($this->container))->save();

        $this->assertEmpty($this->container['subtaskModel']->getById(1));
        $this->assertEquals('Subtask', $this->container['taskFinderModel']->getById(2)['title']);
    }

    private function buildRequest(array $params, $expectRedirect)
    {
        $this->container['request'] = new Request($this->container, array('REQUEST_METHOD' => 'GET'), $params);

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs(array($this->container))
            ->onlyMethods(array('redirect', 'html'))
            ->getMock();

        $this->container['response']
            ->expects($expectRedirect ? $this->once() : $this->never())
            ->method('redirect');

        $this->container['response']
            ->expects($this->never())
            ->method('html');
    }

    private function createProject()
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $subtaskModel = new SubtaskModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(array('username' => 'member')));
        $this->assertEquals(1, $projectModel->create(array('name' => 'Project')));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertEquals(1, $taskCreationModel->create(array('project_id' => 1, 'column_id' => 1, 'title' => 'Task')));
        $this->assertEquals(1, $subtaskModel->create(array('task_id' => 1, 'title' => 'Subtask')));

        $_SESSION['user'] = array(
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'member',
        );
    }
}
