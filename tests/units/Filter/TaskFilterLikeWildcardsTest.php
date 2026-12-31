<?php

declare(strict_types=1);

namespace KanboardTests\units\Filter;

use KanboardTests\units\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Filter\TaskAssigneeFilter;
use Kanboard\Filter\TaskCommentFilter;
use Kanboard\Filter\TaskCreatorFilter;
use Kanboard\Filter\TaskDescriptionFilter;
use Kanboard\Filter\TaskLinkFilter;
use Kanboard\Filter\TaskProjectFilter;
use Kanboard\Filter\TaskSearchFilter;
use Kanboard\Filter\TaskSubtaskAssigneeFilter;
use Kanboard\Filter\TaskSwimlaneFilter;
use Kanboard\Filter\TaskTagFilter;
use Kanboard\Filter\TaskTitleFilter;
use Kanboard\Model\CommentModel;
use Kanboard\Model\LinkModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\SubtaskModel;
use Kanboard\Model\SwimlaneModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;
use Kanboard\Model\TaskLinkModel;
use Kanboard\Model\TaskModel;
use Kanboard\Model\TaskTagModel;
use Kanboard\Model\UserModel;

class TaskFilterLikeWildcardsTest extends Base
{
    public function testTitleFilter(): void
    {
        $this->createTasks(['Budget 50% review', 'Budget 500 review', 'Release v1_2 notes', 'Release v1.2 notes', 'a!b', 'a!!b']);

        $this->assertSame(['Budget 50% review'], $this->search(new TaskTitleFilter(), '50%'));
        $this->assertSame(['Release v1_2 notes'], $this->search(new TaskTitleFilter(), 'V1_2'));
        $this->assertSame(['a!b'], $this->search(new TaskTitleFilter(), 'a!b'));
        $this->assertSame([], $this->search(new TaskTitleFilter(), '5%r'));
    }

    public function testSearchFilter(): void
    {
        $this->createTasks(['Budget 50% review', 'Budget 500 review', 'Invoice 2026-12', 'Invoice 2026_12']);

        $this->assertSame(['Budget 50% review'], $this->search($this->getSearchFilter(), '50%'));
        $this->assertSame(['Invoice 2026_12'], $this->search($this->getSearchFilter(), '2026_12'));
    }

    public function testSearchFilterMatchesDescriptionAndComment(): void
    {
        $commentModel = new CommentModel($this->container);
        $this->createTasks(['A', 'B', 'C', 'D'], ['A' => 'rate 5% only', 'B' => 'rate 50 only']);
        $this->assertEquals(1, $commentModel->create(['task_id' => 3, 'user_id' => 1, 'comment' => 'tax 5% due']));
        $this->assertEquals(2, $commentModel->create(['task_id' => 4, 'user_id' => 1, 'comment' => 'tax 500 due']));

        $this->assertSame(['A', 'C'], $this->search($this->getSearchFilter(), '5%'));
    }

    public function testDescriptionFilter(): void
    {
        $this->createTasks(['A', 'B'], ['A' => 'rate 5% only', 'B' => 'rate 50 only']);

        $this->assertSame(['A'], $this->search(new TaskDescriptionFilter(), '5%'));
    }

    public function testCommentFilter(): void
    {
        $commentModel = new CommentModel($this->container);
        $this->createTasks(['A', 'B']);
        $this->assertEquals(1, $commentModel->create(['task_id' => 1, 'user_id' => 1, 'comment' => 'file_v2']));
        $this->assertEquals(2, $commentModel->create(['task_id' => 2, 'user_id' => 1, 'comment' => 'fileXv2']));

        $filter = new TaskCommentFilter();
        $filter->setDatabase($this->container['db']);
        $filter->setCurrentUserRole(Role::APP_ADMIN);

        $this->assertSame(['A'], $this->search($filter, 'file_v2'));
    }

    public function testTagFilter(): void
    {
        $taskTagModel = new TaskTagModel($this->container);
        $this->createTasks(['A', 'B']);
        $this->assertTrue($taskTagModel->save(1, 1, ['phase_1']));
        $this->assertTrue($taskTagModel->save(1, 2, ['phase-1']));

        $filter = new TaskTagFilter();
        $filter->setDatabase($this->container['db']);

        $this->assertSame(['A'], $this->search($filter, 'phase_1'));
    }

    public function testSwimlaneFilter(): void
    {
        $swimlaneModel = new SwimlaneModel($this->container);
        $taskCreation = new TaskCreationModel($this->container);
        $this->assertEquals(1, (new ProjectModel($this->container))->create(['name' => 'Test']));
        $this->assertEquals(2, $swimlaneModel->create(1, 'Team_A'));
        $this->assertEquals(3, $swimlaneModel->create(1, 'TeamXA'));
        $this->assertEquals(1, $taskCreation->create(['title' => 'A', 'project_id' => 1, 'swimlane_id' => 2]));
        $this->assertEquals(2, $taskCreation->create(['title' => 'B', 'project_id' => 1, 'swimlane_id' => 3]));

        $this->assertSame(['A'], $this->search(new TaskSwimlaneFilter(), 'team_a'));
    }

