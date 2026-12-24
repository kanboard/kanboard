<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\ConfigController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use KanboardTests\units\Base;

class ConfigControllerTest extends Base
{
    public function testSaveRejectsRequestWithoutCSRFToken(): void
    {
        $this->assertTrue($this->container['configModel']->save([
            'disable_private_project' => 1,
            'subtask_restriction' => 1,
            'subtask_time_tracking' => 1,
            'password_reset' => 1,
            'notifications_enabled' => 1,
        ]));

        foreach (['project', 'application'] as $redirect) {
            $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], ['redirect' => $redirect]);
            $this->container['response'] = $this->getMockBuilder(Response::class)
                ->setConstructorArgs([$this->container])
                ->onlyMethods(['redirect', 'html'])
                ->getMock();
            $this->container['response']->expects($this->never())->method('redirect');
            $this->container['response']->expects($this->never())->method('html');

            try {
                (new ConfigController($this->container))->save();
                $this->fail('AccessForbiddenException was not thrown');
            } catch (AccessForbiddenException) {
            }
        }

        $this->assertEquals(1, $this->container['configModel']->getOption('disable_private_project'));
        $this->assertEquals(1, $this->container['configModel']->getOption('subtask_restriction'));
        $this->assertEquals(1, $this->container['configModel']->getOption('subtask_time_tracking'));
        $this->assertEquals(1, $this->container['configModel']->getOption('password_reset'));
        $this->assertEquals(1, $this->container['configModel']->getOption('notifications_enabled'));
    }

    public function testSaveWithCSRFToken(): void
    {
        $this->assertTrue($this->container['configModel']->save(['disable_private_project' => 1]));

        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            ['redirect' => 'project'],
            [
                'csrf_token' => $this->container['token']->getCSRFToken(),
                'subtask_restriction' => 1,
            ]
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();
        $this->container['response']->expects($this->once())->method('redirect');

        (new ConfigController($this->container))->save();

        $this->assertEquals(0, $this->container['configModel']->getOption('disable_private_project'));
        $this->assertEquals(1, $this->container['configModel']->getOption('subtask_restriction'));
    }
}
