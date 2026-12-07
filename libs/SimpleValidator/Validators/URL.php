<?php

namespace SimpleValidator\Validators;

class URL extends Base
{
    public function execute(array $data)
    {
        if ($this->isFieldNotEmpty($data)) {
            $url = filter_var($data[$this->field], FILTER_VALIDATE_URL);
            return $url !== false && ! in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), array('javascript', 'data', 'vbscript'), true);
        }

        return true;
    }
}