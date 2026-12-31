<?php

declare(strict_types=1);

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TagModel;

class TagModelTest extends Base
{
    public function testCreation(): void
    {
        $tagModel = new TagModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $tagModel->create(0, 'Tag 1'));
        $this->assertEquals(2, $tagModel->create(1, 'Tag 1'));
        $this->assertEquals(3, $tagModel->create(1, 'Tag 2'));
        $this->assertFalse($tagModel->create(0, 'Tag 1'));
        $this->assertFalse($tagModel->create(1, 'Tag 2'));
    }

    public function testGetById(): void
    {
        $tagModel = new TagModel($this->container);
        $this->assertEquals(1, $tagModel->create(0, 'Tag 1'));

        $tag = $tagModel->getById(1);
        $this->assertEquals(0, $tag['project_id']);
        $this->assertEquals('Tag 1', $tag['name']);

        $tag = $tagModel->getById(3);
        $this->assertEmpty($tag);
    }

    public function testGetAll(): void
    {
        $tagModel = new TagModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $tagModel->create(0, 'Tag 1'));
        $this->assertEquals(2, $tagModel->create(1, 'Tag 2'));

        $tags = $tagModel->getAll();
        $this->assertCount(2, $tags);
        $this->assertEquals(0, $tags[0]['project_id']);
        $this->assertEquals('Tag 1', $tags[0]['name']);

        $this->assertEquals(1, $tags[1]['project_id']);
        $this->assertEquals('Tag 2', $tags[1]['name']);
    }

    public function testGetAllByProjectId(): void
    {
        $tagModel = new TagModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $tagModel->create(0, 'Tag 1'));
        $this->assertEquals(2, $tagModel->create(1, 'B'));
        $this->assertEquals(3, $tagModel->create(1, 'A'));

        $tags = $tagModel->getAllByProject(1);
        $this->assertCount(2, $tags);
        $this->assertEquals(1, $tags[0]['project_id']);
        $this->assertEquals('A', $tags[0]['name']);

        $this->assertEquals(1, $tags[1]['project_id']);
        $this->assertEquals('B', $tags[1]['name']);
    }

    public function testGetIdByName(): void
    {
        $tagModel = new TagModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $tagModel->create(0, 'Tag 1'));
        $this->assertEquals(2, $tagModel->create(1, 'Tag 1'));
        $this->assertEquals(3, $tagModel->create(1, 'Tag 3'));

        $this->assertEquals(1, $tagModel->getIdByName(1, 'tag 1'));
        $this->assertEquals(1, $tagModel->getIdByName(0, 'tag 1'));
        $this->assertEquals(3, $tagModel->getIdByName(1, 'TaG 3'));
    }

    public function testGetIdByNameWithLikeWildcards(): void
    {
        $tagModel = new TagModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $tagModel->create(1, 'abc'));
        $this->assertEquals(2, $tagModel->create(1, 'Release 2026'));

        $this->assertFalse($tagModel->getIdByName(1, 'a_c'));
        $this->assertFalse($tagModel->getIdByName(1, '%'));
        $this->assertFalse($tagModel->getIdByName(1, 'Release%'));

        $this->assertEquals(3, $tagModel->create(1, 'a_c'));
        $this->assertEquals(4, $tagModel->create(1, '50%'));
        $this->assertEquals(5, $tagModel->create(1, 'wow!'));

        $this->assertEquals(1, $tagModel->getIdByName(1, 'ABC'));
        $this->assertEquals(3, $tagModel->getIdByName(1, 'A_C'));
        $this->assertEquals(4, $tagModel->getIdByName(1, '50%'));
        $this->assertEquals(5, $tagModel->getIdByName(1, 'WOW!'));
        $this->assertFalse($tagModel->getIdByName(1, 'wow'));

        $this->assertEquals(6, $tagModel->create(1, '[b]'));
        $this->assertEquals(6, $tagModel->getIdByName(1, '[B]'));
        $this->assertFalse($tagModel->getIdByName(1, 'b'));
    }

    public function testExistsWithLikeWildcards(): void
    {
        $tagModel = new TagModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $tagModel->create(1, 'abc'));

        $this->assertFalse($tagModel->exists(1, 'a_c'));
        $this->assertFalse($tagModel->exists(1, '%'));
        $this->assertTrue($tagModel->exists(1, 'ABC'));
        $this->assertFalse($tagModel->exists(1, 'abc', 1));
    }

    public function testFindOrCreateTag(): void
    {
        $tagModel = new TagModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $tagModel->create(0, 'Tag 1'));

        $this->assertEquals(2, $tagModel->findOrCreateTag(1, 'Tag 2'));
        $this->assertEquals(2, $tagModel->findOrCreateTag(1, 'Tag 2'));
        $this->assertEquals(1, $tagModel->findOrCreateTag(1, 'Tag 1'));
    }

    public function testRemove(): void
    {
        $tagModel = new TagModel($this->container);
        $this->assertEquals(1, $tagModel->create(0, 'Tag 1'));

        $this->assertTrue($tagModel->remove(1));
        $this->assertFalse($tagModel->remove(1));
    }

    public function testUpdate(): void
    {
        $tagModel = new TagModel($this->container);
        $this->assertEquals(1, $tagModel->create(0, 'Tag 1'));
        $this->assertTrue($tagModel->update(1, 'Tag Updated', 'purple'));

        $tag = $tagModel->getById(1);
        $this->assertEquals(0, $tag['project_id']);
        $this->assertEquals('Tag Updated', $tag['name']);
        $this->assertEquals('purple', $tag['color_id']);
    }
}
