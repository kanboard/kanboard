<?php

namespace KanboardTests\units\Controller;

use Kanboard\Controller\SubtaskRestrictionController;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\SubtaskModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class SubtaskRestrictionControllerTest extends Base
{
    public function testSaveIgnoresForgedSubtaskId()
    {
        $this->createProjects();
        $this->buildRequest(array('id' => 3, 'status' => SubtaskModel::STATUS_DONE));

        $controller = new SubtaskRestrictionController($this->container);
        $controller->save();

        $this->assertSubtaskStatus(1, SubtaskModel::STATUS_DONE);
        $this->assertSubtaskStatus(2, SubtaskModel::STATUS_INPROGRESS);
        $this->assertSubtaskStatus(3, SubtaskModel::STATUS_TODO);
    }

    public function testSaveWithInvalidStatus()
    {
        $this->createProjects();
        $this->buildRequest(array('id' => 1, 'status' => SubtaskModel::STATUS_INPROGRESS));

        $controller = new SubtaskRestrictionController($this->container);
        $controller->save();

        $this->assertSubtaskStatus(1, SubtaskModel::STATUS_INPROGRESS);
        $this->assertSubtaskStatus(2, SubtaskModel::STATUS_TODO);
    }

    private function assertSubtaskStatus($subtask_id, $status)
    {
        $subtask = $this->container['subtaskModel']->getById($subtask_id);
        $this->assertEquals($status, $subtask['status']);
    }

    private function buildRequest(array $values)
    {
        $values['csrf_token'] = $this->container['token']->getCSRFToken();

        $this->container['request'] = new Request(
            $this->container,
            array('REQUEST_METHOD' => 'POST'),
            array('task_id' => 1, 'subtask_id' => 2),
            $values
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs(array($this->container))
            ->onlyMethods(array('redirect'))
            ->getMock();

        $this->container['response']
            ->expects($this->once())
            ->method('redirect');
    }

    private function createProjects()
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $subtaskModel = new SubtaskModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(array('username' => 'member')));
        $this->assertEquals(3, $userModel->create(array('username' => 'victim')));

        $this->assertEquals(1, $projectModel->create(array('name' => 'Project A')));
        $this->assertEquals(2, $projectModel->create(array('name' => 'Project B')));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($projectUserRoleModel->addUser(2, 3, Role::PROJECT_MEMBER));

        $this->assertEquals(1, $taskCreationModel->create(array('project_id' => 1, 'title' => 'Task A')));
        $this->assertEquals(2, $taskCreationModel->create(array('project_id' => 2, 'title' => 'Task B')));

        $this->assertEquals(1, $subtaskModel->create(array('task_id' => 1, 'title' => 'In progress', 'user_id' => 2, 'status' => SubtaskModel::STATUS_INPROGRESS)));
        $this->assertEquals(2, $subtaskModel->create(array('task_id' => 1, 'title' => 'Todo', 'user_id' => 2)));
        $this->assertEquals(3, $subtaskModel->create(array('task_id' => 2, 'title' => 'Victim', 'user_id' => 3)));

        $_SESSION['user'] = array(
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'member',
        );
    }
}
