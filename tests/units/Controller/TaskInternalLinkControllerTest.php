<?php

declare(strict_types=1);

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
use PHPUnit\Framework\Attributes\DataProvider;

class TaskInternalLinkControllerTest extends Base
{
    public function testEditLinkToAccessibleTask(): void
    {
        $this->createLinkedTasks();

        $html = null;
        $this->buildRequest(['task_id' => 1, 'link_id' => 1]);
        $this->container['response']
            ->expects($this->once())
            ->method('html')
            ->willReturnCallback(function ($data) use (&$html): void {
                $html = $data;
            });

        (new TaskInternalLinkController($this->container))->edit();

        $this->assertStringContainsString('#2 - Task A2', $html);
    }

    public function testEditLinkToTaskOfInaccessibleProjectIsForbidden(): void
    {
        $this->createLinkedTasks();

        $this->buildRequest(['task_id' => 1, 'link_id' => 3]);
        $this->container['response']
            ->expects($this->never())
            ->method('html');

        $this->expectException(AccessForbiddenException::class);
        (new TaskInternalLinkController($this->container))->edit();
    }

    public function testMemberOfBothProjectsCanCreateLink(): void
    {
        $this->createLinkedTasks(Role::PROJECT_MEMBER);
        $this->buildFormRequest(['task_id' => 2], ['opposite_task_id' => 3, 'link_id' => 1], true);

        (new TaskInternalLinkController($this->container))->save();

        $this->assertEquals([[1, 2], [2, 1], [1, 3], [3, 1], [2, 3], [3, 2]], $this->getLinkedTaskIds());
    }

    public function testMemberOfBothProjectsCanUpdateLink(): void
    {
        $this->createLinkedTasks(Role::PROJECT_MEMBER);
        $this->buildFormRequest(['task_id' => 1, 'link_id' => 3], ['opposite_task_id' => 3, 'link_id' => 2], true);

        (new TaskInternalLinkController($this->container))->update();

        $this->assertEquals(2, (new TaskLinkModel($this->container))->getById(3)['link_id']);
    }

    public function testMemberOfBothProjectsCanRemoveLink(): void
    {
        $this->createLinkedTasks(Role::PROJECT_MEMBER);
        $this->buildRemoveRequest(true);

        (new TaskInternalLinkController($this->container))->remove();

        $this->assertEquals([[1, 2], [2, 1]], $this->getLinkedTaskIds());
    }

    #[DataProvider('readOnlyRoleProvider')]
    public function testCreateLinkRequiresMemberRoleInOppositeProject(?string $role): void
    {
        $this->createLinkedTasks($role);
        $this->buildFormRequest(['task_id' => 2], ['opposite_task_id' => 3, 'link_id' => 1]);

        $this->assertAccessForbidden('save');
    }

    #[DataProvider('readOnlyRoleProvider')]
    public function testUpdateLinkRequiresMemberRoleInNewOppositeProject(?string $role): void
    {
        $this->createLinkedTasks($role);
        $this->buildFormRequest(['task_id' => 1, 'link_id' => 1], ['opposite_task_id' => 3, 'link_id' => 2]);

        $this->assertAccessForbidden('update');
    }

    #[DataProvider('readOnlyRoleProvider')]
    public function testUpdateLinkRequiresMemberRoleInCurrentOppositeProject(?string $role): void
    {
        $this->createLinkedTasks($role);
        $this->buildFormRequest(['task_id' => 1, 'link_id' => 3], ['opposite_task_id' => 2, 'link_id' => 2]);

        $this->assertAccessForbidden('update');
    }

    #[DataProvider('readOnlyRoleProvider')]
    public function testEditAndConfirmRequireMemberRoleInOppositeProject(?string $role): void
    {
        $this->createLinkedTasks($role);
        $this->buildRequest(['task_id' => 1, 'link_id' => 3]);
        $this->container['response']
            ->expects($this->never())
            ->method('html');

        $this->assertAccessForbidden('edit');
        $this->assertAccessForbidden('confirm');
    }

    #[DataProvider('readOnlyRoleProvider')]
    public function testRemoveLinkRequiresMemberRoleInOppositeProject(?string $role): void
    {
        $this->createLinkedTasks($role);
        $this->buildRemoveRequest();

        $this->assertAccessForbidden('remove');
    }

    public static function readOnlyRoleProvider(): array
    {
        return [
            'viewer' => [Role::PROJECT_VIEWER],
            'no role' => [null],
        ];
    }

    private function assertAccessForbidden(string $action): void
    {
        $links = $this->getLinkedTaskIds();

        try {
            (new TaskInternalLinkController($this->container))->$action();
        } catch (AccessForbiddenException) {
            $this->assertEquals($links, $this->getLinkedTaskIds());
            return;
        }

        $this->fail('AccessForbiddenException was not thrown');
    }

    private function getLinkedTaskIds(): array
    {
        $links = $this->container['db']->table(TaskLinkModel::TABLE)->asc('id')->findAll();

        return array_map(fn (array $link) => [(int) $link['task_id'], (int) $link['opposite_task_id']], $links);
    }

    private function buildFormRequest(array $params, array $values, bool $expectRedirect = false): void
    {
        $values['csrf_token'] = $this->container['token']->getCSRFToken();
        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'POST'], $params, $values);
        $this->mockRedirect($expectRedirect);
    }

    private function buildRemoveRequest(bool $expectRedirect = false): void
    {
        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], [
            'task_id' => 1,
            'link_id' => 3,
            'csrf_token' => $this->container['token']->getCSRFToken(),
        ]);
        $this->mockRedirect($expectRedirect);
    }

    private function mockRedirect(bool $expectRedirect): void
    {
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();
        $this->container['response']
            ->expects($expectRedirect ? $this->once() : $this->never())
            ->method('redirect');
    }

    private function buildRequest(array $params): void
    {
        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], $params);
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['html'])
            ->getMock();
    }

    private function createLinkedTasks(?string $oppositeProjectRole = null): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskLinkModel = new TaskLinkModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'member']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Project B']));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task A1']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task A2']));
        $this->assertEquals(3, $taskCreationModel->create(['project_id' => 2, 'title' => 'Task B1']));
        $this->assertEquals(1, $taskLinkModel->create(1, 2, 1));
        $this->assertEquals(3, $taskLinkModel->create(1, 3, 1));

        if ($oppositeProjectRole !== null) {
            $this->assertTrue($projectUserRoleModel->addUser(2, 2, $oppositeProjectRole));
        }

        $_SESSION['user'] = $userModel->getById(2);
    }
}
