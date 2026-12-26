<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\ProjectPermissionController;
use Kanboard\Core\Group\GroupBackendProviderInterface;
use Kanboard\Core\Group\GroupManager;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Core\User\UserBackendProviderInterface;
use Kanboard\Core\User\UserManager;
use Kanboard\Group\LdapGroupProvider;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\UserModel;
use Kanboard\User\LdapUserProvider;
use KanboardTests\units\Base;

class ProjectPermissionControllerTest extends Base
{
    public function testAddUserIgnoresPostedApiTokenColumn(): void
    {
        $this->createProject([]);

        $this->addUser([
            'username' => 'pwned',
            'name' => 'pwned',
            'external_id_column' => 'api_access_token',
            'external_id' => '0123456789abcdef',
        ]);

        $this->assertEmpty($this->container['userModel']->getByUsername('pwned'));
        $this->assertFalse($this->container['db']->table(UserModel::TABLE)->eq('api_access_token', '0123456789abcdef')->exists());
        $this->assertSame(2, $this->container['userModel']->count());
    }

    public function testAddUserIgnoresPostedRoleColumn(): void
    {
        $this->createProject([]);

        $this->addUser([
            'username' => 'pwned',
            'name' => 'pwned',
            'external_id_column' => 'role',
            'external_id' => Role::APP_MANAGER,
        ]);

        $this->assertFalse($this->container['db']->table(UserModel::TABLE)->eq('role', Role::APP_MANAGER)->exists());
        $this->assertSame(2, $this->container['userModel']->count());
    }

    public function testAddUserCreatesUserReturnedByBackend(): void
    {
        $this->createProject([new LdapUserProvider('cn=jdoe', 'jdoe', 'John Doe', '', null, [])]);

        $this->addUser([
            'username' => 'jdoe',
            'name' => 'Forged',
            'external_id_column' => 'api_access_token',
            'external_id' => 'jdoe',
        ]);

        $user = $this->container['userModel']->getByUsername('jdoe');
        $this->assertNotEmpty($user);
        $this->assertEquals(1, $user['is_ldap_user']);
        $this->assertSame('John Doe', $user['name']);
        $this->assertEmpty($user['api_access_token']);
        $this->assertSame(Role::APP_USER, $user['role']);
        $this->assertSame(Role::PROJECT_MEMBER, $this->container['projectUserRoleModel']->getUserRole(1, $user['id']));
    }

    public function testAddUserRejectsExternalIdNotReturnedByBackend(): void
    {
        $this->createProject([new LdapUserProvider('cn=jdoe', 'jdoe', 'John Doe', '', null, [])]);

        $this->addUser([
            'username' => 'mallory',
            'name' => 'mallory',
            'external_id_column' => 'username',
            'external_id' => 'mallory',
        ]);

        $this->assertEmpty($this->container['userModel']->getByUsername('mallory'));
        $this->assertSame(2, $this->container['userModel']->count());
    }

    public function testAddUserDoesNotGrantLocalUserWithSameUsername(): void
    {
        $this->createProject([new LdapUserProvider('cn=jdoe', 'jdoe', 'John Doe', '', null, [])]);
        $this->assertEquals(3, $this->container['userModel']->create(['username' => 'jdoe']));

        $this->addUser([
            'username' => 'jdoe',
            'name' => 'John Doe',
            'external_id_column' => 'username',
            'external_id' => 'jdoe',
        ]);

        $this->assertSame('', $this->container['projectUserRoleModel']->getUserRole(1, 3));
        $this->assertSame(3, $this->container['userModel']->count());
    }

    public function testAddUserWithInternalUserId(): void
    {
        $this->createProject([]);
        $this->assertEquals(3, $this->container['userModel']->create(['username' => 'alice']));

        $this->addUser(['user_id' => 3]);

        $this->assertSame(Role::PROJECT_MEMBER, $this->container['projectUserRoleModel']->getUserRole(1, 3));
    }

