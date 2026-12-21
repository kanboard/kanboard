<?php

namespace Kanboard\Model;

use Kanboard\Core\Base;

/**
 * Captcha model
 *
 * @package  Kanboard\Model
 *
 * {"<IP_ADDRESS>": {"failed_login": <COUNT>, "expiration_date": <TIMESTAMP>, "lock_expiration_date": <TIMESTAMP>}}
 */
class CaptchaModel extends Base
{
    private const MAX_ENTRIES = 500;

    public function incrementFailedLogin($ipAddress)
    {
        $key = $this->getAddressKey($ipAddress);
        $data = $this->getCaptchaData();
        $data[$key] ??= ['failed_login' => 0];

        $data[$key]['failed_login']++;
        $data[$key]['expiration_date'] = time() + BRUTEFORCE_LOCKDOWN_DURATION * 60;
        if ($data[$key]['failed_login'] >= BRUTEFORCE_CAPTCHA) {
            $data[$key]['lock_expiration_date'] = $data[$key]['expiration_date'];
        }

        $this->setCaptchaData($data);
    }

    public function resetFailedLogin($ipAddress)
    {
        $key = $this->getAddressKey($ipAddress);
        $data = $this->getCaptchaData();
        if (isset($data[$key])) {
            unset($data[$key]);
            $this->setCaptchaData($data);
        }
    }

    public function isLocked($ipAddress)
    {
        $key = $this->getAddressKey($ipAddress);
        $data = $this->getCaptchaData();
        if (isset($data[$key]) && isset($data[$key]['lock_expiration_date'])) {
            return $data[$key]['lock_expiration_date'] > time();
        }
        return false;
    }

    protected function getCaptchaData()
    {
        $rawData = $this->configModel->getOption('captcha_data', '{}');
        $data = json_decode($rawData, true);
        if (!is_array($data)) {
            $data = [];
        }

        $now = time();
        return array_filter($data, fn ($entry): bool => is_array($entry) && ($entry['expiration_date'] ?? 0) > $now);
    }

    protected function setCaptchaData(array $data)
    {
        if (count($data) > self::MAX_ENTRIES) {
            uasort($data, fn ($a, $b): int => $b['expiration_date'] <=> $a['expiration_date']);
            $data = array_slice($data, 0, self::MAX_ENTRIES, true);
        }

        $this->configModel->save(['captcha_data' => json_encode($data)]);
    }

    private function getAddressKey($ipAddress): string
    {
        if (! filter_var($ipAddress, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return (string) $ipAddress;
        }

        $binary = inet_pton($ipAddress);
        if (str_starts_with($binary, str_repeat("\0", 10)."\xff\xff")) {
            return $ipAddress;
        }

        return inet_ntop(substr($binary, 0, 8).str_repeat("\0", 8)).'/64';
    }
}
