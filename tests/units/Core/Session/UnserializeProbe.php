<?php

declare(strict_types=1);

namespace KanboardTests\units\Core\Session;

class UnserializeProbe
{
    public static bool $unserialized = false;

    public function __wakeup(): void
    {
        self::$unserialized = true;
    }
}
