<?php

declare(strict_types=1);

namespace KanboardTests\units\Decorator;

use KanboardTests\units\Base;
use Kanboard\Decorator\MetadataCacheDecorator;
use Kanboard\Core\Cache\MemoryCache;
use Kanboard\Model\UserMetadataModel;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class MetadataCacheDecoratorTest extends Base
{
    protected $cachePrefix = 'cache_prefix';
    protected $entityId = 123;

    /**
     * @var \PHPUnit_Framework_MockObject_MockObject
     */
    protected $cacheMock;

    /**
     * @var \PHPUnit_Framework_MockObject_MockObject
     */
    protected $metadataModelMock;

    /**
     * @var MetadataCacheDecorator
     */
    protected $metadataCacheDecorator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cacheMock = $this
            ->getMockBuilder(MemoryCache::class)
            ->onlyMethods([
                'set',
                'get',
            ])
            ->getMock();

        $this->metadataModelMock = $this
            ->getMockBuilder(UserMetadataModel::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods([
                'getAll',
                'save',
            ])
            ->getMock()
        ;

        $this->metadataCacheDecorator = new MetadataCacheDecorator(
            $this->cacheMock,
            $this->metadataModelMock,
            $this->cachePrefix,
            $this->entityId
        );
    }

    public function testSet(): void
    {
        $this->cacheMock
            ->expects($this->once())
            ->method('set');

        $this->metadataModelMock
            ->expects($this->once())
            ->method('save');

        $this->metadataModelMock
            ->expects($this->once())
            ->method('getAll')
            ->with($this->entityId)
        ;

        $this->metadataCacheDecorator->set('key', 'value');
    }

    public function testGetWithCache(): void
    {
        $this->cacheMock
            ->expects($this->once())
            ->method('get')
            ->with($this->cachePrefix.$this->entityId)
            ->willReturn(['key' => 'foobar'])
        ;

        $this->assertEquals('foobar', $this->metadataCacheDecorator->get('key', 'default'));
    }

    public function testGetWithCacheAndDefaultValue(): void
    {
        $this->cacheMock
            ->expects($this->once())
            ->method('get')
            ->with($this->cachePrefix.$this->entityId)
            ->willReturn(['key1' => 'foobar'])
        ;

        $this->assertEquals('default', $this->metadataCacheDecorator->get('key', 'default'));
    }

    public function testGetWithoutCache(): void
    {
        $this->cacheMock
            ->expects($this->once())
            ->method('get')
            ->with($this->cachePrefix.$this->entityId)
            ->willReturn(null)
        ;

        $this->cacheMock
            ->expects($this->once())
            ->method('set')
            ->with(
                $this->cachePrefix.$this->entityId,
                ['key' => 'something']
            )
        ;

        $this->metadataModelMock
            ->expects($this->once())
            ->method('getAll')
            ->with($this->entityId)
            ->willReturn(['key' => 'something'])
        ;

        $this->assertEquals('something', $this->metadataCacheDecorator->get('key', 'default'));
    }
}