    public function testAddGroupIgnoresExternalIdWithoutBackend(): void
    {
        $this->createProject([]);

        $this->addGroup([
            'name' => 'Administrators',
            'external_id' => 'cn=admins,ou=groups,dc=example,dc=org',
        ]);

        $this->assertEmpty($this->container['groupModel']->getAll());
        $this->assertEmpty($this->container['projectGroupRoleModel']->getGroups(1));
    }

    public function testAddGroupCreatesGroupReturnedByBackend(): void
    {
        $this->createProject([], [new LdapGroupProvider('cn=dev,ou=groups,dc=example,dc=org', 'Developers')]);

        $this->addGroup([
            'name' => 'Developers',
            'external_id' => 'cn=dev,ou=groups,dc=example,dc=org',
        ]);

        $group = $this->container['groupModel']->getByExternalId('cn=dev,ou=groups,dc=example,dc=org');
        $this->assertNotEmpty($group);
        $this->assertSame('Developers', $group['name']);
        $this->assertCount(1, $this->container['groupModel']->getAll());
        $this->assertSame(Role::PROJECT_MEMBER, $this->container['projectGroupRoleModel']->getGroups(1)[0]['role']);
    }

    public function testAddGroupRejectsNameNotReturnedByBackend(): void
    {
        $this->createProject([], [new LdapGroupProvider('cn=dev,ou=groups,dc=example,dc=org', 'Developers')]);

        $this->addGroup([
            'name' => 'Administrators',
            'external_id' => 'cn=dev,ou=groups,dc=example,dc=org',
        ]);

        $this->assertEmpty($this->container['groupModel']->getAll());
        $this->assertEmpty($this->container['projectGroupRoleModel']->getGroups(1));
    }

    public function testAddGroupRejectsExternalIdNotReturnedByBackend(): void
    {
        $this->createProject([], [new LdapGroupProvider('cn=dev,ou=groups,dc=example,dc=org', 'Developers')]);

        $this->addGroup([
            'name' => 'Developers',
            'external_id' => 'cn=admins,ou=groups,dc=example,dc=org',
        ]);

        $this->assertEmpty($this->container['groupModel']->getAll());
        $this->assertEmpty($this->container['projectGroupRoleModel']->getGroups(1));
    }

    public function testAddGroupWithInternalGroupId(): void
    {
        $this->createProject([]);
        $this->assertEquals(1, $this->container['groupModel']->create('Local'));

        $this->addGroup(['group_id' => 1]);

        $this->assertSame(Role::PROJECT_MEMBER, $this->container['projectGroupRoleModel']->getGroups(1)[0]['role']);
    }

    private function addUser(array $values): void
    {
        $this->submit('addUser', $values);
    }

    private function addGroup(array $values): void
    {
        $this->submit('addGroup', $values);
    }

    private function submit($action, array $values): void
    {
        $values['role'] = Role::PROJECT_MEMBER;
        $values['csrf_token'] = $this->container['token']->getCSRFToken();

        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            ['project_id' => 1],
            $values
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();

        $this->container['response']
            ->expects($this->once())
            ->method('redirect');

        $controller = new ProjectPermissionController($this->container);
        $controller->$action();
    }

    private function createProject(array $backendUsers, array $backendGroups = []): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'manager']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Shared']));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MANAGER));

        $this->container['userManager'] = new UserManager();
        $this->container['userManager']->register(new class($backendUsers) implements UserBackendProviderInterface {
            private array $users;

            public function __construct(array $users)
            {
                $this->users = $users;
            }

            public function find($input)
            {
                return $this->users;
            }
        });

        $this->container['groupManager'] = new GroupManager();
        $this->container['groupManager']->register(new class($backendGroups) implements GroupBackendProviderInterface {
            private $groups;

            public function __construct(array $groups)
            {
                $this->groups = $groups;
            }

            public function find($input)
            {
                return $this->groups;
            }
        });

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'manager',
        ];
    }
}
