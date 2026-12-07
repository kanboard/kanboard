<?php

namespace KanboardTests\units\Controller;

use Kanboard\Controller\ProjectRoleRestrictionController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectRoleModel;
use Kanboard\Model\ProjectRoleRestrictionModel;
use KanboardTests\units\Base;

class ProjectRoleRestrictionControllerTest extends Base
{
    public function testSave()
    {
        $this->createProjects();
        $this->buildRequest(array('role_id' => 1), $this->once());

        (new ProjectRoleRestrictionController($this->container))->save();

        $restrictions = (new ProjectRoleRestrictionModel($this->container))->getAll(1);
        $this->assertCount(1, $restrictions);
        $this->assertEquals(1, $restrictions[0]['role_id']);
    }

    public function testSaveWithRoleOfAnotherProjectIsForbidden()
    {
        $this->createProjects();
        $this->buildRequest(array('role_id' => 2), $this->never());

        $this->expectException(AccessForbiddenException::class);
        (new ProjectRoleRestrictionController($this->container))->save();
    }

    public function testSaveWithoutRoleIsForbidden()
    {
        $this->createProjects();
        $this->buildRequest(array(), $this->never());

        $this->expectException(AccessForbiddenException::class);
        (new ProjectRoleRestrictionController($this->container))->save();
    }

    private function buildRequest(array $values, $redirectExpectation)
    {
        $this->container['request'] = new Request(
            $this->container,
            array('REQUEST_METHOD' => 'POST'),
            array('project_id' => 1),
            $values + array(
                'csrf_token' => $this->container['token']->getCSRFToken(),
                'project_id' => 1,
                'rule' => ProjectRoleRestrictionModel::RULE_TASK_CREATION,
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
