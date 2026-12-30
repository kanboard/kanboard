<?php

namespace KanboardTests\units\Api\Procedure;

use JsonRPC\Exception\AccessDeniedException;
use Kanboard\Api\Procedure\ProjectMetadataProcedure;
use Kanboard\Core\Security\Role;
use KanboardTests\units\Base;

class ProjectMetadataProcedureTest extends Base
{
    public function testReadIsDeniedForProjectViewer(): void
    {
        $this->createProjectWithMetadata();
        $this->logInWithProjectRole(Role::PROJECT_VIEWER);
        $this->assertReadIsDenied();
    }

    public function testReadIsDeniedForProjectMember(): void
    {
        $this->createProjectWithMetadata();
        $this->logInWithProjectRole(Role::PROJECT_MEMBER);
        $this->assertReadIsDenied();
    }

    public function testReadIsDeniedForUserOutsideTheProject(): void
    {
        $this->createProjectWithMetadata();
        $this->logInWithProjectRole(null);
        $this->assertReadIsDenied();
    }

    public function testReadIsAllowedForProjectManager(): void
    {
        $this->createProjectWithMetadata();
        $this->logInWithProjectRole(Role::PROJECT_MANAGER);
        $this->assertReadIsAllowed();
    }

    public function testReadIsAllowedWithApiCredentials(): void
    {
        $this->createProjectWithMetadata();
        $this->assertReadIsAllowed();
    }

    private function createProjectWithMetadata(): void
    {
        $this->assertEquals(1, $this->container['projectModel']->create(['name' => 'Test']));
        $this->assertTrue($this->container['projectMetadataModel']->save(1, ['key' => 'value']));
    }

    private function logInWithProjectRole(?string $role): void
    {
        $this->assertEquals(2, $this->container['userModel']->create(['username' => 'user1']));

        if ($role !== null) {
            $this->assertTrue($this->container['projectUserRoleModel']->addUser(1, 2, $role));
        }

        $this->container['userSession']->initialize($this->container['userModel']->getById(2));
    }

    private function assertReadIsAllowed(): void
    {
        $procedure = new ProjectMetadataProcedure($this->container);

        $this->assertEquals((object) ['key' => 'value'], $procedure->getProjectMetadata(1));
        $this->assertSame('value', $procedure->getProjectMetadataByName(1, 'key'));
    }

    private function assertReadIsDenied(): void
    {
        $procedure = new ProjectMetadataProcedure($this->container);

        foreach (['getProjectMetadata' => [1], 'getProjectMetadataByName' => [1, 'key']] as $method => $arguments) {
            try {
                $procedure->$method(...$arguments);
                $this->fail($method.' should not be allowed');
            } catch (AccessDeniedException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
