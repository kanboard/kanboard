<?php

declare(strict_types=1);

namespace KanboardTests\integration;

class ProjectFileProcedureTest extends BaseProcedureTest
{
    protected $projectName = 'My project to test project files';
    protected $fileId;

    public function testAll(): void
    {
        $this->assertCreateTeamProject();
        $this->assertCreateProjectFile();
        $this->assertGetProjectFile();
        $this->assertDownloadProjectFile();
        $this->assertGetAllFiles();
        $this->assertRemoveProjectFile();
        $this->assertRemoveAllProjectFiles();
    }

    public function assertCreateProjectFile(): void
    {
        $this->fileId = $this->app->createProjectFile($this->projectId, 'My file.txt', base64_encode('plain text file'));
        $this->assertNotFalse($this->fileId);
    }

    public function testCreateProjectFileWithCreator(): void
    {
        $this->assertCreateTeamProject();
        $this->assertTrue($this->app->addProjectUser($this->projectId, $this->userUserId, 'project-member'));

        $fileId = $this->app->createProjectFile($this->projectId, 'My file.txt', base64_encode('plain text file'), $this->userUserId);
        $this->assertNotFalse($fileId);
        $this->assertEquals($this->userUserId, $this->app->getProjectFile($this->projectId, $fileId)['user_id']);

        $this->assertFalse($this->app->createProjectFile($this->projectId, 'My file.txt', base64_encode('plain text file'), $this->adminUserId));
    }

    public function assertGetProjectFile(): void
    {
        $file = $this->app->getProjectFile($this->projectId, $this->fileId);
        $this->assertNotEmpty($file);
        $this->assertEquals('My file.txt', $file['name']);
    }

    public function assertDownloadProjectFile(): void
    {
        $content = $this->app->downloadProjectFile($this->projectId, $this->fileId);
        $this->assertNotEmpty($content);
        $this->assertEquals('plain text file', base64_decode($content));
    }

    public function assertGetAllFiles(): void
    {
        $files = $this->app->getAllProjectFiles($this->projectId);
        $this->assertCount(1, $files);
        $this->assertEquals('My file.txt', $files[0]['name']);
    }

    public function assertRemoveProjectFile(): void
    {
        $this->assertTrue($this->app->removeProjectFile($this->projectId, $this->fileId));

        $files = $this->app->getAllProjectFiles($this->projectId);
        $this->assertEmpty($files);
    }

    public function assertRemoveAllProjectFiles(): void
    {
        $this->assertCreateProjectFile();
        $this->assertCreateProjectFile();

        $this->assertTrue($this->app->removeAllProjectFiles($this->projectId));

        $files = $this->app->getAllProjectFiles($this->projectId);
        $this->assertEmpty($files);
    }
}
