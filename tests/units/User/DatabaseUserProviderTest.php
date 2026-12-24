<?php

declare(strict_types=1);

namespace KanboardTests\units\User;

use KanboardTests\units\Base;
use Kanboard\User\DatabaseUserProvider;

class DatabaseUserProviderTest extends Base
{
    public function testGetInternalId(): void
    {
        $provider = new DatabaseUserProvider(['id' => 123]);
        $this->assertEquals(123, $provider->getInternalId());
    }
}
