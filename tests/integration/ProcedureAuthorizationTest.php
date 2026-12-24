<?php

declare(strict_types=1);

namespace KanboardTests\integration;

class ProcedureAuthorizationTest extends BaseProcedureTest
{
    public function testApiCredentialDoNotHaveAccessToUserCredentialProcedure(): void
    {
        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->app->getMe();
    }

    public function testUserCredentialDoNotHaveAccessToAdminProcedures(): void
    {
        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->getUser(1);
    }

    public function testManagerCredentialDoNotHaveAccessToAdminProcedures(): void
    {
        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->getAllProjects();
    }

    public function testUserCredentialDoNotHaveAccessToManagerProcedures(): void
    {
        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->createProject('Team project creation are only for app managers');
    }

    public function testAppManagerCanCreateTeamProject(): void
    {
        $this->assertNotFalse($this->manager->createProject('Team project created by app manager'));
    }

    public function testAdminManagerCanCreateTeamProject(): void
    {
        $projectId = $this->admin->createProject('Team project created by admin');
        $this->assertNotFalse($projectId);

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->assertNotNull($this->manager->getProjectById($projectId));
    }

    public function testProjectManagerCanUpdateHisProject(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Team project can be updated',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);
        $this->assertEquals('project-manager', $this->app->getProjectUserRole($projectId, $this->managerUserId));
        $this->assertNotNull($this->manager->getProjectById($projectId));

        $this->assertTrue($this->manager->updateProject($projectId, 'My team project have been updated'));
    }

    public function testProjectAuthorizationForbidden(): void
    {
        $projectId = $this->manager->createProject('A team project without members');
        $this->assertNotFalse($projectId);

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->getProjectById($projectId);
    }

