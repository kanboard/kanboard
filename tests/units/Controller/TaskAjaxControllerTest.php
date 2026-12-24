<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\TaskAjaxController;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;
use PHPUnit\Framework\Attributes\DataProvider;

class TaskAjaxControllerTest extends Base
{
    public function testAutocompleteOnlySuggestsTasksOfProjectsWithMemberRole(): void
    {
        $this->createTasks([Role::PROJECT_VIEWER, Role::PROJECT_MEMBER, Role::PROJECT_MANAGER]);

        $this->assertSame(['Task 2', 'Task 3'], $this->getSuggestedTitles());
    }

    public function testAutocompleteWithOnlyReadOnlyProjects(): void
    {
        $this->createTasks([Role::PROJECT_VIEWER]);

        $this->assertSame([], $this->getSuggestedTitles());
    }

    public function testAutocompleteUsesEffectiveRolesInActiveProjects(): void
    {
        $this->createTasks([Role::PROJECT_VIEWER, null, null, 'Custom Role', Role::PROJECT_MANAGER, null]);
        $this->assertTrue($this->container['projectModel']->disable(5));
        $this->assertTrue($this->container['projectModel']->disable(6));
        $this->assertEquals(1, $this->container['groupModel']->create('Editors'));
        $this->assertEquals(2, $this->container['groupModel']->create('Readers'));
        $this->assertTrue($this->container['groupMemberModel']->addUser(1, 2));
        $this->assertTrue($this->container['groupMemberModel']->addUser(2, 2));

        $groups = $this->container['projectGroupRoleModel'];
        $this->assertTrue($groups->addGroup(1, 1, Role::PROJECT_MANAGER));
        $this->assertTrue($groups->addGroup(2, 2, Role::PROJECT_VIEWER));
        $this->assertTrue($groups->addGroup(2, 1, Role::PROJECT_MEMBER));
        $this->assertTrue($groups->addGroup(3, 2, Role::PROJECT_VIEWER));
        $this->assertTrue($groups->addGroup(6, 1, Role::PROJECT_MEMBER));

        $this->assertSame(['Task 2', 'Task 4'], $this->getSuggestedTitles());
    }

    #[DataProvider('projectCountProvider')]
    public function testAutocompleteLoadsRolesInTwoQueriesRegardlessOfProjectCount(int $count): void
    {
        $this->createTasks(array_fill(0, $count, Role::PROJECT_MEMBER));
        $statements = $this->container['db']->getStatementHandler();
        $before = $statements->getNbQueries();

        $this->assertCount($count, $this->getSuggestedTitles());
        // Two role queries and one task search.
        $this->assertSame(3, $statements->getNbQueries() - $before);
    }

    public static function projectCountProvider(): array
    {
        return [[1], [10]];
    }

    private function getSuggestedTitles(): array
    {
        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], ['term' => 'Task']);

        $tasks = null;
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['json'])
            ->getMock();
        $this->container['response']
            ->expects($this->once())
            ->method('json')
            ->willReturnCallback(function (array $data) use (&$tasks): void {
                $tasks = $data;
            });

        (new TaskAjaxController($this->container))->autocomplete();

        return array_column($tasks, 'title');
    }

    private function createTasks(array $roles): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'member']));

        foreach ($roles as $index => $role) {
            $projectId = $index + 1;
            $this->assertEquals($projectId, $projectModel->create(['name' => 'Project '.$projectId]));
            if ($role === 'Custom Role') {
                $this->assertNotFalse($this->container['projectRoleModel']->create($projectId, $role));
            }
            if ($role !== null) {
                $this->assertTrue($projectUserRoleModel->addUser($projectId, 2, $role));
            }
            $this->assertEquals($projectId, $taskCreationModel->create(['project_id' => $projectId, 'title' => 'Task '.$projectId]));
        }

        $_SESSION['user'] = $userModel->getById(2);
    }
}
