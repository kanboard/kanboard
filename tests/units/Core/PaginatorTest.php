<?php

declare(strict_types=1);

namespace KanboardTests\units\Core;

use KanboardTests\units\Base;

class PaginatorTest extends Base
{
    public function testInvalidSortingKeepsBothDefaults(): void
    {
        foreach ([
            ['nonexistent.column', 'ASC'],
            ['projects.name', 'ASC'],
            ['projects.id', 'invalid'],
            [['projects.id'], 'ASC'],
            ['projects.id', ['ASC']],
        ] as [$order, $direction]) {
            $this->container['request']->setParams(['order' => $order, 'direction' => $direction]);
            $paginator = $this->container['paginator']
                ->setOrder('project_name')
                ->setDirection('DESC')
                ->setAllowedOrders(['projects.id', 'project_name'])
                ->calculate();

            $this->assertSame(['project_name', 'DESC'], $paginator->getSorting());
        }
    }

    public function testAllowedColumnsAndAliases(): void
    {
        $this->container['projectModel']->create(['name' => 'Beta']);
        $this->container['projectModel']->create(['name' => 'Alpha']);

        foreach ([
            ['projects.id', 'asc', ['Beta', 'Alpha']],
            ['projects.id', 'DESC', ['Alpha', 'Beta']],
            ['project_name', 'ASC', ['Alpha', 'Beta']],
            ['project_name', 'dEsC', ['Beta', 'Alpha']],
        ] as [$order, $direction, $expected]) {
            $this->container['request']->setParams(['order' => $order, 'direction' => $direction]);
            $paginator = $this->container['paginator']
                ->setMax(10)
                ->setOrder('projects.id')
                ->setAllowedOrders(['projects.id', 'project_name'])
                ->setQuery($this->container['db']->table('projects')->columns('projects.id', 'projects.name AS project_name'))
                ->calculate();

            $this->assertSame([$order, strtoupper($direction)], $paginator->getSorting());
            $this->assertSame($expected, array_column($paginator->getCollection(), 'project_name'));
        }
    }

    public function testOptionalAllowedOrders(): void
    {
        $this->container['request']->setParams(['order' => 'projects.id', 'direction' => 'DESC']);
        $paginator = $this->container['paginator']->calculate();
        $this->assertSame(['projects.id', 'DESC'], $paginator->getSorting());

        $paginator = $this->container['paginator']->setAllowedOrders([])->calculate();
        $this->assertSame(['', 'ASC'], $paginator->getSorting());
    }

    public function testIdentifierCheckStillAppliesWithoutAColumnList(): void
    {
        $this->container['request']->setParams(['order' => 'invalid column']);
        $paginator = $this->container['paginator']
            ->setQuery($this->container['db']->table('projects'))
            ->calculate();

        $paginator->getCollection();
        $this->assertSame(['', 'ASC'], $paginator->getSorting());
    }
}
