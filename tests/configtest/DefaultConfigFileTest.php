<?php

declare(strict_types=1);

namespace KanboardTests\configtest;

use PHPUnit\Framework\TestCase;

class DefaultConfigFileTest extends TestCase
{
    public function testThatFileCanBeImported(): void
    {
        $this->assertNotFalse(include __DIR__.'/../../config.default.php');
    }
}
