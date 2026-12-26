<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\CommentController;
use Kanboard\Controller\CommentMailController;
use Kanboard\Controller\TaskMailController;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * These forms are normally opened in a modal (AJAX). Opened as a page of their own (new tab, middle click),
 * they render the task layout, whose project header needs the project.
 */
class TaskLayoutProjectControllerTest extends Base
{
    public static function controllers(): array
    {
        return [
            'comment' => [CommentController::class, 'controller=CommentController&amp;action=save'],
            'comment by e-mail' => [CommentMailController::class, 'controller=CommentMailController&amp;action=save'],
            'task by e-mail' => [TaskMailController::class, 'controller=TaskMailController&amp;action=send'],
        ];
    }

    #[DataProvider('controllers')]
    public function testCreateRendersTheProjectHeaderAsAFullPage(string $class, string $formAction): void
    {
        $this->createProject();
        $html = $this->renderCreate($class, false);

        $this->assertStringContainsString('class="project-header"', $html);
        $this->assertStringContainsString($formAction, $html);
    }

    public function testTaskLayoutLoadsTheProjectWhenTheCallerDoesNotPassIt(): void
    {
        $this->createProject();
        $taskFinderModel = new TaskFinderModel($this->container);

        $html = $this->container['helper']->layout->task('comment/create', [
            'values' => ['project_id' => 1, 'task_id' => 1],
            'errors' => [],
            'task' => $taskFinderModel->getDetails(1),
        ]);

        $this->assertStringContainsString('class="project-header"', $html);
    }

    public function testTaskLayoutKeepsAProjectPassedByTheCaller(): void
    {
        $this->createProject();
        $projectModel = new ProjectModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);
        $this->assertEquals(2, $projectModel->create(['name' => 'Project B']));

        $html = $this->container['helper']->layout->task('comment/create', [
            'values' => ['project_id' => 1, 'task_id' => 1],
            'errors' => [],
            'task' => $taskFinderModel->getDetails(1),
            'project' => $projectModel->getById(2),
        ]);

        $this->assertStringContainsString('project_id=2', $html);
    }

    public function testPredefinedEmailSubjectsAreShownInTheModal(): void
    {
        $this->createProject();
        $projectModel = new ProjectModel($this->container);
        $this->assertTrue($projectModel->update(['id' => 1, 'predefined_email_subjects' => "Weekly report\r\nInvoice"]));

        $html = $this->renderCreate(TaskMailController::class, true);

        $this->assertStringContainsString('Weekly report', $html);
        $this->assertStringNotContainsString('class="project-header"', $html);
    }

    private function renderCreate(string $class, bool $ajax): string
    {
        $server = ['REQUEST_METHOD' => 'GET'];
        if ($ajax) {
            $server['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
        }

        $this->container['request'] = new Request($this->container, $server, ['task_id' => 1, 'project_id' => 1]);

        $html = null;
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['html'])
            ->getMock();
        $this->container['response']
            ->expects($this->once())
            ->method('html')
            ->willReturnCallback(function ($data) use (&$html): void {
                $html = $data;
            });

        $controller = new $class($this->container);
        $controller->create();

        return $html;
    }

    private function createProject(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'member', 'email' => 'member@example.org']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task A']));

        // A full page reads more of the session user (language, timezone, filter) than a form post does.
        $_SESSION['user'] = $userModel->getById(2);
        $_SESSION['user']['role'] = Role::APP_USER;
    }
}
