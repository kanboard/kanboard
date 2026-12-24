<?php

declare(strict_types=1);

namespace KanboardTests\units\Validator;

use KanboardTests\units\Base;
use Kanboard\Validator\CurrencyValidator;

class CurrencyValidatorTest extends Base
{
    public function testValidation(): void
    {
        $currencyValidator = new CurrencyValidator($this->container);
        $result = $currencyValidator->validateCreation([]);
        $this->assertFalse($result[0]);

        $result = $currencyValidator->validateCreation(['currency' => 'EUR']);
        $this->assertFalse($result[0]);

        $result = $currencyValidator->validateCreation(['rate' => 1.9]);
        $this->assertFalse($result[0]);

        $result = $currencyValidator->validateCreation(['currency' => 'EUR', 'rate' => 'foobar']);
        $this->assertFalse($result[0]);

        $result = $currencyValidator->validateCreation(['currency' => 'EUR', 'rate' => 1.25]);
        $this->assertTrue($result[0]);
    }
}
