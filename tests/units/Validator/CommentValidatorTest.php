<?php

declare(strict_types=1);

namespace KanboardTests\units\Validator;

use KanboardTests\units\Base;
use Kanboard\Validator\CommentValidator;
use Kanboard\Core\Security\Role;

class CommentValidatorTest extends Base
{
    public function testValidateMailCreation(): void
    {
        $commentValidator = new CommentValidator($this->container);

        $result = $commentValidator->validateEmailCreation([
            'user_id' => 1,
            'task_id' => 1,
            'comment' => 'blah',
            'visibility' => Role::APP_USER,
            'emails'  => 'test@localhost, another@localhost',
            'subject' => 'something',
        ]);

        $this->assertTrue($result[0]);

        $result = $commentValidator->validateEmailCreation([
            'user_id' => 1,
            'task_id' => 1,
            'comment' => 'blah',
            'visibility' => Role::APP_USER,
            'subject' => 'something',
        ]);

        $this->assertFalse($result[0]);

        $result = $commentValidator->validateEmailCreation([
            'user_id' => 1,
            'task_id' => 1,
            'comment' => 'blah',
            'emails'  => 'test@localhost, another@localhost',
            'subject' => 'something',
        ]);

        $this->assertFalse($result[0]);

        $result = $commentValidator->validateEmailCreation([
            'user_id' => 1,
            'task_id' => 1,
            'comment' => 'blah',
            'visibility' => 'admin',
            'emails'  => 'test@localhost, another@localhost',
            'subject' => 'something',
        ]);

        $this->assertFalse($result[0]);
    }

    public function testValidateCreation(): void
    {
        $commentValidator = new CommentValidator($this->container);

        $result = $commentValidator->validateCreation(['user_id' => 1, 'task_id' => 1, 'comment' => 'bla', 'visibility' => Role::APP_USER]);
        $this->assertTrue($result[0]);

        $result = $commentValidator->validateCreation(['user_id' => 1, 'task_id' => 1, 'comment' => '', 'visibility' => 'admin']);
        $this->assertFalse($result[0]);

        $result = $commentValidator->validateCreation(['user_id' => 1, 'task_id' => 1, 'comment' => '', 'visibility' => Role::APP_USER]);
        $this->assertFalse($result[0]);

        $result = $commentValidator->validateCreation(['user_id' => 1, 'task_id' => 'a', 'comment' => 'bla', 'visibility' => Role::APP_USER]);
        $this->assertFalse($result[0]);

        $result = $commentValidator->validateCreation(['user_id' => 'b', 'task_id' => 1, 'comment' => 'bla', 'visibility' => Role::APP_USER]);
        $this->assertFalse($result[0]);

        $result = $commentValidator->validateCreation(['user_id' => 1, 'comment' => 'bla', 'visibility' => Role::APP_USER]);
        $this->assertFalse($result[0]);

        $result = $commentValidator->validateCreation(['task_id' => 1, 'comment' => 'bla', 'visibility' => Role::APP_USER]);
        $this->assertTrue($result[0]);

        $result = $commentValidator->validateCreation(['user_id' => 1, 'task_id' => 1, 'comment' => 'bla']);
        $this->assertFalse($result[0]);

        $result = $commentValidator->validateCreation(['task_id' => 1, 'comment' => 'bla']);
        $this->assertFalse($result[0]);

        $result = $commentValidator->validateCreation(['comment' => 'bla']);
        $this->assertFalse($result[0]);

        $result = $commentValidator->validateCreation([]);
        $this->assertFalse($result[0]);
    }

    public function testValidateModification(): void
    {
        $commentValidator = new CommentValidator($this->container);

        $result = $commentValidator->validateModification(['id' => 1, 'comment' => 'bla']);
        $this->assertTrue($result[0]);

        $result = $commentValidator->validateModification(['id' => 1, 'comment' => '']);
        $this->assertFalse($result[0]);

        $result = $commentValidator->validateModification(['comment' => 'bla']);
        $this->assertFalse($result[0]);

        $result = $commentValidator->validateModification(['id' => 'b', 'comment' => 'bla']);
        $this->assertFalse($result[0]);

        $result = $commentValidator->validateModification([]);
        $this->assertFalse($result[0]);
    }
}
