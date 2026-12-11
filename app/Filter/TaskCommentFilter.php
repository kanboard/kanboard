<?php

namespace Kanboard\Filter;

use Kanboard\Core\Filter\FilterInterface;
use Kanboard\Model\CommentModel;
use Kanboard\Model\TaskModel;
use PicoDb\Database;

/**
 * Filter tasks by comment
 *
 * @package filter
 * @author  Frederic Guillot
 */
class TaskCommentFilter extends BaseFilter implements FilterInterface
{
    /**
     * Database object
     *
     * @access private
     * @var Database
     */
    private $db;

    /**
     * Application role of the current user
     *
     * @access private
     * @var string
     */
    private $currentUserRole = '';

    /**
     * Get search attribute
     *
     * @access public
     * @return string[]
     */
    public function getAttributes()
    {
        return array('comment');
    }

    /**
     * Set database object
     *
     * @access public
     * @param  Database $db
     * @return $this
     */
    public function setDatabase(Database $db)
    {
        $this->db = $db;
        return $this;
    }

    /**
     * Set the application role of the current user
     *
     * @access public
     * @param  string $role
     * @return $this
     */
    public function setCurrentUserRole($role)
    {
        $this->currentUserRole = $role;
        return $this;
    }

    /**
     * Apply filter
     *
     * @access public
     * @return FilterInterface
     */
    public function apply()
    {
        $this->query->inSubquery(TaskModel::TABLE.'.id', $this->getSubQuery());

        return $this;
    }

    /**
     * Get task ids having this comment
     *
     * @access public
     * @return array
     */
    protected function getSubQuery()
    {
        return $this->db
            ->table(CommentModel::TABLE)
            ->columns(CommentModel::TABLE.'.task_id')
            ->in(CommentModel::TABLE.'.visibility', CommentModel::getVisibilitiesByRole($this->currentUserRole))
            ->ilike(CommentModel::TABLE.'.comment', '%'.$this->value.'%');
    }
}
