<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\UserAjaxController;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class UserAjaxControllerTest extends Base
{
    public function testMentionWithProjectId(): void
    {
        $this->createProject();

        $this->assertSame(['alice'], $this->getMentionedUsernames('1'));
    }

    public function testMentionWithNonCanonicalProjectId(): void
    {
        $this->createProject();

        // These values skip the project access check, the project must not be resolved from them
        foreach (['1.0', ' 1', '1e0', '1abc'] as $project_id) {
            $this->assertSame([], $this->getMentionedUsernames($project_id), $project_id);
        }
    }

    private function getMentionedUsernames($project_id): array
    {
        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'GET'],
            ['project_id' => $project_id, 'search' => 'a']
        );

        $result = new \ArrayObject();

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['json'])
            ->getMock();

        $this->container['response']
            ->expects($this->once())
            ->method('json')
            ->willReturnCallback(function (array $data) use ($result): void {
                $result->exchangeArray($data);
            });

        $controller = new UserAjaxController($this->container);
        $controller->mention();

        return array_column($result->getArrayCopy(), 'value');
    }

    private function createProject(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'alice']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Private team project']));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
    }
}
