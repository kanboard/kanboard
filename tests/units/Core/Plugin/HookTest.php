<?php

declare(strict_types=1);

namespace KanboardTests\units\Core\Plugin;

use KanboardTests\units\Base;
use Kanboard\Core\Plugin\Hook;

class HookTest extends Base
{
    public function testGetListeners(): void
    {
        $hook = new Hook;
        $this->assertEmpty($hook->getListeners('myhook'));

        $hook->on('myhook', 'A');
        $hook->on('myhook', 'B');

        $this->assertEquals(['A', 'B'], $hook->getListeners('myhook'));
    }

    public function testExists(): void
    {
        $hook = new Hook;
        $this->assertFalse($hook->exists('myhook'));

        $hook->on('myhook', 'A');

        $this->assertTrue($hook->exists('myhook'));
    }

    public function testMergeWithNoBinding(): void
    {
        $hook = new Hook;
        $values = ['A', 'B'];

        $result = $hook->merge('myhook', $values, ['p' => 'c']);
        $this->assertEquals($values, $result);
    }

    public function testMergeWithBindings(): void
    {
        $hook = new Hook;
        $values = ['A', 'B'];
        $expected = ['A', 'B', 'c', 'D'];

        $hook->on('myhook', function ($p): array {
            return [$p];
        });

        $hook->on('myhook', function ($p): array {
            return ['D'];
        });

        $result = $hook->merge('myhook', $values, ['p' => 'c']);
        $this->assertEquals($expected, $result);
        $this->assertEquals($expected, $values);
    }

    public function testMergeWithBindingButReturningBadData(): void
    {
        $hook = new Hook;
        $values = ['A', 'B'];
        $expected = ['A', 'B'];

        $hook->on('myhook', function (): string {
            return 'string';
        });

        $result = $hook->merge('myhook', $values);
        $this->assertEquals($expected, $result);
        $this->assertEquals($expected, $values);
    }

    public function testFirstWithNoBinding(): void
    {
        $hook = new Hook;

        $result = $hook->first('myhook', ['p' => 2]);
        $this->assertEquals(null, $result);
    }

    public function testFirstWithMultipleBindings(): void
    {
        $hook = new Hook;

        $hook->on('myhook', function ($p): int|float {
            return $p + 1;
        });

        $hook->on('myhook', function ($p) {
            return $p;
        });

        $result = $hook->first('myhook', ['p' => 3]);
        $this->assertEquals(4, $result);
    }

    public function testHookWithReference(): void
    {
        $hook = new Hook();

        $hook->on('myhook', function (&$p): void {
            $p = 2;
        });

        $param = 123;
        $result = $hook->reference('myhook', $param);
        $this->assertSame(2, $result);
        $this->assertSame(2, $param);
    }
}