    public function testAssigneeAndCreatorFilters(): void
    {
        $userModel = new UserModel($this->container);
        $this->assertEquals(2, $userModel->create(['username' => 'dev_one', 'name' => 'Dev One']));
        $this->assertEquals(3, $userModel->create(['username' => 'devXone', 'name' => 'Dev Two']));
        $this->assertEquals(1, (new ProjectModel($this->container))->create(['name' => 'Test']));
        $taskCreation = new TaskCreationModel($this->container);
        $this->assertEquals(1, $taskCreation->create(['title' => 'A', 'project_id' => 1, 'owner_id' => 2, 'creator_id' => 2]));
        $this->assertEquals(2, $taskCreation->create(['title' => 'B', 'project_id' => 1, 'owner_id' => 3, 'creator_id' => 3]));

        $this->assertSame(['A'], $this->search(new TaskAssigneeFilter(), 'dev_one'));
        $this->assertSame(['A'], $this->search(new TaskCreatorFilter(), 'dev_one'));
        $this->assertSame([], $this->search(new TaskAssigneeFilter(), '%'));
        $this->assertSame([], $this->search(new TaskCreatorFilter(), '%'));
    }

    public function testProjectFilter(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreation = new TaskCreationModel($this->container);
        $this->assertEquals(1, $projectModel->create(['name' => 'Team_A']));
        $this->assertEquals(2, $projectModel->create(['name' => 'TeamXA']));
        $this->assertEquals(1, $taskCreation->create(['title' => 'A', 'project_id' => 1]));
        $this->assertEquals(2, $taskCreation->create(['title' => 'B', 'project_id' => 2]));

        $this->assertSame(['A'], $this->search(new TaskProjectFilter(), 'team_a'));
    }

    public function testLinkFilter(): void
    {
        $linkModel = new LinkModel($this->container);
        $taskLinkModel = new TaskLinkModel($this->container);
        $this->createTasks(['A', 'B', 'C', 'D']);
        $firstLinkId = $linkModel->create('needs_review', 'reviewed_by');
        $secondLinkId = $linkModel->create('needsXreview', 'reviewedXby');
        $this->assertNotFalse($taskLinkModel->create(1, 2, $firstLinkId));
        $this->assertNotFalse($taskLinkModel->create(3, 4, $secondLinkId));

        $filter = new TaskLinkFilter();
        $filter->setDatabase($this->container['db']);

        $this->assertSame(['A'], $this->search($filter, 'needs_review'));
    }

    public function testSubtaskAssigneeFilter(): void
    {
        $userModel = new UserModel($this->container);
        $subtaskModel = new SubtaskModel($this->container);
        $this->assertEquals(2, $userModel->create(['username' => 'dev_one', 'name' => 'Dev One']));
        $this->assertEquals(3, $userModel->create(['username' => 'devXone', 'name' => 'Dev Two']));
        $this->createTasks(['A', 'B']);
        $this->assertEquals(1, $subtaskModel->create(['title' => 'S1', 'task_id' => 1, 'user_id' => 2]));
        $this->assertEquals(2, $subtaskModel->create(['title' => 'S2', 'task_id' => 2, 'user_id' => 3]));

        $filter = new TaskSubtaskAssigneeFilter();
        $filter->setDatabase($this->container['db']);

        $this->assertSame(['A'], $this->search($filter, 'dev_one'));
    }

    private function getSearchFilter(): TaskSearchFilter
    {
        $filter = new TaskSearchFilter();
        $filter->setDatabase($this->container['db']);
        $filter->setCurrentUserRole(Role::APP_ADMIN);

        return $filter;
    }

    private function createTasks(array $titles, array $descriptions = []): void
    {
        $taskCreation = new TaskCreationModel($this->container);
        $this->assertEquals(1, (new ProjectModel($this->container))->create(['name' => 'Test']));

        foreach ($titles as $index => $title) {
            $values = ['title' => $title, 'project_id' => 1];

            if (isset($descriptions[$title])) {
                $values['description'] = $descriptions[$title];
            }

            $this->assertEquals($index + 1, $taskCreation->create($values));
        }
    }

    private function search($filter, string $value): array
    {
        $query = (new TaskFinderModel($this->container))->getExtendedQuery();
        $filter->withQuery($query);
        $filter->withValue($value);
        $filter->apply();

        return $query->asc(TaskModel::TABLE.'.id')->findAllByColumn(TaskModel::TABLE.'.title');
    }
}
