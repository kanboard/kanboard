<?php

namespace Kanboard\Controller;

/**
 * Project Edit Controller
 *
 * @package  Kanboard\Controller
 * @author   Frederic Guillot
 */
class ProjectEditController extends BaseController
{
    /**
     * Edit project
     *
     * @access public
     */
    public function show(array $values = [], array $errors = [])
    {
        $project = $this->getProject();

        $this->response->html($this->helper->layout->project('project_edit/show', [
            'owners' => $this->projectUserRoleModel->getAssignableUsersList($project['id'], true),
            'values' => empty($values) ? $project : $values,
            'errors' => $errors,
            'project' => $project,
            'title' => t('Edit project')
        ]));
    }

    /**
     * Validate and update a project
     *
     * @access public
     */
    public function update()
    {
        $this->checkCSRFForm();

        $project = $this->getProject();
        $values = $this->request->getValues();

        $values = $this->prepareValues($project, $values);
        list($valid, $errors) = $this->projectValidator->validateModification($values);

        if ($valid) {
            if ($this->projectModel->update($values)) {
                $this->flash->success(t('Project updated successfully.'));
                return $this->response->redirect($this->helper->url->to('ProjectEditController', 'show', ['project_id' => $project['id']]), true);
            } else {
                $this->flash->failure(t('Unable to update this project.'));
            }
        }

        return $this->show($values, $errors);
    }

    /**
     * Prepare form values
     *
     * @access private
     * @return array
     */
    private function prepareValues(array $project, array $values)
    {
        $values['id'] = $project['id'];

        if (isset($values['is_private'])) {
            if (! $this->helper->user->hasProjectAccess('ProjectCreationController', 'create', $project['id'])) {
                unset($values['is_private']);
            }
        } elseif ($project['is_private'] == 1 && ! isset($values['is_private'])) {
            if ($this->helper->user->hasProjectAccess('ProjectCreationController', 'create', $project['id'])) {
                $values += ['is_private' => 0];
            }
        }

        return $values;
    }
}
