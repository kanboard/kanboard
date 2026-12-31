<?php

declare(strict_types=1);

namespace KanboardTests\units\Helper;

use KanboardTests\units\Base;
use Kanboard\Helper\TaskHelper;

class TaskHelperTest extends Base
{
    public function testSelectPriority(): void
    {
        $helper = new TaskHelper($this->container);
        $this->assertNotEmpty($helper->renderPriorityField(['priority_end' => '1', 'priority_start' => '5', 'priority_default' => '2'], []));
        $this->assertNotEmpty($helper->renderPriorityField(['priority_end' => '3', 'priority_start' => '1', 'priority_default' => '2'], []));
    }

    public function testFormatPriority(): void
    {
        $helper = new TaskHelper($this->container);

        $this->assertEquals(
            '<span class="task-priority" title="Task priority"><span class="ui-helper-hidden-accessible">Task priority </span>P2</span>',
            $helper->renderPriority(2)
        );

        $this->assertEquals(
            '<span class="task-priority" title="Task priority"><span class="ui-helper-hidden-accessible">Task priority </span>-P6</span>',
            $helper->renderPriority(-6)
        );
    }

    public function testRenderReference(): void
    {
        $helper = new TaskHelper($this->container);

        $this->assertSame('', $helper->renderReference(['reference' => '']));
        $this->assertSame('ABC-123', $helper->renderReference(['reference' => 'ABC-123']));
        $this->assertSame('javascript://x%0Aalert(document.cookie)', $helper->renderReference(['reference' => 'javascript://x%0Aalert(document.cookie)']));
        $this->assertStringStartsWith('<a href="https://example.org/"', $helper->renderReference(['reference' => 'https://example.org/']));
    }
}
