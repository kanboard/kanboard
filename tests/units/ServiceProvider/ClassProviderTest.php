<?php

namespace KanboardTests\units\ServiceProvider;

use KanboardTests\units\Base;

class ClassProviderTest extends Base
{
    public function testDefaultContentSecurityPolicyKeepsFormsOnTheSameOrigin(): void
    {
        $rules = $this->container['cspRules'];

        // These directives do not fall back to default-src.
        $this->assertSame("'self'", $rules['form-action'] ?? null);
        $this->assertSame("'self'", $rules['base-uri'] ?? null);
    }
}
