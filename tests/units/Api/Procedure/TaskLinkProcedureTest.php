<?php

declare(strict_types=1);

namespace KanboardTests\units\Api\Procedure;

use JsonRPC\Exception\AccessDeniedException;
use Kanboard\Api\Procedure\TaskLinkProcedure;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskLinkModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;
use PHPUnit\Framework\Attributes\DataProvider;

class TaskLinkProcedureTest extends Base
{
    public function testGetAllTaskLinksHidesTasksOfInaccessibleProjectsForUsers(): void
    {
        $this->createLinkedTasks();
        $_SESSION['user'] = (new UserModel($this->container))->getById(2);

        $links = (new TaskLinkProcedure($this->container))->getAllTaskLinks(1);

        $this->assertCount(1, $links);
        $this->assertEquals(2, $links[0]['task_id']);
        $this->assertEquals('Task A2', $links[0]['title']);
    }

    public function testGetAllTaskLinksReturnsEveryLinkWithApplicationCredentials(): void
    {
        $this->createLinkedTasks();

        $links = (new TaskLinkProcedure($this->container))->getAllTaskLinks(1);

        $this->assertCount(2, $links);
    }

    #[DataProvider('writableRoleProvider')]
    public function testCanChangeLinksWithWriteAccessToBothProjects(string $role): void
    {
        $this->createTasksInTwoProjects($role);
        $procedure = new TaskLinkProcedure($this->container);

        $this->assertEquals(1, $procedure->createTaskLink(1, 3, 1));
        $this->assertEquals(3, $procedure->getAllTaskLinks(1)[0]['task_id']);
        $this->assertEquals(3, $procedure->getTaskLinkById(1)['opposite_task_id']);
        $this->assertTrue($procedure->updateTaskLink(1, 1, 2, 1));
        $this->assertEquals([[1, 2], [2, 1]], $this->getLinkedTaskIds());
        $this->assertTrue($procedure->updateTaskLink(1, 1, 3, 1));
        $this->assertEquals([[1, 3], [3, 1]], $this->getLinkedTaskIds());
        $this->assertTrue($procedure->removeTaskLink(1));
        $this->assertEmpty($this->getLinkedTaskIds());
    }

    public static function writableRoleProvider(): array
    {
        return [
            'member' => [Role::PROJECT_MEMBER],
            'manager' => [Role::PROJECT_MANAGER],
            'custom role' => ['Custom Role'],
        ];
    }

    public function testApplicationCredentialsCanManageLinksWithoutAUserSession(): void
    {
        $this->createTasksInTwoProjects(null);
        unset($_SESSION['user']);
        $procedure = new TaskLinkProcedure($this->container);

        $this->assertEquals(1, $procedure->createTaskLink(1, 3, 1));
        $this->assertEquals(3, $procedure->getTaskLinkById(1)['opposite_task_id']);
        $this->assertTrue($procedure->updateTaskLink(1, 1, 3, 2));
        $this->assertTrue($procedure->removeTaskLink(1));
        $this->assertEmpty($this->getLinkedTaskIds());
    }

    public function testAdministratorCanManageLinksWithoutRoleInOppositeProject(): void
    {
        $this->createTasksInTwoProjects(null);
        $_SESSION['user']['role'] = Role::APP_ADMIN;
        $procedure = new TaskLinkProcedure($this->container);

        $this->assertEquals(1, $procedure->createTaskLink(1, 3, 1));
        $this->assertEquals(3, $procedure->getTaskLinkById(1)['opposite_task_id']);
        $this->assertTrue($procedure->updateTaskLink(1, 1, 2, 1));
        $this->assertEquals([[1, 2], [2, 1]], $this->getLinkedTaskIds());
        $this->assertTrue($procedure->updateTaskLink(1, 1, 3, 1));
        $this->assertEquals([[1, 3], [3, 1]], $this->getLinkedTaskIds());
        $this->assertTrue($procedure->removeTaskLink(1));
        $this->assertEmpty($this->getLinkedTaskIds());
    }

    public function testViewerInSourceProjectCannotManageLinks(): void
    {
        $this->createTasksInTwoProjects(Role::PROJECT_VIEWER);
        $this->assertEquals(1, (new TaskLinkModel($this->container))->create(3, 1, 1));

        $this->assertAccessDenied(fn ($procedure) => $procedure->createTaskLink(3, 2, 1));
        $this->assertAccessDenied(fn ($procedure) => $procedure->updateTaskLink(1, 3, 2, 1));
        $this->assertAccessDenied(fn ($procedure) => $procedure->removeTaskLink(1));
        $this->assertEquals([[3, 1], [1, 3]], $this->getLinkedTaskIds());
    }

    #[DataProvider('readOnlyRoleProvider')]
    public function testCreateTaskLinkRequiresMemberRoleInOppositeProject(?string $role): void
    {
        $this->createTasksInTwoProjects($role);

        $this->assertAccessDenied(fn ($procedure) => $procedure->createTaskLink(1, 3, 1));
        $this->assertEmpty($this->getLinkedTaskIds());
    }

