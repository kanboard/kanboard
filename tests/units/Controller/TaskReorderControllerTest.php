<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\TaskReorderController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ColumnMoveRestrictionModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectRoleModel;
use Kanboard\Model\ProjectRoleRestrictionModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class TaskReorderControllerTest extends Base
{
    public function testReorderColumnAsProjectMember(): void
    {
        $this->createProject(Role::PROJECT_MEMBER, [2, 3, 0]);
        $this->buildRequest('redirect');

        (new TaskReorderController($this->container))->reorderColumn();

        $this->assertEquals([1 => 1, 2 => 2, 3 => 3], $this->getPositions());
    }

    public function testReorderColumnWithTaskMoveRestriction(): void
    {
        $this->createProject('Custom Role', [2, 3, 0]);
        $this->assertEquals(1, (new ProjectRoleRestrictionModel($this->container))->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_MOVE));
        $this->buildRequest();

        $this->assertReorderIsForbidden();
    }

    public function testReorderColumnWithColumnMoveRestrictionOnOtherColumns(): void
    {
        $this->createProject('Custom Role', [2, 2, 2]);
        $this->assertEquals(1, (new ColumnMoveRestrictionModel($this->container))->create(1, 1, 2, 3));
        $this->buildRequest();

        $this->assertReorderIsForbidden();
    }

    public function testReorderColumnWithOnlyAssignedRestrictionAndTaskOfAnotherUser(): void
    {
        $this->createProject('Custom Role', [2, 3, 2]);
        $this->assertEquals(1, (new ColumnMoveRestrictionModel($this->container))->create(1, 1, 1, 2, true));
        $this->buildRequest();

        $this->assertReorderIsForbidden();
    }

    public function testReorderColumnWithOnlyAssignedRestrictionAndOwnTasks(): void
    {
        $this->createProject('Custom Role', [2, 2, 2]);
        $this->assertEquals(1, (new ColumnMoveRestrictionModel($this->container))->create(1, 1, 1, 2, true));
        $this->buildRequest('redirect');

        (new TaskReorderController($this->container))->reorderColumn();

        $this->assertEquals([1 => 1, 2 => 2, 3 => 3], $this->getPositions());
    }

    private function assertReorderIsForbidden(): void
    {
        try {
            (new TaskReorderController($this->container))->reorderColumn();
            $this->fail('AccessForbiddenException was not thrown');
        } catch (AccessForbiddenException) {
        }

        $this->assertEquals([1 => 3, 2 => 2, 3 => 1], $this->getPositions());
    }

    private function getPositions(): array
    {
        return $this->container['db']->hashtable(TaskModel::TABLE)->asc('id')->getAll('id', 'position');
    }

    private function buildRequest($responseMethod = null): void
    {
        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], [
            'project_id'  => 1,
            'column_id'   => 1,
            'swimlane_id' => 1,
            'sort'        => 'id',
            'direction'   => 'asc',
            'csrf_token'  => $this->container['token']->getCSRFToken(),
        ]);

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();

        $this->container['response']
            ->expects($responseMethod === 'redirect' ? $this->once() : $this->never())
            ->method('redirect');
    }

    private function createProject($role, array $ownerIds): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(3, $userModel->create(['username' => 'other']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Project']));

        if ($role === 'Custom Role') {
            $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        }

        $this->assertTrue($projectUserRoleModel->addUser(1, 2, $role));
        $this->assertTrue($projectUserRoleModel->addUser(1, 3, Role::PROJECT_MEMBER));

        foreach ($ownerIds as $index => $ownerId) {
            $taskId = $index + 1;
            $this->assertEquals($taskId, $taskCreationModel->create(['project_id' => 1, 'column_id' => 1, 'title' => 'Task '.$taskId, 'owner_id' => $ownerId]));
            $this->container['db']->table(TaskModel::TABLE)->eq('id', $taskId)->update(['position' => count($ownerIds) - $index]);
        }

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'user',
        ];
    }
}
