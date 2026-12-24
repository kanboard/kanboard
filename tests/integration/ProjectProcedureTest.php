<?php

declare(strict_types=1);

namespace KanboardTests\integration;

class ProjectProcedureTest extends BaseProcedureTest
{
    protected $projectName = 'My team project';

    public function testAll(): void
    {
        $this->assertCreateTeamProject();
        $this->assertGetProjectById();
        $this->assertGetProjectByName();
        $this->assertGetInexistingProjectByName();
        $this->assertGetAllProjects();
        $this->assertUpdateProject();
        $this->assertUpdateProjectIdentifier();
        $this->assertCreateProjectWithIdentifier();
        $this->assertGetProjectActivity();
        $this->assertGetProjectsActivity();
        $this->assertEnableDisableProject();
        $this->assertEnableDisablePublicAccess();
        $this->assertRemoveProject();
        $this->assertCreateProjectWithOwnerId();
    }

    public function assertGetProjectById(): void
    {
        $project = $this->app->getProjectById($this->projectId);
        $this->assertNotNull($project);
        $this->assertEquals($this->projectName, $project['name']);
        $this->assertEquals('Description', $project['description']);
        $this->assertArrayHasKey('board', $project['url']);
        $this->assertArrayHasKey('list', $project['url']);
    }

    public function assertGetProjectByName(): void
    {
        $project = $this->app->getProjectByName($this->projectName);
        $this->assertNotNull($project);
        $this->assertEquals($this->projectId, $project['id']);
        $this->assertEquals($this->projectName, $project['name']);
        $this->assertEquals('Description', $project['description']);
    }

    public function assertGetInexistingProjectByName(): void
    {
        $project = $this->app->getProjectByName('inexisting project');
        $this->assertFalse($project);
    }

    public function assertGetAllProjects(): void
    {
        $projects = $this->app->getAllProjects();
        $this->assertNotEmpty($projects);
        $this->assertIsArray($projects);
        $this->assertArrayHasKey('board', $projects[0]['url']);
        $this->assertArrayHasKey('list', $projects[0]['url']);
    }

    public function assertGetProjectActivity(): void
    {
        $activities = $this->app->getProjectActivity($this->projectId);
        $this->assertIsArray($activities);
        $this->assertCount(0, $activities);
    }

    public function assertGetProjectsActivity(): void
    {
        $activities = $this->app->getProjectActivities(['project_ids' => [$this->projectId]]);
        $this->assertIsArray($activities);
        $this->assertCount(0, $activities);
    }

    public function assertUpdateProject(): void
    {
        $this->assertTrue($this->app->updateProject(['project_id' => $this->projectId, 'name' => 'test', 'description' => 'test']));

        $project = $this->app->getProjectById($this->projectId);
        $this->assertNotNull($project);
        $this->assertEquals('test', $project['name']);
        $this->assertEquals('test', $project['description']);

        $this->assertTrue($this->app->updateProject(['project_id' => $this->projectId, 'name' => $this->projectName]));
    }

    public function assertUpdateProjectIdentifier(): void
    {
        $this->assertTrue($this->app->updateProject([
            'project_id' => $this->projectId,
            'identifier' => 'MYPROJECT',
        ]));

        $project = $this->app->getProjectById($this->projectId);
        $this->assertNotNull($project);
        $this->assertEquals($this->projectName, $project['name']);
        $this->assertEquals('MYPROJECT', $project['identifier']);
    }

    public function assertCreateProjectWithIdentifier(): void
    {
        $projectId = $this->app->createProject([
            'name' => 'My project with an identifier',
            'identifier' => 'MYPROJECTWITHIDENTIFIER',
        ]);

        $this->assertNotFalse($projectId);

        $project = $this->app->getProjectByIdentifier('MYPROJECTWITHIDENTIFIER');
        $this->assertEquals($projectId, $project['id']);
        $this->assertEquals('My project with an identifier', $project['name']);
        $this->assertEquals('MYPROJECTWITHIDENTIFIER', $project['identifier']);
    }

    public function assertEnableDisableProject(): void
    {
        $this->assertTrue($this->app->disableProject($this->projectId));
        $this->assertTrue($this->app->enableProject($this->projectId));
    }

    public function assertEnableDisablePublicAccess(): void
    {
        $this->assertTrue($this->app->disableProjectPublicAccess($this->projectId));
        $this->assertTrue($this->app->enableProjectPublicAccess($this->projectId));
    }

    public function assertRemoveProject(): void
    {
        $this->assertTrue($this->app->removeProject($this->projectId));
        $this->assertNull($this->app->getProjectById($this->projectId));
    }

    public function assertCreateProjectWithOwnerId(): void
    {
        $this->assertFalse($this->app->createProject([
            'name' => 'My project with an owner',
            'owner_id' => 999,
        ]));

        $projectId = $this->app->createProject([
            'name' => 'My project with an owner',
            'owner_id' => 1,
        ]);

        $this->assertNotFalse($projectId);

        $project = $this->app->getProjectById($projectId);
        $this->assertEquals($projectId, $project['id']);
        $this->assertEquals(1, $project['owner_id']);
    }
}
