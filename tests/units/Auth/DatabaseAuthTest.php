<?php

declare(strict_types=1);

namespace KanboardTests\units\Auth;

use KanboardTests\units\Base;
use Kanboard\Auth\DatabaseAuth;
use Kanboard\Core\User\UserSession;
use Kanboard\Model\UserModel;
use Kanboard\User\DatabaseUserProvider;

class DatabaseAuthTest extends Base
{
    public function testGetName(): void
    {
        $provider = new DatabaseAuth($this->container);
        $this->assertEquals('Database', $provider->getName());
    }

    public function testAuthenticate(): void
    {
        $provider = new DatabaseAuth($this->container);

        $provider->setUsername('admin');
        $provider->setPassword('admin');
        $this->assertTrue($provider->authenticate());

        $provider->setUsername('admin');
        $provider->setPassword('test');
        $this->assertFalse($provider->authenticate());
    }

    public function testGetUser(): void
    {
        $provider = new DatabaseAuth($this->container);
        $this->assertEquals(null, $provider->getUser());

        $provider = new DatabaseAuth($this->container);
        $provider->setUsername('admin');
        $provider->setPassword('admin');

        $this->assertTrue($provider->authenticate());
        $this->assertInstanceOf(DatabaseUserProvider::class, $provider->getUser());
    }

    public function testIsvalidSession(): void
    {
        $userModel = new UserModel($this->container);
        $provider = new DatabaseAuth($this->container);

        $this->assertFalse($provider->isValidSession());

        $this->assertEquals(2, $userModel->create(['username' => 'user1']));
        $this->assertEquals(3, $userModel->create(['username' => 'user2']));

        $fingerprint = hash('sha256', '');

        $_SESSION['user'] = ['id' => 2, 'role' => 'app-user', 'credentials_fingerprint' => $fingerprint];
        $this->assertTrue($provider->isValidSession());

        $_SESSION['user'] = ['id' => 4, 'role' => 'app-user', 'credentials_fingerprint' => $fingerprint];
        $this->assertFalse($provider->isValidSession());

        $this->assertTrue($userModel->disable(2));

        $_SESSION['user'] = ['id' => 2, 'role' => 'app-user', 'credentials_fingerprint' => $fingerprint];
        $this->assertFalse($provider->isValidSession());

        $_SESSION['user'] = ['id' => 3, 'role' => 'app-user', 'credentials_fingerprint' => $fingerprint];
        $this->assertTrue($provider->isValidSession());

        $_SESSION['user'] = ['id' => 3, 'role' => 'app-admin', 'credentials_fingerprint' => $fingerprint];
        $this->assertFalse($provider->isValidSession());
    }

    public function testIsValidSessionAfterPasswordChange(): void
    {
        $userModel = new UserModel($this->container);
        $userSession = new UserSession($this->container);
        $provider = new DatabaseAuth($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'user1', 'password' => 'first_password']));

        $userSession->initialize($userModel->getById(2));
        $this->assertTrue($provider->isValidSession());

        $this->assertTrue($userModel->update(['id' => 2, 'password' => 'second_password']));

        // The session of the user who made the change is refreshed and stays valid
        $this->assertTrue($provider->isValidSession());

        // Any other session opened before the change is now invalid
        $_SESSION['user']['credentials_fingerprint'] = hash('sha256', 'stale');
        $this->assertFalse($provider->isValidSession());
    }

    public function testIsValidSessionAfterTwoFactorChange(): void
    {
        $userModel = new UserModel($this->container);
        $userSession = new UserSession($this->container);
        $provider = new DatabaseAuth($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'user1', 'password' => 'password']));

        $userSession->initialize($userModel->getById(2));
        $fingerprintWithoutTwoFactor = $userSession->getCredentialsFingerprint();

        $this->assertTrue($userModel->update([
            'id' => 2,
            'twofactor_activated' => 1,
            'twofactor_secret' => 'JBSWY3DPEHPK3PXP',
        ]));

        $this->assertTrue($provider->isValidSession());
        $fingerprintWithTwoFactor = $userSession->getCredentialsFingerprint();

        $_SESSION['user']['credentials_fingerprint'] = $fingerprintWithoutTwoFactor;
        $this->assertFalse($provider->isValidSession());

        $_SESSION['user']['credentials_fingerprint'] = $fingerprintWithTwoFactor;
        $this->assertTrue($userModel->update([
            'id' => 2,
            'twofactor_activated' => 0,
            'twofactor_secret' => '',
        ]));

        $this->assertTrue($provider->isValidSession());

        $_SESSION['user']['credentials_fingerprint'] = $fingerprintWithTwoFactor;
        $this->assertFalse($provider->isValidSession());
    }

    public function testIsValidSessionAfterOrdinaryUpdate(): void
    {
        $userModel = new UserModel($this->container);
        $userSession = new UserSession($this->container);
        $provider = new DatabaseAuth($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'user1', 'password' => 'first_password']));

        $userSession->initialize($userModel->getById(2));
        $staleFingerprint = $userSession->getCredentialsFingerprint();

        $this->assertTrue($userModel->update(['id' => 2, 'password' => 'second_password']));

        // Simulate a session opened before the password was changed somewhere else
        $_SESSION['user']['credentials_fingerprint'] = $staleFingerprint;
        $this->assertFalse($provider->isValidSession());

        // An update that does not change the password must not revalidate that session
        $this->assertTrue($userModel->update(['id' => 2, 'name' => 'User #1']));
        $this->assertFalse($provider->isValidSession());
    }

    public function testIsValidSessionWithoutFingerprint(): void
    {
        $userModel = new UserModel($this->container);
        $provider = new DatabaseAuth($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'user1', 'password' => 'first_password']));

        // Sessions created before the fingerprint existed cannot be validated
        $_SESSION['user'] = ['id' => 2, 'role' => 'app-user'];
        $this->assertFalse($provider->isValidSession());
    }
}
