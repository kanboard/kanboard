<?php

namespace Kanboard\Core\Plugin;

/**
 * Plugin Base class
 *
 * @package Kanboard\Core\Plugin
 * @author  Frederic Guillot
 */
abstract class Base extends \Kanboard\Core\Base
{
    /**
     * Method called for each request
     *
     * @abstract
     * @access public
     */
    abstract public function initialize();

    /**
     * Override default CSP rules
     *
     * @access public
     */
    public function setContentSecurityPolicy(array $rules)
    {
        $this->container['cspRules'] = $rules;
    }

    /**
     * Returns all classes that needs to be stored in the DI container
     *
     * @access public
     * @return array
     */
    public function getClasses()
    {
        return [];
    }

    /**
     * Returns all helper classes that needs to be stored in the DI container
     *
     * @access public
     * @return array
     */
    public function getHelpers()
    {
        return [];
    }

    /**
     * Listen on internal events
     *
     * @access public
     * @param  string   $event
     * @param  callable $callback
     */
    public function on($event, $callback)
    {
        $container = $this->container;

        $this->dispatcher->addListener($event, function () use ($container, $callback): void {
            call_user_func($callback, $container);
        });
    }

    /**
     * This method should be overridden by your Plugin class
     *
     * @access public
     * @return string
     */
    public function getPluginName()
    {
        return ucfirst(substr(static::class, 16, -7));
    }

    /**
     * This method should be overridden by your Plugin class
     *
     * @access public
     * @return string
     */
    public function getPluginDescription()
    {
        return '';
    }

    /**
     * This method should be overridden by your Plugin class
     *
     * @access public
     * @return string
     */
    public function getPluginAuthor()
    {
        return '?';
    }

    /**
     * This method should be overridden by your Plugin class
     *
     * @access public
     * @return string
     */
    public function getPluginVersion()
    {
        return '?';
    }

    /**
     * This method should be overridden by your Plugin class
     *
     * @access public
     * @return string
     */
    public function getPluginHomepage()
    {
        return '';
    }

    /**
     * Get application compatibility version
     *
     * Examples: >=1.0.36, 1.0.37, APP_VERSION
     *
     * @access public
     * @return string
     */
    public function getCompatibleVersion()
    {
        return APP_VERSION;
    }
}
