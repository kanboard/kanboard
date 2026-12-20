<?php

namespace Kanboard\Core\Session;

use SessionUpdateTimestampHandlerInterface;

/**
 * Class PhpSessionHandler
 *
 * @package Kanboard\Core\Session
 */
class PhpSessionHandler extends \SessionHandler implements SessionUpdateTimestampHandlerInterface
{
    #[\ReturnTypeWillChange]
    public function read($sessionID)
    {
        $data = parent::read($sessionID);

        return $this->isForeignData($data) ? '' : $data;
    }

    #[\ReturnTypeWillChange]
    public function updateTimestamp($sessionID, $data)
    {
        return parent::write($sessionID, $data);
    }

    #[\ReturnTypeWillChange]
    public function validateId($sessionID)
    {
        if (! preg_match('/^[a-zA-Z0-9,-]+$/', $sessionID)) {
            return false;
        }

        $data = parent::read($sessionID);

        if ($data === '') {
            parent::destroy($sessionID);
        }

        return is_string($data) && $data !== '' && ! $this->isForeignData($data);
    }

    private function isForeignData($data): bool
    {
        return is_string($data)
            && str_starts_with($data, 'a:')
            && strcasecmp((string) ini_get('session.serialize_handler'), 'php_serialize') !== 0;
    }
}
