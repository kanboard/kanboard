<?php

namespace Kanboard\Model;

use Kanboard\Core\Base;

/**
 * Action Parameter Model
 *
 * @package  Kanboard\Model
 * @author   Frederic Guillot
 */
class ActionParameterModel extends Base
{
    /**
     * SQL table name
     *
     * @var string
     */
    const TABLE = 'action_has_params';

    /**
     * Get all action params
     *
     * @access public
     * @return array
     */
    public function getAll()
    {
        $params = $this->db->table(self::TABLE)->findAll();
        return $this->toDictionary($params);
    }

    /**
     * Get all params for a list of actions
     *
     * @access public
     * @return array
     */
    public function getAllByActions(array $action_ids)
    {
        $params = $this->db->table(self::TABLE)->in('action_id', $action_ids)->findAll();
        return $this->toDictionary($params);
    }

    /**
     * Build params dictionary
     *
     * @access private
     * @return array
     */
    private function toDictionary(array $params): array
    {
        $result = [];

        foreach ($params as $param) {
            $result[$param['action_id']][$param['name']] = $param['value'];
        }

        return $result;
    }

    /**
     * Get all action params for a given action
     *
     * @access public
     * @param  integer $action_id
     * @return array
     */
    public function getAllByAction($action_id)
    {
        return $this->db->hashtable(self::TABLE)->eq('action_id', $action_id)->getAll('name', 'value');
    }

    /**
     * Insert new parameters for an action
     *
     * @access public
     * @param  integer $action_id
     * @return boolean
     */
    public function create($action_id, array $values)
    {
        foreach ($values['params'] as $name => $value) {
            $param = [
                'action_id' => $action_id,
                'name' => $name,
                'value' => $value,
            ];

            if (! $this->db->table(self::TABLE)->save($param)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Duplicate action parameters
     *
     * @access public
     * @param  integer  $project_id
     * @param  integer  $action_id
     * @return boolean
     */
    public function duplicateParameters($project_id, $action_id, array $params)
    {
        $params = $this->resolveParameters($project_id, $params);

        if ($params === false) {
            return false;
        }

        return $this->create($action_id, ['params' => $params]);
    }

    /**
     * Resolve all action parameters according to another project
     *
     * @access public
     * @param  integer  $project_id
     * @param  array    $params
     * @return array|false
     */
    public function resolveParameters($project_id, array $params)
    {
        $values = [];

        foreach ($params as $name => $value) {
            $resolved = $this->resolveParameter($project_id, $name, $value);

            if ($resolved === false) {
                $this->logger->error('ActionParameter::resolveParameters => unable to resolve '.$name.'='.$value);
                return false;
            }

            $values[$name] = $resolved;
        }

        return $values;
    }

    /**
     * Resolve action parameter values according to another project
     *
     * @access private
     * @param  integer $project_id
     * @param  string  $name
     * @param  string  $value
     * @return mixed
     */
    private function resolveParameter($project_id, $name, $value)
    {
        switch ($name) {
            case 'project_id':
                return $value != $project_id ? $value : false;
            case 'category_id':
                if ($value == 0) {
                    return 0;
                }
                return $this->categoryModel->getIdByName($project_id, $this->categoryModel->getNameById($value)) ?: false;
            case 'src_column_id':
            case 'dest_column_id':
            case 'dst_column_id':
            case 'column_id':
                $column = $this->columnModel->getById($value);
                return empty($column) ? false : ($this->columnModel->getColumnIdByTitle($project_id, $column['title']) ?: false);
            case 'user_id':
            case 'owner_id':
                if ($value == 0) {
                    return 0;
                }
                return $this->projectPermissionModel->isAssignable($project_id, $value) ? $value : false;
            case 'dest_swimlane_id':
            case 'swimlane_id':
                $column = $this->swimlaneModel->getById($value);
                return empty($column) ? false : ($this->swimlaneModel->getIdByName($project_id, $column['name']) ?: false);
            default:
                return $value;
        }
    }
}
