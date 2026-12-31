<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\ProjectFileController;
use Kanboard\Core\Controller\PageNotFoundException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\ObjectStorage\FileStorage;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectFileModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFileModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class ProjectFileControllerTest extends Base
{
    public function testRemoveProjectFile(): void
    {
        $this->createFixtures();
        $this->buildRequest(['project_id' => 1, 'file_id' => 2], true);

        $this->container['response']
            ->expects($this->once())
            ->method('redirect')
            ->with($this->container['helper']->url->to('ProjectOverviewController', 'show', ['project_id' => 1]));

        $this->container['objectStorage']
            ->expects($this->once())
            ->method('remove')
            ->with('projects/1/notes.txt');

        $controller = new ProjectFileController($this->container);
        $controller->remove();

        $this->assertEmpty($this->container['projectFileModel']->getById(2));
        $this->assertNotEmpty($this->container['projectFileModel']->getById(1));
    }

    public function testRemoveProjectFileOfAnotherProject(): void
    {
        $this->createFixtures();
        $this->buildRequest(['project_id' => 1, 'file_id' => 1], true);
        $this->expectNoRemoval();

        $controller = new ProjectFileController($this->container);

        try {
            $controller->remove();
            $this->fail('PageNotFoundException was not thrown');
        } catch (PageNotFoundException $e) {
        }

        $this->assertNotEmpty($this->container['projectFileModel']->getById(1));
    }

    public function testRemoveProjectFileOfAnotherProjectWithTaskFileOfTheSameId(): void
    {
        $this->createFixtures();
        $this->buildRequest(['project_id' => 1, 'task_id' => 1, 'file_id' => 1], true);
        $this->expectNoRemoval();

        $controller = new ProjectFileController($this->container);

        try {
            $controller->remove();
            $this->fail('PageNotFoundException was not thrown');
        } catch (PageNotFoundException $e) {
        }

        $this->assertNotEmpty($this->container['projectFileModel']->getById(1));
        $this->assertNotEmpty($this->container['taskFileModel']->getById(1));
    }

    public function testConfirm(): void
    {
        $this->createFixtures();
        $this->buildRequest(['project_id' => 1, 'file_id' => 2]);

        $this->container['response']
            ->expects($this->once())
            ->method('html')
            ->with($this->stringContains('notes.txt'));

        $this->container['objectStorage']
            ->expects($this->never())
            ->method('remove');

        $controller = new ProjectFileController($this->container);
        $controller->confirm();
    }

    public function testConfirmWithTaskFileOfTheSameId(): void
    {
        $this->createFixtures();
        $this->buildRequest(['project_id' => 1, 'task_id' => 1, 'file_id' => 1]);

        $this->container['response']
            ->expects($this->never())
            ->method('html');

        $this->container['objectStorage']
            ->expects($this->never())
            ->method('remove');

        $controller = new ProjectFileController($this->container);

        $this->expectException(PageNotFoundException::class);
        $controller->confirm();
    }

    private function expectNoRemoval(): void
    {
        $this->container['response']
            ->expects($this->never())
            ->method('redirect');

        $this->container['objectStorage']
            ->expects($this->never())
            ->method('remove');
    }

    private function buildRequest(array $params, bool $withCsrfToken = false): void
    {
        if ($withCsrfToken) {
            $params['csrf_token'] = $this->container['token']->getCSRFToken();
        }

        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], $params);

        $this->container['response'] = $this
            ->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect', 'html'])
            ->getMock();

        $this->container['objectStorage'] = $this
            ->getMockBuilder(FileStorage::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['remove'])
            ->getMock();
    }

    private function createFixtures(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectFileModel = new ProjectFileModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFileModel = new TaskFileModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'bob']));

        $this->assertEquals(1, $projectModel->create(['name' => 'Bob Project'], 2, true));
        $this->assertEquals(2, $projectModel->create(['name' => 'Secret Project']));

        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Bob Task']));
        $this->assertEquals(1, $taskFileModel->create(1, 'bob.txt', 'tasks/1/bob.txt', 42));

        $this->assertEquals(1, $projectFileModel->create(2, 'contract.txt', 'projects/2/contract.txt', 42));
        $this->assertEquals(2, $projectFileModel->create(1, 'notes.txt', 'projects/1/notes.txt', 42));

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'bob',
        ];
    }
}
