<?php

declare(strict_types=1);

namespace KanboardTests\units\Validator;

use KanboardTests\units\Base;
use Kanboard\Validator\ProjectValidator;
use Kanboard\Model\ProjectModel;

class ProjectValidatorTest extends Base
{
    public function testValidateCreation(): void
    {
        $projectValidator = new ProjectValidator($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'UnitTest1', 'identifier' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'UnitTest2']));

        $project = $projectModel->getById(1);
        $this->assertNotEmpty($project);
        $this->assertEquals('TEST1', $project['identifier']);

        $project = $projectModel->getById(2);
        $this->assertNotEmpty($project);
        $this->assertEquals('', $project['identifier']);

        $r = $projectValidator->validateCreation(['name' => 'test', 'identifier' => 'TEST1']);
        $this->assertFalse($r[0]);

        $r = $projectValidator->validateCreation(['name' => 'test', 'identifier' => 'test1']);
        $this->assertFalse($r[0]);

        $r = $projectValidator->validateCreation(['name' => 'test', 'identifier' => 'a-b-c']);
        $this->assertFalse($r[0]);

        $r = $projectValidator->validateCreation(['name' => 'test', 'identifier' => 'test 123']);
        $this->assertFalse($r[0]);
    }

    public function testValidateModification(): void
    {
        $projectValidator = new ProjectValidator($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'UnitTest1', 'identifier' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'UnitTest2', 'identifier' => 'TEST2']));

        $project = $projectModel->getById(1);
        $this->assertNotEmpty($project);
        $this->assertEquals('TEST1', $project['identifier']);

        $project = $projectModel->getById(2);
        $this->assertNotEmpty($project);
        $this->assertEquals('TEST2', $project['identifier']);

        $r = $projectValidator->validateModification(['id' => 1, 'name' => 'test', 'identifier' => 'TEST1']);
        $this->assertTrue($r[0]);

        $r = $projectValidator->validateModification(['id' => 1, 'identifier' => 'test3']);
        $this->assertTrue($r[0]);

        $r = $projectValidator->validateModification(['id' => 1, 'identifier' => '']);
        $this->assertTrue($r[0]);

        $r = $projectValidator->validateModification(['id' => 1, 'identifier' => 'TEST2']);
        $this->assertFalse($r[0]);

        $r = $projectValidator->validateModification(['id' => 1, 'name' => '']);
        $this->assertFalse($r[0]);

        $r = $projectValidator->validateModification(['id' => 1, 'name' => null]);
        $this->assertFalse($r[0]);
    }
}
