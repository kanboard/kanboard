<?php

namespace Kanboard\Core\User\Avatar;

/**
 * Avatar Provider Interface
 *
 * @package  user
 * @author   Frederic Guillot
 */
interface AvatarProviderInterface
{
    /**
     * Render avatar html
     *
     * @access public
     * @param  int   $size
     */
    public function render(array $user, $size);

    /**
     * Determine if the provider is active
     *
     * @access public
     * @return boolean
     */
    public function isActive(array $user);
}
