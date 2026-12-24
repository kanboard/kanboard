<?php

declare(strict_types=1);

namespace KanboardTests\integration;

class GroupMemberProcedureTest extends BaseProcedureTest
{
    protected $username = 'user-group-member';
    protected $groupName1 = 'My group member A';
    protected $groupName2 = 'My group member B';

    public function testAll(): void
    {
        $this->assertCreateGroups();
        $this->assertCreateUser();
        $this->assertAddMember();
        $this->assertGetMembers();
        $this->assertIsGroupMember();
        $this->assertGetGroups();
        $this->assertRemove();
    }

    public function assertAddMember(): void
    {
        $this->assertTrue($this->app->addGroupMember($this->groupId1, $this->userId));
    }

    public function assertGetMembers(): void
    {
        $members = $this->app->getGroupMembers($this->groupId1);
        $this->assertCount(1, $members);
        $this->assertEquals($this->username, $members[0]['username']);
        $this->assertNoPrivateColumns($members[0]);
    }

    public function assertIsGroupMember(): void
    {
        $this->assertTrue($this->app->isGroupMember($this->groupId1, $this->userId));
        $this->assertFalse($this->app->isGroupMember($this->groupId1, $this->adminUserId));
    }

    public function assertGetGroups(): void
    {
        $groups = $this->app->getMemberGroups($this->userId);
        $this->assertCount(1, $groups);
        $this->assertEquals($this->groupId1, $groups[0]['id']);
        $this->assertEquals($this->groupName1, $groups[0]['name']);
    }

    public function assertRemove(): void
    {
        $this->assertTrue($this->app->removeGroupMember($this->groupId1, $this->userId));
        $this->assertFalse($this->app->isGroupMember($this->groupId1, $this->userId));
    }
}
