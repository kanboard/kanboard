<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\FeedController;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\CommentModel;
use Kanboard\Model\ProjectActivityModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class FeedControllerTest extends Base
{
    public function testProjectFeedHidesRestrictedComments(): void
    {
        $this->createCommentEvents();
        $project = $this->container['projectModel']->getById(1);

        foreach ($this->getSessions() as $name => $session) {
            $_SESSION['user'] = $session;
            $xml = $this->renderFeed('project', $project['token']);

            $this->assertStringContainsString('Standard note', $xml, $name);
            $this->assertStringNotContainsString('Admin note', $xml, $name);
        }
    }

    public function testUserFeedHidesRestrictedComments(): void
    {
        $userModel = new UserModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);

        $this->createCommentEvents();
        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertTrue($userModel->enablePublicAccess(2));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $user = $userModel->getById(2);

        foreach ($this->getSessions() as $name => $session) {
            $_SESSION['user'] = $session;
            $xml = $this->renderFeed('user', $user['token']);

            $this->assertStringContainsString('Standard note', $xml, $name);
            $this->assertStringNotContainsString('Admin note', $xml, $name);
        }
    }

    private function getSessions(): array
    {
        return [
            'anonymous' => [],
            'signed-in admin' => ['id' => 1, 'role' => Role::APP_ADMIN, 'username' => 'admin'],
        ];
    }

    private function renderFeed(string $action, $token)
    {
        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], ['token' => $token]);

        $xml = null;
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['xml'])
            ->getMock();
        $this->container['response']
            ->expects($this->once())
            ->method('xml')
            ->willReturnCallback(function ($data) use (&$xml): void {
                $xml = $data;
            });

        (new FeedController($this->container))->$action();

        return $xml;
    }

    private function createCommentEvents(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);
        $projectActivityModel = new ProjectActivityModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Public project']));
        $this->assertTrue($projectModel->enablePublicAccess(1));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task']));
        $task = $taskFinderModel->getDetails(1);

        foreach ([Role::APP_USER => 'Standard note', Role::APP_ADMIN => 'Admin note'] as $visibility => $text) {
            $this->assertNotFalse($projectActivityModel->createEvent(1, 1, 1, CommentModel::EVENT_CREATE, [
                'task' => $task,
                'comment' => ['id' => 1, 'task_id' => 1, 'comment' => $text, 'visibility' => $visibility],
            ]));
        }
    }
}
