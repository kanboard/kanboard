<?php

namespace KanboardTests\units\Controller;

use Kanboard\Controller\ExternalTaskViewController;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use KanboardTests\units\Base;

class ExternalTaskViewControllerTest extends Base
{
    public function testShowEscapesProviderError(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));
        $this->assertEquals(1, $taskCreationModel->create([
            'project_id'        => 1,
            'title'             => 'External task',
            'external_provider' => '<style>body{}</style>',
            'external_uri'      => 'https://example.org/issue/1',
        ]));

        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], ['task_id' => 1]);

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['html'])
            ->getMock();

        $this->container['response']
            ->expects($this->once())
            ->method('html')
            ->with($this->callback(function ($html) {
                return str_contains($html, '&lt;style&gt;body{}&lt;/style&gt;') && ! str_contains($html, '<style>');
            }));

        $controller = new ExternalTaskViewController($this->container);
        $controller->show();
    }
}
