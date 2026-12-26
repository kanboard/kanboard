<?php

declare(strict_types=1);

namespace KanboardTests\integration;

class GroupProcedureTest extends BaseProcedureTest
{
    public function testAll(): void
    {
        $this->assertCreateGroups();
        $this->assertGetAllGroups();
        $this->assertGetGroup();
        $this->assertUpdateGroup();
        $this->assertRemove();
    }

    public function assertGetAllGroups(): void
    {
        $groups = $this->app->getAllGroups();
        $this->assertNotEmpty($groups);
        $this->assertArrayHasKey('name', $groups[0]);
        $this->assertArrayHasKey('external_id', $groups[0]);
    }

    public function assertGetGroup(): void
    {
        $group = $this->app->getGroup($this->groupId1);
        $this->assertNotEmpty($group);
        $this->assertEquals($this->groupName1, $group['name']);
        $this->assertEquals('', $group['external_id']);
    }

    public function assertUpdateGroup(): void
    {
        $this->assertTrue($this->app->updateGroup([
            'group_id' => $this->groupId2,
            'name' => 'My Group C',
            'external_id' => 'something else',
        ]));

        $group = $this->app->getGroup($this->groupId2);
        $this->assertNotEmpty($group);
        $this->assertEquals('My Group C', $group['name']);
        $this->assertEquals('something else', $group['external_id']);
    }

    public function assertRemove(): void
    {
        $this->assertTrue($this->app->removeGroup($this->groupId1));
    }
}