    #[DataProvider('readOnlyRoleProvider')]
    public function testUpdateTaskLinkRequiresMemberRoleInNewOppositeProject(?string $role): void
    {
        $this->createTasksInTwoProjects($role);
        $this->assertEquals(1, (new TaskLinkModel($this->container))->create(1, 2, 1));

        $this->assertAccessDenied(fn ($procedure) => $procedure->updateTaskLink(1, 1, 3, 1));
        $this->assertEquals([[1, 2], [2, 1]], $this->getLinkedTaskIds());
    }

    #[DataProvider('readOnlyRoleProvider')]
    public function testUpdateTaskLinkRequiresMemberRoleInCurrentOppositeProject(?string $role): void
    {
        $this->createTasksInTwoProjects($role);
        $this->assertEquals(1, (new TaskLinkModel($this->container))->create(1, 3, 1));

        $this->assertAccessDenied(fn ($procedure) => $procedure->updateTaskLink(1, 1, 2, 1));
        $this->assertEquals([[1, 3], [3, 1]], $this->getLinkedTaskIds());
    }

    #[DataProvider('readOnlyRoleProvider')]
    public function testRemoveTaskLinkRequiresMemberRoleInOppositeProject(?string $role): void
    {
        $this->createTasksInTwoProjects($role);
        $this->assertEquals(1, (new TaskLinkModel($this->container))->create(1, 3, 1));

        $this->assertAccessDenied(fn ($procedure) => $procedure->removeTaskLink(1));
        $this->assertEquals([[1, 3], [3, 1]], $this->getLinkedTaskIds());
    }

    public function testUpdateTaskLinkOfAnotherTaskReturnsFalse(): void
    {
        $this->createTasksInTwoProjects(null);
        $this->assertEquals(4, (new TaskCreationModel($this->container))->create(['project_id' => 2, 'title' => 'Task B2']));
        $this->assertEquals(1, (new TaskLinkModel($this->container))->create(3, 4, 1));

        $this->assertFalse((new TaskLinkProcedure($this->container))->updateTaskLink(1, 1, 2, 1));
        $this->assertEquals([[3, 4], [4, 3]], $this->getLinkedTaskIds());
    }

    public function testGetTaskLinkByIdRequiresAccessToOppositeProject(): void
    {
        $this->createTasksInTwoProjects(null);
        $this->assertEquals(1, (new TaskLinkModel($this->container))->create(1, 3, 1));

        $this->assertAccessDenied(fn ($procedure) => $procedure->getTaskLinkById(1));
    }

    public function testGetMissingLinkIsDenied(): void
    {
        $this->createTasksInTwoProjects(Role::PROJECT_MEMBER);
        $this->expectException(AccessDeniedException::class);
        $this->expectExceptionMessage('Project Not Found');
        (new TaskLinkProcedure($this->container))->getTaskLinkById(999);
    }

    public function testGetTaskLinkByIdWithViewerRoleInOppositeProject(): void
    {
        $this->createTasksInTwoProjects(Role::PROJECT_VIEWER);
        $this->assertEquals(1, (new TaskLinkModel($this->container))->create(1, 3, 1));

        $this->assertEquals(3, (new TaskLinkProcedure($this->container))->getTaskLinkById(1)['opposite_task_id']);
    }

    public static function readOnlyRoleProvider(): array
    {
        return [
            'viewer' => [Role::PROJECT_VIEWER],
            'no role' => [null],
        ];
    }

    private function assertAccessDenied(callable $callback): void
    {
        try {
            $callback(new TaskLinkProcedure($this->container));
        } catch (AccessDeniedException $e) {
            $this->assertEquals('Project Access Denied', $e->getMessage());
            return;
        }

        $this->fail('AccessDeniedException was not thrown');
    }

    private function getLinkedTaskIds(): array
    {
        $links = $this->container['db']->table(TaskLinkModel::TABLE)->asc('id')->findAll();

        return array_map(fn (array $link) => [(int) $link['task_id'], (int) $link['opposite_task_id']], $links);
    }

    private function createTasksInTwoProjects(?string $oppositeProjectRole): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'member']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Project B']));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task A1']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task A2']));
        $this->assertEquals(3, $taskCreationModel->create(['project_id' => 2, 'title' => 'Task B1']));

        if ($oppositeProjectRole === 'Custom Role') {
            $this->assertNotFalse($this->container['projectRoleModel']->create(2, $oppositeProjectRole));
        }

        if ($oppositeProjectRole !== null) {
            $this->assertTrue($projectUserRoleModel->addUser(2, 2, $oppositeProjectRole));
        }

        $_SESSION['user'] = $userModel->getById(2);
    }

    private function createLinkedTasks(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskLinkModel = new TaskLinkModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'viewer']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Project B']));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_VIEWER));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task A1']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task A2']));
        $this->assertEquals(3, $taskCreationModel->create(['project_id' => 2, 'title' => 'Task B1']));
        $this->assertNotFalse($taskLinkModel->create(1, 2, 1));
        $this->assertNotFalse($taskLinkModel->create(1, 3, 1));
    }
}
