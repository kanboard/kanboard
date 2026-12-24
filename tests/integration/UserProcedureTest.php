<?php

declare(strict_types=1);

namespace KanboardTests\integration;

class UserProcedureTest extends BaseProcedureTest
{
    public function testAll(): void
    {
        $this->assertCreateUser();
        $this->assertGetUserById();
        $this->assertGetUserByName();
        $this->assertGetAllUsers();
        $this->assertEnableDisableUser();
        $this->assertUpdateUser();
        $this->assertRemoveUser();
    }

    public function assertGetUserById(): void
    {
        $user = $this->app->getUser($this->userId);
        $this->assertNotNull($user);
        $this->assertEquals($this->username, $user['username']);
        $this->assertNoPrivateColumns($user);
    }

    public function assertGetUserByName(): void
    {
        $user = $this->app->getUserByName($this->username);
        $this->assertNotNull($user);
        $this->assertEquals($this->username, $user['username']);
        $this->assertNoPrivateColumns($user);
    }

    public function assertGetAllUsers(): void
    {
        $users = $this->app->getAllUsers();
        $this->assertIsArray($users);
        $this->assertNotEmpty($users);

        foreach ($users as $user) {
            $this->assertNoPrivateColumns($user);
        }
    }

    public function assertEnableDisableUser(): void
    {
        $this->assertTrue($this->app->disableUser($this->userId));
        $this->assertFalse($this->app->isActiveUser($this->userId));
        $this->assertTrue($this->app->enableUser($this->userId));
        $this->assertTrue($this->app->isActiveUser($this->userId));
    }

    public function assertUpdateUser(): void
    {
        $this->assertTrue($this->app->updateUser([
            'id' => $this->userId,
            'name' => 'My user',
        ]));

        $user = $this->app->getUser($this->userId);
        $this->assertNotNull($user);
        $this->assertEquals('My user', $user['name']);
    }

    public function assertRemoveUser(): void
    {
        $this->assertTrue($this->app->removeUser($this->userId));
    }
}
