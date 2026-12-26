<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\TaskViewController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Controller\PageNotFoundException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskLinkModel;
use Kanboard\Model\TaskStatusModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class TaskViewControllerTest extends Base
{
    public function testShowDoesNotExposeLinksToInaccessibleProjects(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskLinkModel = new TaskLinkModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'viewer']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Private project', 'is_private' => 1]));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_VIEWER));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task A1']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task A2']));
        $this->assertEquals(3, $taskCreationModel->create(['project_id' => 2, 'title' => 'Private task']));
        $this->assertNotFalse($taskLinkModel->create(1, 2, 1));
        $this->assertNotFalse($taskLinkModel->create(1, 3, 1));

        $_SESSION['user'] = $userModel->getById(2);
        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], ['task_id' => 1]);

        $html = null;
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['html'])
            ->getMock();
        $this->container['response']
            ->expects($this->once())
            ->method('html')
            ->willReturnCallback(function ($data) use (&$html): void {
                $html = $data;
            });

        (new TaskViewController($this->container))->show();

        $this->assertStringContainsString('Task A2', $html);
        $this->assertStringNotContainsString('Private task', $html);
        $this->assertStringNotContainsString('Private project', $html);
    }

    public function testShowOnlyOffersToChangeLinksToProjectsWithMemberRole(): void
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
        $this->assertTrue($projectUserRoleModel->addUser(2, 2, Role::PROJECT_VIEWER));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task A1']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task A2']));
        $this->assertEquals(3, $taskCreationModel->create(['project_id' => 2, 'title' => 'Task B1']));
        $this->assertEquals(1, $taskLinkModel->create(1, 2, 1));
        $this->assertEquals(3, $taskLinkModel->create(1, 3, 1));

        $_SESSION['user'] = $userModel->getById(2);
        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], ['task_id' => 1]);

        $html = null;
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['html'])
            ->getMock();
        $this->container['response']
            ->expects($this->once())
            ->method('html')
            ->willReturnCallback(function ($data) use (&$html): void {
                $html = $data;
            });

        (new TaskViewController($this->container))->show();

        $this->assertStringContainsString('Task B1', $html);

        foreach (['edit', 'confirm'] as $action) {
            $url = 'controller=TaskInternalLinkController&amp;action='.$action.'&amp;link_id=';
            $this->assertStringContainsString($url.'1&amp;', $html);
            $this->assertStringNotContainsString($url.'3&amp;', $html);
        }
    }

    public function testPublicTaskDoesNotExposeLinksToOtherProjects(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskLinkModel = new TaskLinkModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Public project']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Private project']));
        $this->assertTrue($projectModel->enablePublicAccess(1));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Public task']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 2, 'title' => 'Private task']));
        $this->assertNotFalse($taskLinkModel->create(1, 2, 1));

        $html = $this->renderPublicTask(1, $projectModel->getById(1)['token']);

        $this->assertStringContainsString('Public task', $html);
        $this->assertStringNotContainsString('Private task', $html);
        $this->assertStringNotContainsString('Private project', $html);
    }

    public function testPublicTaskDoesNotExposeLinksToClosedTasks(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskLinkModel = new TaskLinkModel($this->container);
        $taskStatusModel = new TaskStatusModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Public project']));
        $this->assertTrue($projectModel->enablePublicAccess(1));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Open task']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'Linked open task']));
        $this->assertEquals(3, $taskCreationModel->create(['project_id' => 1, 'title' => 'Linked closed task']));
        $this->assertNotFalse($taskLinkModel->create(1, 2, 1));
        $this->assertNotFalse($taskLinkModel->create(1, 3, 1));
        $this->assertTrue($taskStatusModel->close(3));

        $html = $this->renderPublicTask(1, $projectModel->getById(1)['token']);

        $this->assertStringContainsString('Linked open task', $html);
        $this->assertStringNotContainsString('Linked closed task', $html);
    }

    public function testPublicTaskRejectsClosedTask(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskStatusModel = new TaskStatusModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Public project']));
        $this->assertTrue($projectModel->enablePublicAccess(1));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Closed task']));
        $this->assertTrue($taskStatusModel->close(1));

        $this->expectException(PageNotFoundException::class);
        $this->renderPublicTask(1, $projectModel->getById(1)['token'], false);
    }

    public function testPublicTaskRejectsTaskFromAnotherProject(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Public project']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Private project']));
        $this->assertTrue($projectModel->enablePublicAccess(1));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 2, 'title' => 'Private task']));

        $this->expectException(PageNotFoundException::class);
        $this->renderPublicTask(1, $projectModel->getById(1)['token'], false);
    }

    public function testPublicTaskRejectsUnknownTask(): void
    {
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Public project']));
        $this->assertTrue($projectModel->enablePublicAccess(1));

        $this->expectException(PageNotFoundException::class);
        $this->renderPublicTask(42, $projectModel->getById(1)['token'], false);
    }

    public function testPublicTaskRejectsInvalidToken(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Public project']));
        $this->assertTrue($projectModel->enablePublicAccess(1));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Open task']));

        $this->expectException(AccessForbiddenException::class);
        $this->renderPublicTask(1, 'invalid', false);
    }

    private function renderPublicTask(int $taskId, $token, bool $expectRender = true)
    {
        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], [
            'task_id' => $taskId,
            'token' => $token,
        ]);

        $html = null;
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['html'])
            ->getMock();
        $this->container['response']
            ->expects($expectRender ? $this->once() : $this->never())
            ->method('html')
            ->willReturnCallback(function ($data) use (&$html): void {
                $html = $data;
            });

        (new TaskViewController($this->container))->readonly();

        return $html;
    }
}
