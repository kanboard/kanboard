<?php

declare(strict_types=1);

namespace KanboardTests\units\Analytic;

use KanboardTests\units\Base;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\UserModel;
use Kanboard\Analytic\UserDistributionAnalytic;
use Kanboard\Core\Security\Role;

class UserDistributionAnalyticTest extends Base
{
    public function testBuild(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $userDistributionModel = new UserDistributionAnalytic($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test1']));

        $this->assertEquals(2, $userModel->create(['username' => 'user1']));
        $this->assertEquals(3, $userModel->create(['username' => 'user2']));
        $this->assertEquals(4, $userModel->create(['username' => 'user3']));
        $this->assertEquals(5, $userModel->create(['username' => 'user4']));

        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($projectUserRoleModel->addUser(1, 3, Role::PROJECT_MEMBER));
        $this->assertTrue($projectUserRoleModel->addUser(1, 4, Role::PROJECT_MEMBER));
        $this->assertTrue($projectUserRoleModel->addUser(1, 5, Role::PROJECT_MEMBER));

        $this->createTasks(0, 10, 1);
        $this->createTasks(2, 30, 1);
        $this->createTasks(3, 40, 1);
        $this->createTasks(4, 10, 1);
        $this->createTasks(5, 10, 1);

        $expected = [
            [
                'user' => 'Unassigned',
                'nb_tasks' => 10,
                'percentage' => 10.0,
            ],
            [
                'user' => 'user1',
                'nb_tasks' => 30,
                'percentage' => 30.0,
            ],
            [
                'user' => 'user2',
                'nb_tasks' => 40,
                'percentage' => 40.0,
            ],
            [
                'user' => 'user3',
                'nb_tasks' => 10,
                'percentage' => 10.0,
            ],
            [
                'user' => 'user4',
                'nb_tasks' => 10,
                'percentage' => 10.0,
            ]
        ];

        $this->assertEquals($expected, $userDistributionModel->build(1));
    }

    public function testBuildWithAssigneeNoLongerProjectMember(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $userDistributionModel = new UserDistributionAnalytic($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));

        $this->assertEquals(2, $userModel->create(['username' => 'user1']));
        $this->assertEquals(3, $userModel->create(['username' => 'user2', 'name' => 'User Two']));

        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($projectUserRoleModel->addUser(1, 3, Role::PROJECT_MEMBER));

        $this->createTasks(0, 1, 0);
        $this->createTasks(2, 2, 0);
        $this->createTasks(3, 1, 0);

        $this->assertTrue($projectUserRoleModel->removeUser(1, 3));

        $expected = [
            [
                'user' => 'Unassigned',
                'nb_tasks' => 1,
                'percentage' => 25.0,
            ],
            [
                'user' => 'User Two',
                'nb_tasks' => 1,
                'percentage' => 25.0,
            ],
            [
                'user' => 'user1',
                'nb_tasks' => 2,
                'percentage' => 50.0,
            ],
        ];

        $this->assertEquals($expected, $userDistributionModel->build(1));
    }

    public function testBuildWithUsersHavingTheSameName(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $userDistributionModel = new UserDistributionAnalytic($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));

        $this->assertEquals(2, $userModel->create(['username' => 'user1', 'name' => 'Same Name']));
        $this->assertEquals(3, $userModel->create(['username' => 'user2', 'name' => 'Same Name']));

        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($projectUserRoleModel->addUser(1, 3, Role::PROJECT_MEMBER));

        $this->createTasks(0, 1, 0);
        $this->createTasks(2, 3, 0);
        $this->createTasks(3, 1, 0);

        $expected = [
            [
                'user' => 'Same Name',
                'nb_tasks' => 3,
                'percentage' => 60.0,
            ],
            [
                'user' => 'Same Name',
                'nb_tasks' => 1,
                'percentage' => 20.0,
            ],
            [
                'user' => 'Unassigned',
                'nb_tasks' => 1,
                'percentage' => 20.0,
            ],
        ];

        $this->assertEquals($expected, $userDistributionModel->build(1));

        // The two users stay separate when one of them is no longer a project member
        $this->assertTrue($projectUserRoleModel->removeUser(1, 3));
        $this->assertEquals($expected, $userDistributionModel->build(1));
    }

    private function createTasks(int $user_id, int $nb_active, int $nb_inactive): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);

        for ($i = 0; $i < $nb_active; $i++) {
            $this->assertNotFalse($taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'owner_id' => $user_id, 'is_active' => 1]));
        }

        for ($i = 0; $i < $nb_inactive; $i++) {
            $this->assertNotFalse($taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'owner_id' => $user_id, 'is_active' => 0]));
        }
    }
}
