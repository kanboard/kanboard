<?php

declare(strict_types=1);

namespace KanboardTests\units\Core\Plugin;

use KanboardTests\units\Base;
use Kanboard\Core\Plugin\Version;

class VersionTest extends Base
{
    public function testIsCompatible(): void
    {
        $this->assertFalse(Version::isCompatible('1.0.29', '1.0.28'));
        $this->assertTrue(Version::isCompatible('1.0.28', '1.0.28'));
        $this->assertTrue(Version::isCompatible('1.0.28', 'master.1234'));
        $this->assertTrue(Version::isCompatible('>=1.0.32', 'master'));
        $this->assertTrue(Version::isCompatible('>=1.0.32', '1.0.32'));
        $this->assertTrue(Version::isCompatible('>=1.0.32', '1.0.33'));
        $this->assertTrue(Version::isCompatible('>1.0.32', '1.0.33'));
        $this->assertFalse(Version::isCompatible('>1.0.32', '1.0.32'));
        $this->assertTrue(Version::isCompatible('1.0.32', 'v1.0.32'));
        $this->assertTrue(Version::isCompatible('>=v1.0.32', 'v1.0.32'));
        $this->assertTrue(Version::isCompatible('<=v1.0.36', 'v1.0.36'));
        $this->assertFalse(Version::isCompatible('<1.0.36', 'v1.0.36'));
        $this->assertTrue(Version::isCompatible('<1.0.40', '1.0.36'));
        $this->assertTrue(Version::isCompatible('<=1.0.40', '1.0.36'));
        $this->assertFalse(Version::isCompatible('<1.0.40', '1.0.40'));
        $this->assertFalse(Version::isCompatible('1.0.40', 'v1.0.36'));
        $this->assertTrue(Version::isCompatible('<1.1.0', 'v1.0.36'));
    }
}
