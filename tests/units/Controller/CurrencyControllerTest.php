<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\CurrencyController;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use KanboardTests\units\Base;

class CurrencyControllerTest extends Base
{
    public function testChangingTheCurrencyDoesNotSaveOtherSettings(): void
    {
        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            [],
            [
                'csrf_token' => $this->container['token']->getCSRFToken(),
                'application_currency' => 'EUR',
                'calendar_project_tasks' => '1 OR 1=1 OR 1',
            ],
            [],
            []
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();

        $this->container['response']
            ->expects($this->once())
            ->method('redirect');

        (new CurrencyController($this->container))->update();

        $this->assertEquals('EUR', $this->container['configModel']->getOption('application_currency'));
        $this->assertEquals('date_started', $this->container['configModel']->getOption('calendar_project_tasks'));
    }
}
