<?php

declare(strict_types=1);

namespace KanboardTests\units\Core\Security;

use KanboardTests\units\Base;
use Kanboard\Core\Security\Token;

class TokenTest extends Base
{
    public function testGenerateToken(): void
    {
        $t1 = Token::getToken();
        $t2 = Token::getToken();

        $this->assertNotEmpty($t1);
        $this->assertNotEmpty($t2);

        $this->assertNotEquals($t1, $t2);
    }

    public function testCSRFTokens(): void
    {
        $token = new Token($this->container);

        $csrf = $token->getCSRFToken();
        $this->assertTrue($token->validateCSRFToken($csrf));

        $pcsrf = $token->getReusableCSRFToken();
        $this->assertTrue($token->validateReusableCSRFToken($pcsrf));
    }
}
