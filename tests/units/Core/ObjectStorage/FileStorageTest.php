<?php

declare(strict_types=1);

namespace KanboardTests\units\Core\ObjectStorage;

use KanboardTests\units\Base;
use Kanboard\Core\ObjectStorage\FileStorage;
use Kanboard\Core\ObjectStorage\ObjectStorageException;

class FileStorageTest extends Base
{
    private ?string $tempDir = null;
    private ?FileStorage $storage = null;

    protected function setUp(): void
    {
        // Create temporary directory for testing
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kanboard_test_' . uniqid();
        mkdir($this->tempDir);
        $this->storage = new FileStorage($this->tempDir);
    }

    protected function tearDown(): void
    {
        // Clean up temporary directory after tests
        $this->removeDirectory($this->tempDir);
        $this->removeDirectory($this->tempDir . '_sibling');
    }

    private function removeDirectory($dir): void
    {
        if (!file_exists($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . DIRECTORY_SEPARATOR . $file;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }

    public function testConstructorWithInvalidDirectory(): void
    {
        $this->expectException(ObjectStorageException::class);
        new FileStorage('/path/that/does/not/exist');
    }

    public function testPutAndGet(): void
    {
        $key = 'test.txt';
        $content = 'Hello World';

        $this->storage->put($key, $content);

        $this->assertFileExists($this->tempDir . DIRECTORY_SEPARATOR . $key);
        $this->assertEquals($content, $this->storage->get($key));
    }

    public function testPutAndGetWithSubdirectory(): void
    {
        $key = 'subdir/test.txt';
        $content = 'Hello World';

        $this->storage->put($key, $content);

        $this->assertFileExists($this->tempDir . DIRECTORY_SEPARATOR . $key);
        $this->assertEquals($content, $this->storage->get($key));
    }

    public function testGetNonExistentFile(): void
    {
        $this->expectException(ObjectStorageException::class);
        $this->storage->get('nonexistent.txt');
    }

    public function testMoveFile(): void
    {
        $sourceFile = $this->tempDir . DIRECTORY_SEPARATOR . 'source.txt';
        $key = 'destination.txt';
        file_put_contents($sourceFile, 'Test Content');

        $result = $this->storage->moveFile($sourceFile, $key);

        $this->assertTrue($result);
        $this->assertFileDoesNotExist($sourceFile);
        $this->assertFileExists($this->tempDir . DIRECTORY_SEPARATOR . $key);
        $this->assertEquals('Test Content', file_get_contents($this->tempDir . DIRECTORY_SEPARATOR . $key));
    }

    public function testRemoveFile(): void
    {
        $key = 'test.txt';
        $content = 'Hello World';

        $this->storage->put($key, $content);
        $this->assertTrue($this->storage->remove($key));
        $this->assertFileDoesNotExist($this->tempDir . DIRECTORY_SEPARATOR . $key);
    }

    public function testRemoveFileWithEmptyDirectory(): void
    {
        $key = 'subdir/test.txt';
        $content = 'Hello World';

        $this->storage->put($key, $content);
        $this->assertTrue($this->storage->remove($key));

        // Check that both file and directory are removed
        $this->assertFileDoesNotExist($this->tempDir . DIRECTORY_SEPARATOR . $key);
        $this->assertDirectoryDoesNotExist($this->tempDir . DIRECTORY_SEPARATOR . 'subdir');
    }

    public function testOutput(): void
    {
        $key = 'test.txt';
        $content = 'Hello World';

        $this->storage->put($key, $content);

        ob_start();
        $this->storage->output($key);
        $output = ob_get_clean();

        $this->assertEquals($content, $output);
    }

    public function testPathTraversal(): void
    {
        $this->expectException(ObjectStorageException::class);
        $this->storage->get('../outside.txt');
    }

    public function testGetRejectsSiblingFolderWithSamePrefix(): void
    {
        mkdir($this->tempDir . '_sibling');
        file_put_contents($this->tempDir . '_sibling' . DIRECTORY_SEPARATOR . 'file.txt', 'secret');

        $this->expectException(ObjectStorageException::class);
        $this->storage->get('../' . basename($this->tempDir) . '_sibling/file.txt');
    }

    public function testSanitizePathRejectsSiblingFolderWithSamePrefix(): void
    {
        $this->expectException(ObjectStorageException::class);
        $this->storage->getSanitizedFilePath('../' . basename($this->tempDir) . '_sibling/file.txt');
    }

    public function testSanitizePathOutsideBaseDir(): void
    {
        $this->expectException(ObjectStorageException::class);
        $this->assertEquals($this->tempDir . DIRECTORY_SEPARATOR . 'outside.txt', $this->storage->getSanitizedFilePath('../outside.txt'));
    }

    public function testGetSanitizedFilePath(): void
    {
        $this->assertEquals($this->tempDir . DIRECTORY_SEPARATOR . 'subdir' . DIRECTORY_SEPARATOR . 'file.txt', $this->storage->getSanitizedFilePath('subdir/file.txt'));
        $this->assertEquals($this->tempDir . DIRECTORY_SEPARATOR . 'file.txt', $this->storage->getSanitizedFilePath('file.txt'));
    }
}
