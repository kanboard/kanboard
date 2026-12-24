<?php

declare(strict_types=1);

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Model\LanguageModel;

class LanguageTest extends Base
{
    public function testGetCodes(): void
    {
        $codes = LanguageModel::getCodes();
        $this->assertContains('fr_FR', $codes);
        $this->assertContains('en_GB', $codes);
        $this->assertContains('en_US', $codes);
    }

    public function testFindCode(): void
    {
        $this->assertSame('', LanguageModel::findCode('xx-XX'));
        $this->assertSame('fr_FR', LanguageModel::findCode('fr-FR'));
        $this->assertSame('en_GB', LanguageModel::findCode('en-GB'));
        $this->assertSame('en_US', LanguageModel::findCode('en-US'));
    }

    public function testGetJsLanguage(): void
    {
        $languageModel = new LanguageModel($this->container);
        $this->assertEquals('en', $languageModel->getJsLanguageCode());

        $_SESSION['user'] = ['language' => 'fr_FR'];
        $this->assertEquals('fr', $languageModel->getJsLanguageCode());

        $_SESSION['user'] = ['language' => 'xx_XX'];
        $this->assertEquals('en', $languageModel->getJsLanguageCode());
    }

    public function testIsRtlLanguage(): void
    {
        $languageModel = new LanguageModel($this->container);
        $this->assertFalse($languageModel->isRtlLanguage());

        $_SESSION['user'] = ['language' => 'ar_SY'];
        $this->assertTrue($languageModel->isRtlLanguage());

        $_SESSION['user'] = ['language' => 'en_GB'];
        $this->assertFalse($languageModel->isRtlLanguage());
    }

    public function testGetCurrentLanguage(): void
    {
        $languageModel = new LanguageModel($this->container);
        $this->assertEquals('en_US', $languageModel->getCurrentLanguage());

        $_SESSION['user'] = ['language' => 'en_GB'];
        $this->assertEquals('en_GB', $languageModel->getCurrentLanguage());

        $_SESSION['user'] = ['language' => 'fr_FR'];
        $this->assertEquals('fr_FR', $languageModel->getCurrentLanguage());

        $_SESSION['user'] = ['language' => 'xx_XX'];
        $this->assertEquals('xx_XX', $languageModel->getCurrentLanguage());
    }

    public function testGetLanguages(): void
    {
        $languageModel = new LanguageModel($this->container);
        $this->assertNotEmpty($languageModel->getLanguages());
        $this->assertArrayHasKey('fr_FR', $languageModel->getLanguages());
        $this->assertContains('Français', $languageModel->getLanguages());
        $this->assertArrayNotHasKey('', $languageModel->getLanguages());

        $this->assertArrayHasKey('', $languageModel->getLanguages(true));
        $this->assertContains('Application default', $languageModel->getLanguages(true));
    }
}
