<?php

declare(strict_types=1);

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TagDuplicationModel;
use Kanboard\Model\TagModel;

class TagDuplicationModelTest extends Base
{
    public function testProjectDuplication(): void
    {
        $tagModel = new TagModel($this->container);
        $tagDuplicationModel = new TagDuplicationModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'P1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'P2']));

        $this->assertEquals(1, $tagModel->create(0, 'Tag 1'));
        $this->assertEquals(2, $tagModel->create(1, 'Tag 2'));
        $this->assertEquals(3, $tagModel->create(1, 'Tag 3', 'green'));

        $this->assertTrue($tagDuplicationModel->duplicate(1, 2));

        $tags = $tagModel->getAllByProject(2);
        $this->assertCount(2, $tags);
        $this->assertEquals('Tag 2', $tags[0]['name']);
        $this->assertEquals('', $tags[0]['color_id']);
        $this->assertEquals('Tag 3', $tags[1]['name']);
        $this->assertEquals('green', $tags[1]['color_id']);
    }
}
