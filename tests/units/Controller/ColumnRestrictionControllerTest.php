<?php

namespace KanboardTests\units\Controller;

use Kanboard\Controller\ColumnRestrictionController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Model\ColumnRestrictionModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectRoleModel;
use KanboardTests\units\Base;

class ColumnRestrictionControllerTest extends Base
{
    public function testSave()
    {
        $this->createProjects();
        $this->buildRequest(1, 1, $this->once());

        (new ColumnRestrictionController($this->container))->save();

        $restrictions = (new ColumnRestrictionModel($this->container))->getAll(1);
        $this->assertCount(1, $restrictions);
        $this->assertEquals(1, $restrictions[0]['column_id']);
    }

    public function testSaveWithColumnOfAnotherProjectIsForbidden()
    {
        $this->createProjects();
        $this->buildRequest(1, 5, $this->never());

        $this->expectException(AccessForbiddenException::class);
        (new ColumnRestrictionController($this->container))->save();
    }

    public function testSaveWithRoleOfAnotherProjectIsForbidden()
    {
        $this->createProjects();
        $this->buildRequest(2, 1, $this->never());

        $this->expectException(AccessForbiddenException::class);
        (new ColumnRestrictionController($this->container))->save();
    }

    private function buildRequest($roleId, $columnId, $redirectExpectation)
    {
        $this->container['request'] = new Request(
            $this->container,
            array('REQUEST_METHOD' => 'POST'),
            array('project_id' => 1),
            array(
                'csrf_token' => $this->container['token']->getCSRFToken(),
                'project_id' => 1,
                'role_id' => $roleId,
                'column_id' => $columnId,
                'rule' => ColumnRestrictionModel::RULE_ALLOW_TASK_CREATION,
            )
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs(array($this->container))
            ->onlyMethods(array('redirect'))
            ->getMock();

        $this->container['response']
            ->expects($redirectExpectation)
            ->method('redirect');
    }

    private function createProjects()
    {
        $projectModel = new ProjectModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(array('name' => 'Project A')));
        $this->assertEquals(2, $projectModel->create(array('name' => 'Project B')));
        $this->assertEquals(1, $projectRoleModel->create(1, 'Role A'));
        $this->assertEquals(2, $projectRoleModel->create(2, 'Role B'));
    }
}
