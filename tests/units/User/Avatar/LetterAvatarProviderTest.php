<?php

declare(strict_types=1);

namespace KanboardTests\units\User\Avatar;

use KanboardTests\units\Base;
use Kanboard\User\Avatar\LetterAvatarProvider;

class LetterAvatarProviderTest extends Base
{
    public function testGetBackgroundColor(): void
    {
        $provider = new LetterAvatarProvider($this->container);
        $rgb = $provider->getBackgroundColor('Test');
        $this->assertEquals([107, 83, 172], $rgb);
    }

    public function testIsActive(): void
    {
        $provider = new LetterAvatarProvider($this->container);
        $this->assertTrue($provider->isActive([]));
    }

    public function testRenderWithFullName(): void
    {
        $provider = new LetterAvatarProvider($this->container);
        $user = ['id' => 123, 'name' => 'Kanboard Admin', 'username' => 'bob', 'email' => ''];
        $expected = '<div class="avatar-letter" style="background-color: rgb(120, 83, 58)" title="Kanboard Admin" role="img" aria-label="Kanboard Admin">KA</div>';
        $this->assertEquals($expected, $provider->render($user, 48));
    }

    public function testRenderWithUsername(): void
    {
        $provider = new LetterAvatarProvider($this->container);
        $user = ['id' => 123, 'name' => '', 'username' => 'admin', 'email' => ''];
        $expected = '<div class="avatar-letter" style="background-color: rgb(134, 45, 132)" title="admin" role="img" aria-label="admin">A</div>';
        $this->assertEquals($expected, $provider->render($user, 48));
    }

    public function testRenderWithUTF8(): void
    {
        $provider = new LetterAvatarProvider($this->container);
        $user = ['id' => 123, 'name' => 'ü', 'username' => 'admin', 'email' => ''];
        $expected = '<div class="avatar-letter" style="background-color: rgb(62, 147, 31)" title="ü" role="img" aria-label="ü">Ü</div>';
        $this->assertEquals($expected, $provider->render($user, 48));
    }
}
