<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\ProjectTagController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Model\ProjectModel;
use KanboardTests\units\Base;

class ProjectTagControllerTest extends Base
{
    public function testUpdateSettingsRejectsRequestWithoutCSRFToken(): void
    {
        $this->assertEquals(1, (new ProjectModel($this->container))->create(['name' => 'Project']));

        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], ['project_id' => 1]);
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();
        $this->container['response']->expects($this->never())->method('redirect');

        try {
            (new ProjectTagController($this->container))->updateSettings();
            $this->fail('AccessForbiddenException was not thrown');
        } catch (AccessForbiddenException) {
        }

        $this->assertEquals(1, $this->container['projectModel']->getById(1)['enable_global_tags']);
    }

    public function testUpdateSettingsWithCSRFToken(): void
    {
        $this->assertEquals(1, (new ProjectModel($this->container))->create(['name' => 'Project']));

        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            ['project_id' => 1],
            ['csrf_token' => $this->container['token']->getCSRFToken()]
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();
        $this->container['response']->expects($this->once())->method('redirect');

        (new ProjectTagController($this->container))->updateSettings();

        $this->assertEquals(0, $this->container['projectModel']->getById(1)['enable_global_tags']);
    }
}
