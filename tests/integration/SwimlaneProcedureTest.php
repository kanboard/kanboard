<?php

declare(strict_types=1);

namespace KanboardTests\integration;

class SwimlaneProcedureTest extends BaseProcedureTest
{
    protected $projectName = 'My project to test swimlanes';
    private $swimlaneId = 0;

    public function testAll(): void
    {
        $this->assertCreateTeamProject();
        $this->assertAddSwimlane();
        $this->assertGetSwimlane();
        $this->assertUpdateSwimlane();
        $this->assertDisableSwimlane();
        $this->assertEnableSwimlane();
        $this->assertGetAllSwimlanes();
        $this->assertGetActiveSwimlane();
        $this->assertRemoveSwimlane();
        $this->assertChangePosition();
    }

    public function assertAddSwimlane(): void
    {
        $this->swimlaneId = $this->app->addSwimlane($this->projectId, 'Swimlane 1');
        $this->assertNotFalse($this->swimlaneId);
        $this->assertNotFalse($this->app->addSwimlane($this->projectId, 'Swimlane 2'));
    }

    public function assertGetSwimlane(): void
    {
        $swimlane = $this->app->getSwimlane($this->swimlaneId);
        $this->assertIsArray($swimlane);
        $this->assertEquals('Swimlane 1', $swimlane['name']);
    }

    public function assertUpdateSwimlane(): void
    {
        $this->assertTrue($this->app->updateSwimlane($this->projectId, $this->swimlaneId, 'Another swimlane'));

        $swimlane = $this->app->getSwimlaneById($this->swimlaneId);
        $this->assertEquals('Another swimlane', $swimlane['name']);
    }

    public function assertDisableSwimlane(): void
    {
        $this->assertTrue($this->app->disableSwimlane($this->projectId, $this->swimlaneId));

        $swimlane = $this->app->getSwimlaneById($this->swimlaneId);
        $this->assertEquals(0, $swimlane['is_active']);
    }

    public function assertEnableSwimlane(): void
    {
        $this->assertTrue($this->app->enableSwimlane($this->projectId, $this->swimlaneId));

        $swimlane = $this->app->getSwimlaneById($this->swimlaneId);
        $this->assertEquals(1, $swimlane['is_active']);
    }

    public function assertGetAllSwimlanes(): void
    {
        $swimlanes = $this->app->getAllSwimlanes($this->projectId);
        $this->assertCount(3, $swimlanes);
        $this->assertEquals('Default swimlane', $swimlanes[0]['name']);
        $this->assertEquals('Swimlane 2', $swimlanes[1]['name']);
        $this->assertEquals('Another swimlane', $swimlanes[2]['name']);
    }

    public function assertGetActiveSwimlane(): void
    {
        $this->assertTrue($this->app->disableSwimlane($this->projectId, $this->swimlaneId));

        $swimlanes = $this->app->getActiveSwimlanes($this->projectId);
        $this->assertCount(2, $swimlanes);
        $this->assertEquals('Default swimlane', $swimlanes[0]['name']);
        $this->assertEquals('Swimlane 2', $swimlanes[1]['name']);
    }

    public function assertRemoveSwimlane(): void
    {
        $this->assertTrue($this->app->removeSwimlane($this->projectId, $this->swimlaneId));
    }

    public function assertChangePosition(): void
    {
        $swimlaneId1 = $this->app->addSwimlane($this->projectId, 'Swimlane A');
        $this->assertNotFalse($this->app->addSwimlane($this->projectId, 'Swimlane B'));

        $swimlanes = $this->app->getAllSwimlanes($this->projectId);
        $this->assertCount(4, $swimlanes);

        $this->assertTrue($this->app->changeSwimlanePosition($this->projectId, $swimlaneId1, 3));
    }

    public function testUpdateSwimlaneCannotModifySwimlaneFromAnotherProjectWithForgedProjectId(): void
    {
        $projectIdA = $this->manager->createProject([
            'name' => 'Project A',
            'owner_id' => $this->managerUserId,
        ]);

        $projectIdB = $this->manager->createProject([
            'name' => 'Project B',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectIdA);
        $this->assertNotFalse($projectIdB);
        $this->assertTrue($this->manager->addProjectUser($projectIdA, $this->userUserId, 'project-manager'));

        $swimlaneIdB = $this->manager->addSwimlane($projectIdB, 'Project B swimlane');
        $this->assertNotFalse($swimlaneIdB);

        $this->assertFalse($this->user->updateSwimlane($projectIdA, $swimlaneIdB, 'Hacked swimlane'));

        $swimlane = $this->manager->getSwimlaneById($swimlaneIdB);
        $this->assertEquals('Project B swimlane', $swimlane['name']);
    }

    public function testRemoveSwimlaneCannotRemoveSwimlaneFromAnotherProjectWithForgedProjectId(): void
    {
        $projectIdA = $this->manager->createProject([
            'name' => 'Project A',
            'owner_id' => $this->managerUserId,
        ]);

        $projectIdB = $this->manager->createProject([
            'name' => 'Project B',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectIdA);
        $this->assertNotFalse($projectIdB);
        $this->assertTrue($this->manager->addProjectUser($projectIdA, $this->userUserId, 'project-manager'));

        $swimlaneIdB = $this->manager->addSwimlane($projectIdB, 'Project B swimlane');
        $this->assertNotFalse($swimlaneIdB);

        $this->assertFalse($this->user->removeSwimlane($projectIdA, $swimlaneIdB));
        $this->assertNotEmpty($this->manager->getSwimlaneById($swimlaneIdB));
    }

    public function testChangeSwimlanePositionCannotModifySwimlaneFromAnotherProjectWithForgedProjectId(): void
    {
        $projectIdA = $this->manager->createProject([
            'name' => 'Project A',
            'owner_id' => $this->managerUserId,
        ]);

        $projectIdB = $this->manager->createProject([
            'name' => 'Project B',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectIdA);
        $this->assertNotFalse($projectIdB);
        $this->assertTrue($this->manager->addProjectUser($projectIdA, $this->userUserId, 'project-manager'));

        $swimlaneIdB = $this->manager->addSwimlane($projectIdB, 'Project B swimlane');
        $this->assertNotFalse($swimlaneIdB);

        $this->assertFalse($this->user->changeSwimlanePosition($projectIdA, $swimlaneIdB, 1));

        $swimlane = $this->manager->getSwimlaneById($swimlaneIdB);
        $this->assertEquals($projectIdB, $swimlane['project_id']);
    }
}
