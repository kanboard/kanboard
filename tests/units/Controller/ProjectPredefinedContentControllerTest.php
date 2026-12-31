<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\ProjectPredefinedContentController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Model\ProjectModel;
use KanboardTests\units\Base;

class ProjectPredefinedContentControllerTest extends Base
{
    public function testUpdateRejectsRequestWithoutCSRFToken(): void
    {
        $this->assertEquals(1, (new ProjectModel($this->container))->create(['name' => 'Project', 'predefined_email_subjects' => 'Subject A']));

        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], ['project_id' => 1]);
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect', 'html'])
            ->getMock();
        $this->container['response']->expects($this->never())->method('redirect');
        $this->container['response']->expects($this->never())->method('html');

        try {
            (new ProjectPredefinedContentController($this->container))->update();
            $this->fail('AccessForbiddenException was not thrown');
        } catch (AccessForbiddenException) {
        }

        $this->assertSame('Subject A', $this->container['projectModel']->getById(1)['predefined_email_subjects']);
    }

    public function testUpdateWithCSRFToken(): void
    {
        $this->assertEquals(1, (new ProjectModel($this->container))->create(['name' => 'Project', 'predefined_email_subjects' => 'Subject A']));

        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            ['project_id' => 1],
            [
                'csrf_token' => $this->container['token']->getCSRFToken(),
                'predefined_email_subjects' => 'Subject B',
            ]
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();
        $this->container['response']->expects($this->once())->method('redirect');

        (new ProjectPredefinedContentController($this->container))->update();

        $this->assertSame('Subject B', $this->container['projectModel']->getById(1)['predefined_email_subjects']);
    }
}
