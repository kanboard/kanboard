<?php

namespace Kanboard\Core\Plugin;

/**
 * Class Version
 *
 * @package Kanboard\Core\Plugin
 * @author  Frederic Guillot
 */
class Version
{
    /**
     * Check plugin version compatibility with application version
     *
     * @param  string $pluginCompatibleVersion
     * @param  string $appVersion
     * @return bool
     */
    public static function isCompatible($pluginCompatibleVersion, $appVersion = APP_VERSION)
    {
        if (str_contains($appVersion, 'master') || str_contains($appVersion, 'main')) {
            return true;
        }

        $appVersion = str_replace('v', '', $appVersion);
        $pluginCompatibleVersion = str_replace('v', '', $pluginCompatibleVersion);

        foreach (array('>=', '>', '<=', '<') as $operator) {
            if (str_starts_with($pluginCompatibleVersion, $operator)) {
                $pluginVersion = substr($pluginCompatibleVersion, strlen($operator));
                return version_compare($appVersion, $pluginVersion, $operator);
            }
        }

        return $pluginCompatibleVersion === $appVersion;
    }
}
