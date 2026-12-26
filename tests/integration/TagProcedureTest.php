<?php

declare(strict_types=1);

namespace KanboardTests\integration;

class TagProcedureTest extends BaseProcedureTest
{
    protected $projectName = 'My project with tags';

    public function testAll(): void
    {
        $this->assertCreateTeamProject();
        $this->assertCreateTag();
        $this->assertGetProjectTags();
        $this->assertGetAllTags();
        $this->assertUpdateTag();
        $this->assertRemoveTag();
    }

    public function assertCreateTag(): void
    {
        $this->assertNotFalse($this->app->createTag($this->projectId, 'some tag'));
    }

    public function assertGetProjectTags(): void
    {
        $tags = $this->app->getTagsByProject($this->projectId);
        $this->assertCount(1, $tags);
        $this->assertEquals('some tag', $tags[0]['name']);
    }

    public function assertGetAllTags(): void
    {
        $tags = $this->app->getAllTags();
        $this->assertCount(1, $tags);
        $this->assertEquals('some tag', $tags[0]['name']);
    }

    public function assertUpdateTag(): void
    {
        $tags = $this->app->getAllTags();
        $this->assertCount(1, $tags);
        $this->assertTrue($this->app->updateTag($tags[0]['id'], 'another tag'));

        $tags = $this->app->getAllTags();
        $this->assertCount(1, $tags);
        $this->assertEquals('another tag', $tags[0]['name']);
    }

    public function assertRemoveTag(): void
    {
        $tags = $this->app->getAllTags();
        $this->assertCount(1, $tags);
        $this->assertTrue($this->app->removeTag($tags[0]['id']));

        $tags = $this->app->getAllTags();
        $this->assertCount(0, $tags);
    }
}
