<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\CronjobController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Model\ConfigModel;
use KanboardTests\units\Base;

class CronjobControllerTest extends Base
{
    public function testWrongTokenIsForbidden(): void
    {
        $this->buildRequest(['token' => 'wrong']);

        $this->expectException(AccessForbiddenException::class);
        (new CronjobController($this->container))->run();
    }

    public function testEmptyWebhookTokenIsForbidden(): void
    {
        $configModel = new ConfigModel($this->container);
        $this->assertTrue($configModel->save(['webhook_token' => '']));
        $this->buildRequest([]);

        $this->expectException(AccessForbiddenException::class);
        (new CronjobController($this->container))->run();
    }

    private function buildRequest(array $params): void
    {
        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], $params);
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['html'])
            ->getMock();

        $this->container['response']
            ->expects($this->never())
            ->method('html');
    }
}
