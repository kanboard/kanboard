<?php

declare(strict_types=1);

namespace KanboardTests\units\Core\User;

use KanboardTests\units\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Core\User\UserSync;
use Kanboard\Model\ConfigModel;
use Kanboard\Model\UserModel;
use Kanboard\User\LdapUserProvider;
use Kanboard\User\ReverseProxyUserProvider;

class UserSyncTest extends Base
{
    public function testSynchronizeNewUserEnablesNotifications(): void
    {
        $configModel = new ConfigModel($this->container);
        $configModel->save(['notifications_enabled' => 1]);

        $user = new LdapUserProvider('ldapId', 'bob', 'Bob', '', Role::APP_MANAGER, []);
        $userSync = new UserSync($this->container);
        $result = $userSync->synchronize($user);

        $this->assertEquals(1, $result['notifications_enabled']);
    }

    public function testSynchronizeNewUser(): void
    {
        $user = new LdapUserProvider('ldapId', 'bob', 'Bob', '', Role::APP_MANAGER, []);
        $userSync = new UserSync($this->container);
        $result = $userSync->synchronize($user);
        $profile = [
            'id' => 2,
            'username' => 'bob',
            'name' => 'Bob',
            'email' => '',
            'role' => Role::APP_MANAGER,
            'is_ldap_user' => 1,
        ];

        foreach ($profile as $key => $value) {
            $this->assertEquals($value, $result[$key]);
        }
    }

    public function testSynchronizeExistingUser(): void
    {
        $this->assertTrue($this->container['userModel']->update(['id' => 1, 'is_ldap_user' => 1]));

        $userSync = new UserSync($this->container);
        $user = new LdapUserProvider('ldapId', 'admin', 'Admin', 'email@localhost', Role::APP_MANAGER, []);

        $profile = [
            'id' => 1,
            'username' => 'admin',
            'name' => 'Admin',
            'email' => 'email@localhost',
            'role' => Role::APP_MANAGER,
        ];

        $result = $userSync->synchronize($user);
        foreach ($profile as $key => $value) {
            $this->assertEquals($value, $result[$key]);
        }

        $user = new LdapUserProvider('ldapId', 'admin', '', '', Role::APP_ADMIN, []);

        $profile = [
            'id' => 1,
            'username' => 'admin',
            'name' => 'Admin',
            'email' => 'email@localhost',
            'role' => Role::APP_ADMIN,
        ];

        $result = $userSync->synchronize($user);
        foreach ($profile as $key => $value) {
            $this->assertEquals($value, $result[$key]);
        }
    }

    public function testSynchronizeLdapUserDoesNotTakeOverLocalUserWithSameUsername(): void
    {
        $userModel = new UserModel($this->container);
        $this->assertEquals(2, $userModel->create(['username' => 'jdoe', 'email' => 'local@example.org']));

        $userSync = new UserSync($this->container);
        $user = new LdapUserProvider('cn=jdoe', 'jdoe', 'John Doe', 'jdoe@example.org', Role::APP_USER, []);

        $this->assertEmpty($userSync->synchronize($user));
        $this->assertLocalUserUnchanged($userModel->getById(2));
        $this->assertSame(2, $userModel->count());
    }

    public function testSynchronizeReverseProxyUserDoesNotTakeOverLocalUserWithSameUsername(): void
    {
        $userModel = new UserModel($this->container);
        $this->assertEquals(2, $userModel->create(['username' => 'jdoe', 'email' => 'local@example.org']));

        $userSync = new UserSync($this->container);
        $user = new ReverseProxyUserProvider('jdoe', 'jdoe@example.org', 'John Doe', $userModel->getByUsername('jdoe'));

        $this->assertEmpty($userSync->synchronize($user));
        $this->assertLocalUserUnchanged($userModel->getById(2));
        $this->assertSame(2, $userModel->count());
    }

    private function assertLocalUserUnchanged(array $user)
    {
        $this->assertEquals('jdoe', $user['username']);
        $this->assertEquals(0, $user['is_ldap_user']);
        $this->assertEquals(0, $user['disable_login_form']);
        $this->assertEquals('local@example.org', $user['email']);
        $this->assertEmpty($user['name']);
    }
}
