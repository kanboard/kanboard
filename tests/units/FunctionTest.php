<?php

declare(strict_types=1);

namespace KanboardTests\units;

class FunctionTest extends Base
{
    public function testConvertPHPSizeToBytes(): void
    {
        $this->assertEquals(2097152, convert_php_size_to_bytes('2M'));
        $this->assertEquals(2048, convert_php_size_to_bytes('2 k'));
        $this->assertEquals(0, convert_php_size_to_bytes('0'));
    }

    public function testArrayColumnSum(): void
    {
        $input = [
            [
                'my_column' => 123
            ],
            [
                'my_column' => 456.7
            ],
            []
        ];

        $this->assertSame(579.7, array_column_sum($input, 'my_column'));
    }

    public function testArrayColumnIndex(): void
    {
        $input = [
            [
                'k1' => 11,
                'k2' => 22,
            ],
            [
                'k1' => 11,
                'k2' => 55,
            ],
            [
                'k1' => 33,
                'k2' => 44,
            ],
            []
        ];

        $expected = [
            11 => [
                [
                    'k1' => 11,
                    'k2' => 22,
                ],
                [
                    'k1' => 11,
                    'k2' => 55,
                ]
            ],
            33 => [
                [
                    'k1' => 33,
                    'k2' => 44,
                ]
            ]
        ];

        $this->assertSame($expected, array_column_index($input, 'k1'));
    }

    public function testArrayColumnIndexUnique(): void
    {
        $input = [
            [
                'k1' => 11,
                'k2' => 22,
            ],
            [
                'k1' => 11,
                'k2' => 55,
            ],
            [
                'k1' => 33,
                'k2' => 44,
            ],
            []
        ];

        $expected = [
            11 => [
                'k1' => 11,
                'k2' => 22,
            ],
            33 => [
                'k1' => 33,
                'k2' => 44,
            ]
        ];

        $this->assertSame($expected, array_column_index_unique($input, 'k1'));
    }

    public function testArrayMergeRelation(): void
    {
        $relations = [
            88 => [
                'id' => 123,
                'value' => 'test1',
            ],
            99 => [
                'id' => 456,
                'value' => 'test2',
            ],
            55 => []
        ];

        $input = [
            [],
            [
                'task_id' => 88,
                'title' => 'task1'
            ],
            [
                'task_id' => 99,
                'title' => 'task2'
            ],
            [
                'task_id' => 11,
                'title' => 'task3'
            ]
        ];

        $expected = [
            [
                'my_relation' => [],
            ],
            [
                'task_id' => 88,
                'title' => 'task1',
                'my_relation' => [
                    'id' => 123,
                    'value' => 'test1',
                ],
            ],
            [
                'task_id' => 99,
                'title' => 'task2',
                'my_relation' => [
                    'id' => 456,
                    'value' => 'test2',
                ],
            ],
            [
                'task_id' => 11,
                'title' => 'task3',
                'my_relation' => [],
            ]
        ];

        array_merge_relation($input, $relations, 'my_relation', 'task_id');

        $this->assertSame($expected, $input);
    }

    public function testSanitizePath(): void
    {
        // Test empty path
        $this->assertFalse(sanitize_path(''));

        // Test root path
        $this->assertEquals('/', sanitize_path('/'));

        // Test simple absolute path
        $this->assertEquals('/home/user/file.txt', sanitize_path('/home/user/file.txt'));

        // Test path with multiple slashes
        $this->assertEquals('/home/user/file.txt', sanitize_path('///home//user///file.txt'));

        // Test path with current directory references
        $this->assertEquals('/home/user/file.txt', sanitize_path('/home/./user/./file.txt'));

        // Test path with parent directory navigation
        $this->assertEquals('/home/file.txt', sanitize_path('/home/user/../file.txt'));

        // Test complex path with mixed navigation
        $this->assertEquals('/home/user/documents/file.txt', sanitize_path('/home/user/../user/./documents/../documents/file.txt'));

        // Test path trying to go above root
        $this->assertEquals('/', sanitize_path('/../../..'));

        // Test relative path (should be converted to absolute)
        $currentDir = getcwd();
        $this->assertEquals($currentDir . '/test/file.txt', sanitize_path('test/file.txt'));

        // Test relative path with parent navigation
        $expectedPath = dirname($currentDir) . '/file.txt';
        $this->assertEquals($expectedPath, sanitize_path('../file.txt'));

        // Test path with trailing slash removal
        $this->assertEquals('/home/user', sanitize_path('/home/user/'));

        // Test complex Windows-style path
        $this->assertEquals('C:\\Users\\John\\Documents\\file.txt', sanitize_path('C:\\Users\\John\\..\\John\\Documents\\file.txt'));

        // Test path with only dots and slashes
        $this->assertEquals('/', sanitize_path('/.././../'));

        // Test path with empty components
        $this->assertEquals('/home/user/file.txt', sanitize_path('/home//user///file.txt'));
    }

    public function testBuildAppVersion(): void
    {
        $hash = '07779a0cd9b6e087839e807f960b8a5a0b3a1866';

        $this->assertSame('1.2.60', build_app_version('v1.2.60', $hash));
        $this->assertSame('main.'.$hash, build_app_version('v1.2.60-3-g'.$hash, $hash));
        $this->assertSame('main.'.$hash, build_app_version('', $hash));
        $this->assertSame('main.'.$hash, build_app_version('$Format:%(describe:tags,abbrev=40)$', $hash));
    }
}
