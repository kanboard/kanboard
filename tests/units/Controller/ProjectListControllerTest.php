<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\ProjectListController;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use KanboardTests\units\Base;

class ProjectListControllerTest extends Base
{
    public function testUnknownSortColumnFallsBackToProjectName(): void
    {
        $userId = $this->container['userModel']->create(['username' => 'viewer']);
        $_SESSION['user'] = $this->container['userModel']->getById($userId);
        foreach (['Beta', 'Alpha'] as $name) {
            $projectId = $this->container['projectModel']->create(['name' => $name]);
            $this->container['projectUserRoleModel']->addUser($projectId, $userId, Role::PROJECT_VIEWER);
        }

        $this->container['request']->setParams(['order' => 'nonexistent.column', 'direction' => 'DESC']);
        $this->container['response'] = $this->createMock(Response::class);
        $this->container['response']->expects($this->once())
            ->method('html')
            ->with($this->matchesRegularExpression('~>Alpha</a>.*>Beta</a>~s'));

        (new ProjectListController($this->container))->show();
    }
}
