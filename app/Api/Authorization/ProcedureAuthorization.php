<?php

namespace Kanboard\Api\Authorization;

use JsonRPC\Exception\AccessDeniedException;
use Kanboard\Core\Base;

/**
 * Class ProcedureAuthorization
 *
 * @package Kanboard\Api\Authorization
 * @author  Frederic Guillot
 */
class ProcedureAuthorization extends Base
{
    private array $userSpecificProcedures = [
        'getMe',
        'getMyDashboard',
        'getMyActivityStream',
        'createMyPrivateProject',
        'getMyProjectsList',
        'getMyProjects',
        'getMyOverdueTasks',
    ];

    public function check($procedure)
    {
        $userSpecificProcedures = array_map('strtolower', $this->userSpecificProcedures);

        if (! $this->userSession->isLogged() && in_array(strtolower($procedure), $userSpecificProcedures, true)) {
            throw new AccessDeniedException('This procedure is not available with the API credentials');
        }
    }
}
