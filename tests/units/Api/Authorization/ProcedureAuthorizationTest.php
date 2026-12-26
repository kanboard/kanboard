<?php

declare(strict_types=1);

namespace KanboardTests\units\Api\Authorization;

use JsonRPC\Exception\AccessDeniedException;
use JsonRPC\Server;
use Kanboard\Api\Authorization\ProcedureAuthorization;
use Kanboard\Api\Procedure\MeProcedure;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class ProcedureAuthorizationTest extends Base
{
    public function testUserSpecificProceduresAreDeniedWithApiCredentialsWhateverTheCase(): void
    {
        $procedureAuthorization = new ProcedureAuthorization($this->container);

        foreach (['getMe', 'getme', 'GETME', 'createMyPrivateProject', 'createmyprivateproject'] as $procedure) {
            try {
                $procedureAuthorization->check($procedure);
                $this->fail($procedure.' should not be allowed with the API credentials');
            } catch (AccessDeniedException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testOtherProceduresAreAllowedWithApiCredentials(): void
    {
        $this->expectNotToPerformAssertions();
        (new ProcedureAuthorization($this->container))->check('getAllProjects');
    }

    public function testUserSpecificProceduresAreAllowedForUsers(): void
    {
        $_SESSION['user'] = (new UserModel($this->container))->getById(1);

        $this->expectNotToPerformAssertions();
        (new ProcedureAuthorization($this->container))->check('getme');
    }

    public function testServerDeniesUserSpecificProcedureCalledWithAnotherCase(): void
    {
        $server = new Server('{"jsonrpc": "2.0", "method": "createmyprivateproject", "params": ["My project"], "id": 1}');
        $server->getProcedureHandler()
            ->withObject(new MeProcedure($this->container))
            ->withBeforeMethod('beforeProcedure');

        $response = json_decode($server->execute(), true);

        $this->assertSame(['code' => 403, 'message' => 'Forbidden'], $response['error']);
        $this->assertSame(0, $this->container['db']->table(ProjectModel::TABLE)->count());
    }
}
