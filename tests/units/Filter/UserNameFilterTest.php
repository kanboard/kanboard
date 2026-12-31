<?php

declare(strict_types=1);

namespace KanboardTests\units\Filter;

use KanboardTests\units\Base;
use Kanboard\Filter\UserNameFilter;
use Kanboard\Model\UserModel;

class UserNameFilterTest extends Base
{
    public function testFilterByUsernameOrName(): void
    {
        $userModel = new UserModel($this->container);
        $this->assertEquals(2, $userModel->create(['username' => 'jdoe', 'name' => 'John Doe']));
        $this->assertEquals(3, $userModel->create(['username' => 'msmith', 'name' => 'Mary Smith']));

        $this->assertSame(['jdoe'], $this->findUsernames('jd'));
        $this->assertSame(['msmith'], $this->findUsernames('smith'));
        $this->assertSame([], $this->findUsernames('nobody'));
    }

    public function testFilterByExactEmail(): void
    {
        $userModel = new UserModel($this->container);
        $this->assertEquals(2, $userModel->create(['username' => 'jdoe', 'email' => 'John.Doe@example.com']));
        $this->assertEquals(3, $userModel->create(['username' => 'msmith', 'email' => 'mary@example.com']));

        $this->assertSame(['jdoe'], $this->findUsernames('john.doe@example.com'));
        $this->assertSame(['msmith'], $this->findUsernames('MARY@example.com'));
    }

    public function testFilterDoesNotMatchPartialEmail(): void
    {
        $userModel = new UserModel($this->container);
        $this->assertEquals(2, $userModel->create(['username' => 'jdoe', 'email' => 'john@example.com']));

        $this->assertSame([], $this->findUsernames('@example.com'));
        $this->assertSame([], $this->findUsernames('john@'));
        $this->assertSame([], $this->findUsernames('example.com'));
        $this->assertSame([], $this->findUsernames('%@example.com'));
    }

    private function findUsernames(string $search)
    {
        $query = $this->container['db']->table(UserModel::TABLE);

        $filter = new UserNameFilter($search);
        $filter->withQuery($query);
        $filter->apply();

        return $query->asc('username')->findAllByColumn('username');
    }
}
