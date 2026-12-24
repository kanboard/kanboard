<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\FileViewerController;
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

class FileViewerControllerTest extends Base
{
    public function testDownloadTaskFileWithTheProjectIdOfAnotherProject(): void
    {
        $this->createFixtures();
        $this->buildRequest(['project_id' => 1, 'task_id' => 1, 'file_id' => 1]);
        $this->expectNoDownload();

        $controller = new FileViewerController($this->container);

        $this->expectException(PageNotFoundException::class);
        $controller->download();
    }

    public function testDownloadTaskFileWithTheProjectIdOfTheTask(): void
    {
        $this->createFixtures();
        $this->buildRequest(['project_id' => 2, 'task_id' => 1, 'file_id' => 1]);
        $this->expectDownload();

        $controller = new FileViewerController($this->container);
        $controller->download();
    }

    public function testDownloadTaskFileWithoutProjectId(): void
    {
        $this->createFixtures();
        $this->buildRequest(['task_id' => 1, 'file_id' => 1]);
        $this->expectDownload();

        $controller = new FileViewerController($this->container);
        $controller->download();
    }

    public function testDownloadProjectFileWithoutProjectId(): void
    {
        $this->createFixtures();

        $projectFileModel = new ProjectFileModel($this->container);
        $this->assertEquals(1, $projectFileModel->create(2, 'contract.txt', 'projects/2/contract.txt', 42));

        $this->buildRequest(['file_id' => 1]);
        $this->expectNoDownload();

        $controller = new FileViewerController($this->container);

        $this->expectException(PageNotFoundException::class);
        $controller->download();
    }

    public function testBrowserSandboxesSvgFile(): void
    {
        $this->createFixtures();

        $taskFileModel = new TaskFileModel($this->container);
        $this->assertEquals(2, $taskFileModel->create(1, 'drawing.svg', 'tasks/1/drawing.svg', 42));

        $this->buildRequest(['task_id' => 1, 'file_id' => 2]);

        $this->container['response']
            ->expects($this->once())
            ->method('withContentSecurityPolicy')
            ->with([
                'default-src' => "'none'",
                'style-src' => "'unsafe-inline'",
                'img-src' => 'data:',
                'sandbox' => '',
            ]);

        $this->container['objectStorage']
            ->expects($this->once())
            ->method('output')
            ->with('tasks/1/drawing.svg');

        $controller = new FileViewerController($this->container);
        $controller->browser();
    }

    public function testBrowserDoesNotSandboxPdfFile(): void
    {
        $this->createFixtures();

        $taskFileModel = new TaskFileModel($this->container);
        $this->assertEquals(2, $taskFileModel->create(1, 'manual.pdf', 'tasks/1/manual.pdf', 42));

        $this->buildRequest(['task_id' => 1, 'file_id' => 2]);

        $this->container['response']
            ->expects($this->never())
            ->method('withContentSecurityPolicy');

        $this->container['objectStorage']
            ->expects($this->once())
            ->method('output')
            ->with('tasks/1/manual.pdf');

        $controller = new FileViewerController($this->container);
        $controller->browser();
    }

    private function expectDownload(): void
    {
        $this->container['response']
            ->expects($this->once())
            ->method('withFileDownload')
            ->with('secret.txt');

        $this->container['objectStorage']
            ->expects($this->once())
            ->method('output')
            ->with('tasks/1/secret.txt');
    }

    private function expectNoDownload(): void
    {
        $this->container['response']
            ->expects($this->never())
            ->method('withFileDownload');

        $this->container['objectStorage']
            ->expects($this->never())
            ->method('output');
    }

    private function buildRequest(array $params): void
    {
        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], $params);

        $this->container['response'] = $this
            ->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['withFileDownload', 'withContentSecurityPolicy', 'send'])
            ->getMock();

        $this->container['objectStorage'] = $this
            ->getMockBuilder(FileStorage::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['output'])
            ->getMock();
    }

    private function createFixtures(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFileModel = new TaskFileModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'bob']));

        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Project B']));

        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 2, 'title' => 'Task B']));
        $this->assertEquals(1, $taskFileModel->create(1, 'secret.txt', 'tasks/1/secret.txt', 42));

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'bob',
        ];
    }
}
