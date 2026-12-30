<?php

namespace Kanboard\Core\Session;

use PicoDb\Database;
use SessionHandlerInterface;
use SessionIdInterface;
use SessionUpdateTimestampHandlerInterface;

/**
 * Class SessionHandler
 *
 * @package Kanboard\Core\Session
 */
class SessionHandler implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface
{
    const TABLE = 'sessions';

    private ?Database $db = null;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    #[\ReturnTypeWillChange]
    public function close()
    {
        return true;
    }

    #[\ReturnTypeWillChange]
    public function create_sid()
    {
        // Same format as PHP's default session IDs. Calling session_create_id() here would call this method again.
        return bin2hex(random_bytes(16));
    }

    #[\ReturnTypeWillChange]
    public function destroy($sessionID)
    {
        return $this->db->table(self::TABLE)->eq('id', $sessionID)->remove();
    }

    #[\ReturnTypeWillChange]
    public function gc($maxlifetime)
    {
        return $this->db->table(self::TABLE)->lt('expire_at', time())->remove();
    }

    #[\ReturnTypeWillChange]
    public function open($savePath, $name)
    {
        return true;
    }

    #[\ReturnTypeWillChange]
    public function read($sessionID)
    {
        $result = $this->db->table(self::TABLE)->eq('id', $sessionID)->gt('expire_at', time())->findOneColumn('data');

        // Note: Returning false display an error message and write() is never called
        // preventing new sessions to be created when calling session_start()
        if (empty($result)) {
            return '';
        }

        $session = json_decode($result, true);

        return is_array($session) ? serialize($session) : '';
    }

    #[\ReturnTypeWillChange]
    public function updateTimestamp($sessionID, $data)
    {
        return $this->write($sessionID, $data);
    }

    #[\ReturnTypeWillChange]
    public function validateId($sessionID)
    {
        // Used by session.use_strict_mode: only accept sessions that read() can load.
        return $this->read($sessionID) !== '';
    }

    #[\ReturnTypeWillChange]
    public function write($sessionID, $data)
    {
        $data = json_encode(
            unserialize($data, ['allowed_classes' => false]),
            JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRESERVE_ZERO_FRACTION | JSON_PARTIAL_OUTPUT_ON_ERROR
        );

        if (SESSION_DURATION > 0) {
            $lifetime = time() + SESSION_DURATION;
        } else {
            $lifetime = time() + (ini_get('session.gc_maxlifetime') ?: 1440);
        }

        if (DB_DRIVER === 'sqlite') {
            // On SQLite, use a single `INSERT OR REPLACE` statement to better handle concurrent requests that
            // are each saving their sessions at the same time. Unlike `INSERT ... ON CONFLICT DO UPDATE`,
            // which requires SQLite 3.24, this syntax is supported by all SQLite 3 versions.
            $this->db->execute(
                'INSERT OR REPLACE INTO '.self::TABLE.' (id, expire_at, data) VALUES (?, ?, ?)',
                [$sessionID, $lifetime, $data]
            );

            return true;
        }

        $this->db->startTransaction();

        if ($this->db->table(self::TABLE)->eq('id', $sessionID)->exists()) {
            $this->db->table(self::TABLE)->eq('id', $sessionID)->update([
                'expire_at' => $lifetime,
                'data'      => $data,
            ]);
        } else {
            $this->db->table(self::TABLE)->insert([
                'id'        => $sessionID,
                'expire_at' => $lifetime,
                'data'      => $data,
            ]);
        }

        $this->db->closeTransaction();

        return true;
    }
}
