<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\ColumnMoveRestrictionController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Model\ColumnMoveRestrictionModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectRoleModel;
use KanboardTests\units\Base;

class ColumnMoveRestrictionControllerTest extends Base
{
    public function testSave(): void
    {
        $this->createProjects();
        $this->buildRequest(1, 1, 2, $this->once());

        (new ColumnMoveRestrictionController($this->container))->save();

        $restrictions = (new ColumnMoveRestrictionModel($this->container))->getAll(1);
        $this->assertCount(1, $restrictions);
        $this->assertEquals(1, $restrictions[0]['src_column_id']);
        $this->assertEquals(2, $restrictions[0]['dst_column_id']);
    }

    public function testSaveWithSourceColumnOfAnotherProjectIsForbidden(): void
    {
        $this->createProjects();
        $this->buildRequest(1, 5, 2, $this->never());

        $this->expectException(AccessForbiddenException::class);
        (new ColumnMoveRestrictionController($this->container))->save();
    }

    public function testSaveWithDestinationColumnOfAnotherProjectIsForbidden(): void
    {
        $this->createProjects();
        $this->buildRequest(1, 1, 5, $this->never());

        $this->expectException(AccessForbiddenException::class);
        (new ColumnMoveRestrictionController($this->container))->save();
    }

    public function testSaveWithRoleOfAnotherProjectIsForbidden(): void
    {
        $this->createProjects();
        $this->buildRequest(2, 1, 2, $this->never());

        $this->expectException(AccessForbiddenException::class);
        (new ColumnMoveRestrictionController($this->container))->save();
    }

    private function buildRequest(int $roleId, int $srcColumnId, int $dstColumnId, $redirectExpectation): void
    {
        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            ['project_id' => 1],
            [
                'csrf_token' => $this->container['token']->getCSRFToken(),
                'project_id' => 1,
                'role_id' => $roleId,
                'src_column_id' => $srcColumnId,
                'dst_column_id' => $dstColumnId,
            ]
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();

        $this->container['response']
            ->expects($redirectExpectation)
            ->method('redirect');
    }

    private function createProjects(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Project B']));
        $this->assertEquals(1, $projectRoleModel->create(1, 'Role A'));
        $this->assertEquals(2, $projectRoleModel->create(2, 'Role B'));
    }
}
