<?php

declare(strict_types=1);

namespace KanboardTests\units\Validator;

use KanboardTests\units\Base;
use Kanboard\Validator\ExternalLinkValidator;

class ExternalLinkValidatorTest extends Base
{
    public function testValidateCreation(): void
    {
        $externalLinkValidator = new ExternalLinkValidator($this->container);

        $result = $externalLinkValidator->validateCreation(['url' => 'http://somewhere', 'task_id' => 1, 'title' => 'Title', 'link_type' => 'weblink', 'dependency' => 'related']);
        $this->assertTrue($result[0]);

        $result = $externalLinkValidator->validateCreation(['url' => 'http://somewhere', 'task_id' => 'abc', 'title' => 'Title', 'link_type' => 'weblink', 'dependency' => 'related']);
        $this->assertFalse($result[0]);

        $result = $externalLinkValidator->validateCreation(['url' => 'http://somewhere', 'task_id' => 1, 'title' => 'Title', 'link_type' => 'weblink']);
        $this->assertFalse($result[0]);

        $result = $externalLinkValidator->validateCreation(['url' => 'http://somewhere', 'task_id' => 1, 'title' => 'Title', 'dependency' => 'related']);
        $this->assertFalse($result[0]);

        $result = $externalLinkValidator->validateCreation(['url' => 'http://somewhere', 'task_id' => 1, 'link_type' => 'weblink', 'dependency' => 'related']);
        $this->assertFalse($result[0]);

        $result = $externalLinkValidator->validateCreation(['url' => 'http://somewhere', 'title' => 'Title', 'link_type' => 'weblink', 'dependency' => 'related']);
        $this->assertFalse($result[0]);

        $result = $externalLinkValidator->validateCreation(['task_id' => 1, 'title' => 'Title', 'link_type' => 'weblink', 'dependency' => 'related']);
        $this->assertFalse($result[0]);

        $result = $externalLinkValidator->validateCreation(['url' => 'javascript://x%0Aalert(document.cookie)', 'task_id' => 1, 'title' => 'Title', 'link_type' => 'file', 'dependency' => 'related']);
        $this->assertFalse($result[0]);

        $result = $externalLinkValidator->validateCreation(['url' => 'JavaScript://x%0Aalert(1)', 'task_id' => 1, 'title' => 'Title', 'link_type' => 'file', 'dependency' => 'related']);
        $this->assertFalse($result[0]);

        $result = $externalLinkValidator->validateCreation(['url' => 'data://text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==', 'task_id' => 1, 'title' => 'Title', 'link_type' => 'file', 'dependency' => 'related']);
        $this->assertFalse($result[0]);

        $result = $externalLinkValidator->validateCreation(['url' => 'vbscript://x', 'task_id' => 1, 'title' => 'Title', 'link_type' => 'file', 'dependency' => 'related']);
        $this->assertFalse($result[0]);

        $result = $externalLinkValidator->validateCreation(['url' => 'file:///tmp/test.txt', 'task_id' => 1, 'title' => 'Title', 'link_type' => 'file', 'dependency' => 'related']);
        $this->assertTrue($result[0]);
    }

    public function testValidateModification(): void
    {
        $validator = new ExternalLinkValidator($this->container);

        $result = $validator->validateModification(['id' => 1, 'url' => 'http://somewhere', 'task_id' => 1, 'title' => 'Title', 'link_type' => 'weblink', 'dependency' => 'related']);
        $this->assertTrue($result[0]);

        $result = $validator->validateModification(['id' => 1, 'url' => 'http://somewhere', 'task_id' => 'abc', 'title' => 'Title', 'link_type' => 'weblink', 'dependency' => 'related']);
        $this->assertFalse($result[0]);

        $result = $validator->validateModification(['id' => 1, 'url' => 'http://somewhere', 'task_id' => 1, 'title' => 'Title', 'link_type' => 'weblink']);
        $this->assertFalse($result[0]);

        $result = $validator->validateModification(['id' => 1, 'url' => 'http://somewhere', 'task_id' => 1, 'title' => 'Title', 'dependency' => 'related']);
        $this->assertFalse($result[0]);

        $result = $validator->validateModification(['id' => 1, 'url' => 'http://somewhere', 'task_id' => 1, 'link_type' => 'weblink', 'dependency' => 'related']);
        $this->assertFalse($result[0]);

        $result = $validator->validateModification(['id' => 1, 'url' => 'http://somewhere', 'title' => 'Title', 'link_type' => 'weblink', 'dependency' => 'related']);
        $this->assertFalse($result[0]);

        $result = $validator->validateModification(['id' => 1, 'task_id' => 1, 'title' => 'Title', 'link_type' => 'weblink', 'dependency' => 'related']);
        $this->assertFalse($result[0]);

        $result = $validator->validateModification(['url' => 'http://somewhere', 'task_id' => 1, 'title' => 'Title', 'link_type' => 'weblink', 'dependency' => 'related']);
        $this->assertFalse($result[0]);
    }
}
