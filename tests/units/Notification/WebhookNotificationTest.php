<?php

declare(strict_types=1);

namespace KanboardTests\units\Notification;

use KanboardTests\units\Base;
use Kanboard\Core\Http\Client;
use Kanboard\Model\ConfigModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskModel;
use Kanboard\Model\TaskModificationModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Subscriber\NotificationSubscriber;
use Psr\Log\LoggerInterface;

class WebhookNotificationTest extends Base
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->container['httpClient'] = $this
            ->getMockBuilder(Client::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['get', 'getJson', 'postJson', 'postJsonAsync', 'postForm', 'postFormAsync', 'withPrivateNetworksBlocked'])
            ->getMock();

        $this->container['blockedHttpClient'] = $this
            ->getMockBuilder(Client::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['postJson'])
            ->getMock();

        $this->container['httpClient']
            ->method('withPrivateNetworksBlocked')
            ->willReturn($this->container['blockedHttpClient']);

        $this->container['httpClient']
            ->expects($this->never())
            ->method('postJson');
    }

    public function testTaskCreation(): void
    {
        $configModel = new ConfigModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $this->container['dispatcher']->addSubscriber(new NotificationSubscriber($this->container));

        $configModel->save(['webhook_url' => 'http://localhost/?task-creation']);

        $this->container['blockedHttpClient']
            ->expects($this->once())
            ->method('postJson')
            ->with($this->stringContains('http://localhost/?task-creation&token='), $this->anything());

        $projectId = $projectModel->create(['name' => 'test']);
        $this->assertNotFalse($projectId);
        $this->assertNotFalse($taskCreationModel->create(['project_id' => $projectId, 'title' => 'test']));
    }

    public function testTaskCreationPayloadContainsTags(): void
    {
        $configModel = new ConfigModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $this->container['dispatcher']->addSubscriber(new NotificationSubscriber($this->container));

        $configModel->save(['webhook_url' => 'https://example.com/webhook']);

        $payload = null;
        $this->container['blockedHttpClient']
            ->expects($this->once())
            ->method('postJson')
            ->willReturnCallback(function ($url, $data) use (&$payload): void {
                $payload = $data;
            });

        $projectId = $projectModel->create(['name' => 'test']);
        $this->assertNotFalse($taskCreationModel->create([
            'project_id' => $projectId,
            'title' => 'test',
            'tags' => ['tag1', 'tag2'],
        ]));

        $this->assertSame(TaskModel::EVENT_CREATE, $payload['event_name']);
        $this->assertTagRows([
            ['id' => 1, 'name' => 'tag1', 'color_id' => null],
            ['id' => 2, 'name' => 'tag2', 'color_id' => null],
        ], $payload['event_data']['task']['tags']);
    }

    public function testTaskUpdatePayloadContainsTags(): void
    {
        $configModel = new ConfigModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskModificationModel = new TaskModificationModel($this->container);

        $configModel->save(['webhook_url' => 'https://example.com/webhook']);
        $projectId = $projectModel->create(['name' => 'test']);
        $taskId = $taskCreationModel->create([
            'project_id' => $projectId,
            'title' => 'test',
            'tags' => ['tag1'],
        ]);

        $this->container['dispatcher']->addSubscriber(new NotificationSubscriber($this->container));

        $payload = null;
        $this->container['blockedHttpClient']
            ->expects($this->once())
            ->method('postJson')
            ->willReturnCallback(function ($url, $data) use (&$payload): void {
                $payload = $data;
            });

        $this->assertTrue($taskModificationModel->update(['id' => $taskId, 'tags' => ['tag2']]));

        $expectedTags = [
            ['id' => 2, 'name' => 'tag2', 'color_id' => null],
        ];
        $this->assertSame(TaskModel::EVENT_UPDATE, $payload['event_name']);
        $this->assertTagRows($expectedTags, $payload['event_data']['task']['tags']);
        $this->assertTagRows($expectedTags, $payload['event_data']['changes']['tags']);
    }

    public function testNoWebhookWhenTagsAreUnchangedInDifferentOrder(): void
    {
        $configModel = new ConfigModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskModificationModel = new TaskModificationModel($this->container);

        $configModel->save(['webhook_url' => 'https://example.com/webhook']);
        $projectId = $projectModel->create(['name' => 'test']);
        $taskId = $taskCreationModel->create([
            'project_id' => $projectId,
            'title' => 'test',
            'tags' => ['tag1', 'tag2'],
        ]);

        $this->container['dispatcher']->addSubscriber(new NotificationSubscriber($this->container));

        $this->container['blockedHttpClient']
            ->expects($this->never())
            ->method('postJson');

        $this->assertTrue($taskModificationModel->update(['id' => $taskId, 'tags' => ['tag2', 'tag1']]));
    }

    public function testWebhookBlockedForPrivateNetwork(): void
    {
        $configModel = new ConfigModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $this->container['dispatcher']->addSubscriber(new NotificationSubscriber($this->container));

        $this->container['blockedHttpClient']
            ->expects($this->never())
            ->method('postJson');

        $this->container['httpClient'] = new Client($this->container);

        $this->container['logger'] = $this->createMock(LoggerInterface::class);
        $this->container['logger']
            ->expects($this->once())
            ->method('info')
            ->with($this->stringStartsWith('HttpClient: blocked request to private network (http://[::ffff:169.254.169.254]/latest/meta-data/?token='));

        $this->container['logger']
            ->expects($this->never())
            ->method('error');

        $configModel->save(['webhook_url' => 'http://[::ffff:169.254.169.254]/latest/meta-data/']);

        $projectId = $projectModel->create(['name' => 'test']);
        $this->assertNotFalse($projectId);
        $this->assertNotFalse($taskCreationModel->create(['project_id' => $projectId, 'title' => 'test']));
    }

    public function testWebhookDisablesRedirects(): void
    {
        $configModel = new ConfigModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $this->container['dispatcher']->addSubscriber(new NotificationSubscriber($this->container));

        $configModel->save(['webhook_url' => 'https://example.com/webhook']);

        $this->container['blockedHttpClient']
            ->expects($this->once())
            ->method('postJson')
            ->with(
                $this->stringContains('https://example.com/webhook'),
                $this->anything(),
                $this->identicalTo([]),
                $this->identicalTo(false),
                $this->identicalTo(false)
            );

        $projectId = $projectModel->create(['name' => 'test']);
        $this->assertNotFalse($projectId);
        $this->assertNotFalse($taskCreationModel->create(['project_id' => $projectId, 'title' => 'test']));
    }

    private function assertTagRows(array $expectedTags, array $actualTags): void
    {
        usort($expectedTags, function (array $left, array $right): int {
            return $left['id'] <=> $right['id'];
        });
        usort($actualTags, function (array $left, array $right): int {
            return $left['id'] <=> $right['id'];
        });

        $this->assertEquals($expectedTags, $actualTags);
    }
}
