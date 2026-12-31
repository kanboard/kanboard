<?php

declare(strict_types=1);

namespace KanboardTests\units\Locale;

use KanboardTests\units\Base;

class LocaleTest extends Base
{
    public function testLocales(): void
    {
        foreach (glob('app/Locale/*') as $file) {
            $locale = require($file . '/translations.php');

            foreach ($locale as $k => $v) {
                $this->assertNotEmpty($v, 'Empty value for the key "'.$k.'" in translation '.basename($file));

                foreach (['%s', '%d'] as $placeholder) {
                    $this->assertEquals(
                        substr_count($k, $placeholder),
                        substr_count($v, $placeholder),
                        'Incorrect number of ' . $placeholder . ' in ' . basename($file) .' translation of: ' . $k
                    );
                }
            }
        }
    }
}
