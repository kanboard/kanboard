<?php

namespace KanboardTests\units\Controller;

use Kanboard\Controller\CronjobController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Model\ConfigModel;
use KanboardTests\units\Base;

class CronjobControllerTest extends Base
{
    public function testWrongTokenIsForbidden()
    {
        $this->buildRequest(array('token' => 'wrong'));

        $this->expectException(AccessForbiddenException::class);
        (new CronjobController($this->container))->run();
    }

    public function testEmptyWebhookTokenIsForbidden()
    {
        $configModel = new ConfigModel($this->container);
        $this->assertTrue($configModel->save(array('webhook_token' => '')));
        $this->buildRequest(array());

        $this->expectException(AccessForbiddenException::class);
        (new CronjobController($this->container))->run();
    }

    private function buildRequest(array $params)
    {
        $this->container['request'] = new Request($this->container, array('REQUEST_METHOD' => 'GET'), $params);
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs(array($this->container))
            ->onlyMethods(array('html'))
            ->getMock();

        $this->container['response']
            ->expects($this->never())
            ->method('html');
    }
}