    public function testProjectLookupDoesNotRevealInaccessibleProjects(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'A hidden team project',
            'identifier' => 'HIDDENPROJECT',
            'email' => 'hidden-project@localhost',
        ]);
        $this->assertNotFalse($projectId);

        $this->assertNotFalse($this->app->getProjectByName('A hidden team project'));
        $this->assertFalse($this->user->getProjectByName('A hidden team project'));
        $this->assertFalse($this->user->getProjectByName('An inexisting project'));
        $this->assertFalse($this->user->getProjectByIdentifier('HIDDENPROJECT'));
        $this->assertFalse($this->user->getProjectByIdentifier('INEXISTINGPROJECT'));
        $this->assertFalse($this->user->getProjectByEmail('hidden-project@localhost'));
        $this->assertFalse($this->user->getProjectByEmail('inexisting-project@localhost'));
    }

    public function testProjectLookupGranted(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'A visible team project',
            'identifier' => 'VISIBLEPROJECT',
            'email' => 'visible-project@localhost',
            'owner_id' => $this->managerUserId,
        ]);
        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId));

        $this->assertEquals($projectId, $this->user->getProjectByName('A visible team project')['id']);
        $this->assertEquals($projectId, $this->user->getProjectByIdentifier('VISIBLEPROJECT')['id']);
        $this->assertEquals($projectId, $this->user->getProjectByEmail('visible-project@localhost')['id']);
    }

    public function testProjectAuthorizationGranted(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'A team project with members',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);

        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId));
        $this->assertNotNull($this->user->getProjectById($projectId));
    }

    public function testProjectMetadataAuthorizationForbiddenBecauseNotProjectManager(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->saveProjectMetadata($projectId, ['key' => 'value']);
    }

    public function testProjectMetadataRemovalAuthorizationForbiddenBecauseNotProjectManager(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->saveProjectMetadata($projectId, ['key' => 'value']));
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->removeProjectMetadata($projectId, 'key');
    }

    public function testProjectMetadataReadForbiddenBecauseNotProjectManager(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->saveProjectMetadata($projectId, ['key' => 'value']));
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->getProjectMetadata($projectId);
    }

    public function testProjectMetadataReadByNameForbiddenBecauseNotProjectManager(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->saveProjectMetadata($projectId, ['key' => 'value']));
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->getProjectMetadataByName($projectId, 'key');
    }

    public function testProjectMetadataAuthorizationGranted(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-manager'));
        $this->assertTrue($this->user->saveProjectMetadata($projectId, ['key' => 'value']));
        $this->assertEquals(['key' => 'value'], $this->user->getProjectMetadata($projectId));
        $this->assertEquals('value', $this->user->getProjectMetadataByName($projectId, 'key'));
        $this->assertTrue($this->user->removeProjectMetadata($projectId, 'key'));
    }

    public function testActionAuthorizationForbidden(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);

        $columns = $this->manager->getColumns($projectId);
        $actionId = $this->manager->createAction($projectId, 'task.move.column', '\Kanboard\Action\TaskCloseColumn', ['column_id' => $columns[0]['id']]);
        $this->assertNotFalse($actionId);

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->removeAction($projectId);
    }

    public function testActionAuthorizationForbiddenBecauseNotProjectManager(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);

        $columns = $this->manager->getColumns($projectId);
        $actionId = $this->manager->createAction($projectId, 'task.move.column', '\Kanboard\Action\TaskCloseColumn', ['column_id' => $columns[0]['id']]);
        $this->assertNotFalse($actionId);

        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->removeAction($actionId);
    }

    public function testActionAuthorizationGranted(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);

        $columns = $this->manager->getColumns($projectId);
        $actionId = $this->manager->createAction($projectId, 'task.move.column', '\Kanboard\Action\TaskCloseColumn', ['column_id' => $columns[0]['id']]);
        $this->assertNotFalse($actionId);

        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-manager'));
        $this->assertTrue($this->user->removeAction($actionId));
    }

    public function testCategoryAuthorizationForbidden(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);

        $categoryId = $this->manager->createCategory($projectId, 'Test');
        $this->assertNotFalse($categoryId);

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->removeCategory($categoryId);
    }

    public function testCategoryAuthorizationForbiddenBecauseNotProjectManager(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);

        $categoryId = $this->manager->createCategory($projectId, 'Test');
        $this->assertNotFalse($categoryId);

        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));
        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->removeCategory($categoryId);
    }

    public function testCategoryAuthorizationGranted(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);

        $categoryId = $this->manager->createCategory($projectId, 'Test');
        $this->assertNotFalse($categoryId);

        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-manager'));
        $this->assertTrue($this->user->removeCategory($categoryId));
    }

    public function testColumnAuthorizationForbidden(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);

        $columnId = $this->manager->addColumn($projectId, 'Test');
        $this->assertNotFalse($columnId);

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->removeColumn($columnId);
    }

    public function testColumnAuthorizationForbiddenBecauseNotProjectManager(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);

        $columnId = $this->manager->addColumn($projectId, 'Test');
        $this->assertNotFalse($columnId);

        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));
        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->removeColumn($columnId);
    }

    public function testColumnAuthorizationGranted(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);

        $columnId = $this->manager->addColumn($projectId, 'Test');
        $this->assertNotFalse($columnId);

        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-manager'));
        $this->assertTrue($this->user->removeColumn($columnId));
    }

    public function testCommentAuthorizationForbidden(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-viewer'));

        $taskId = $this->manager->createTask('My Task', $projectId);
        $this->assertNotFalse($taskId);

        $commentId = $this->manager->createComment($taskId, $this->managerUserId, 'My comment');
        $this->assertNotFalse($commentId);

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->updateComment($commentId, 'something else');
    }

    public function testCommentAuthorizationGranted(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));

        $taskId = $this->user->createTask('My Task', $projectId);
        $this->assertNotFalse($taskId);

        $commentId = $this->user->createComment($taskId, $this->userUserId, 'My comment');
        $this->assertNotFalse($commentId);

        $this->assertTrue($this->user->updateComment($commentId, 'something else'));
    }

    public function testSubtaskAuthorizationForbidden(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-viewer'));

        $taskId = $this->manager->createTask('My Task', $projectId);
        $this->assertNotFalse($taskId);

        $subtaskId = $this->manager->createSubtask($taskId, 'My subtask');
        $this->assertNotFalse($subtaskId);

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->removeSubtask($subtaskId);
    }

    public function testSubtaskAuthorizationGranted(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));

        $taskId = $this->user->createTask('My Task', $projectId);
        $this->assertNotFalse($taskId);

        $subtaskId = $this->manager->createSubtask($taskId, 'My subtask');
        $this->assertNotFalse($subtaskId);

        $this->assertTrue($this->user->removeSubtask($subtaskId));
    }
}
