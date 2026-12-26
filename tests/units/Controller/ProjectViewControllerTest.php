<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\ProjectViewController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectNotificationTypeModel;
use KanboardTests\units\Base;

class ProjectViewControllerTest extends Base
{
    public function testUpdateNotificationsRejectsRequestWithoutCSRFToken(): void
    {
        $this->createProjectWithNotificationType();

        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], ['project_id' => 1]);
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();
        $this->container['response']->expects($this->never())->method('redirect');

        try {
            (new ProjectViewController($this->container))->updateNotifications();
            $this->fail('AccessForbiddenException was not thrown');
        } catch (AccessForbiddenException) {
        }

        $this->assertSame(['webhook'], $this->getNotificationTypes());
    }

    public function testUpdateNotificationsWithCSRFToken(): void
    {
        $this->createProjectWithNotificationType();

        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            ['project_id' => 1],
            [
                'csrf_token' => $this->container['token']->getCSRFToken(),
                'notification_types' => ['email' => 'Email'],
            ]
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();
        $this->container['response']->expects($this->once())->method('redirect');

        (new ProjectViewController($this->container))->updateNotifications();

        $this->assertSame(['email'], $this->getNotificationTypes());
    }

    private function createProjectWithNotificationType(): void
    {
        $this->assertEquals(1, (new ProjectModel($this->container))->create(['name' => 'Project']));
        $this->assertTrue($this->container['projectNotificationTypeModel']->saveSelectedTypes(1, ['webhook']));
    }

    private function getNotificationTypes(): array
    {
        return $this->container['db']
            ->table(ProjectNotificationTypeModel::TABLE)
            ->eq('project_id', 1)
            ->findAllByColumn('notification_type');
    }
}
