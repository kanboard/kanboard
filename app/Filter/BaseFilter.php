<?php

namespace Kanboard\Filter;

use PicoDb\Table;

/**
 * Base filter class
 *
 * @package filter
 * @author  Frederic Guillot
 */
abstract class BaseFilter
{
    /**
     * Escape character used to match a value literally with LIKE
     *
     * @var string
     */
    const LIKE_ESCAPE_CHAR = '!';

    /**
     * @var Table
     */
    protected $query;

    /**
     * @var mixed
     */
    protected $value;

    /**
     * BaseFilter constructor
     *
     * @access public
     * @param  mixed $value
     */
    public function __construct($value = null)
    {
        $this->value = $value;
    }

    /**
     * Get object instance
     *
     * @static
     * @access public
     * @param  mixed $value
     * @return static
     */
    public static function getInstance($value = null)
    {
        return new static($value);
    }

    /**
     * Set query
     *
     * @access public
     * @return $this
     */
    public function withQuery(Table $query)
    {
        $this->query = $query;
        return $this;
    }

    /**
     * Set the value
     *
     * @access public
     * @param  string $value
     * @return $this
     */
    public function withValue($value)
    {
        $this->value = $value;
        return $this;
    }

    /**
     * Escape the LIKE wildcards of the value, so that it is matched literally
     *
     * The opening bracket starts a character range with SQL Server.
     *
     * @access protected
     * @return string
     */
    protected function escapeLikeValue()
    {
        $escape = self::LIKE_ESCAPE_CHAR;

        return strtr((string) $this->value, [
            $escape => $escape.$escape,
            '%' => $escape.'%',
            '_' => $escape.'_',
            '[' => $escape.'[',
        ]);
    }
}
