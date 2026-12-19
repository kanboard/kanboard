<?php

namespace Kanboard\Controller;

use Kanboard\Core\Controller\PageNotFoundException;

/**
 * Project File Controller
 *
 * @package  Kanboard\Controller
 * @author   Frederic Guillot
 */
class ProjectFileController extends BaseController
{
    /**
     * File upload form
     *
     * @access public
     */
    public function create()
    {
        $project = $this->getProject();

        $this->response->html($this->template->render('project_file/create', [
            'project' => $project,
            'max_size' => get_upload_max_size(),
        ]));
    }

    /**
     * Save uploaded files
     *
     * @access public
     */
    public function save()
    {
        $this->checkReusableCSRFParam();
        $project = $this->getProject();
        $result = $this->projectFileModel->uploadFiles($project['id'], $this->request->getFileInfo('files'));

        if ($this->request->isAjax()) {
            if (! $result) {
                $this->response->json(['message' => t('Unable to upload files, check the permissions of your data folder.')], 500);
            } else {
                $this->response->json(['message' => 'OK']);
            }
        } else {
            if (! $result) {
                $this->flash->failure(t('Unable to upload files, check the permissions of your data folder.'));
            }

            $this->response->redirect($this->helper->url->to('ProjectOverviewController', 'show', ['project_id' => $project['id']]), true);
        }
    }

    /**
     * Remove a file
     *
     * @access public
     */
    public function remove()
    {
        $this->checkCSRFParam();
        $project = $this->getProject();
        $file = $this->getProjectFile($project);

        if ($this->projectFileModel->remove($file['id'])) {
            $this->flash->success(t('File removed successfully.'));
        } else {
            $this->flash->failure(t('Unable to remove this file.'));
        }

        $this->response->redirect($this->helper->url->to('ProjectOverviewController', 'show', ['project_id' => $project['id']]));
    }

    /**
     * Confirmation dialog before removing a file
     *
     * @access public
     */
    public function confirm()
    {
        $project = $this->getProject();
        $file = $this->getProjectFile($project);

        $this->response->html($this->template->render('project_file/remove', [
            'project' => $project,
            'file' => $file,
        ]));
    }

    protected function getProjectFile(array $project)
    {
        $file = $this->projectFileModel->getById($this->request->getIntegerParam('file_id'));

        if (empty($file) || $file['project_id'] != $project['id']) {
            throw new PageNotFoundException();
        }

        return $file;
    }
}
