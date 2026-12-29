<?php

namespace Kanboard\Event;

use Symfony\Contracts\EventDispatcher\Event as BaseEvent;

/**
 * Authentication Failure Event
 *
 * @package  event
 * @author   Frederic Guillot
 */
class AuthFailureEvent extends BaseEvent
{
    /**
     * @access private
     * @var string
     */
    private $username = '';

    /**
     * @access public
     * @param  string $username
     */
    public function __construct($username = '')
    {
        $this->username = $username;
    }

    /**
     * @access public
     * @return string
     */
    public function getUsername()
    {
        return $this->username;
    }
}
