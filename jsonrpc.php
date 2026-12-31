<?php

require __DIR__.'/app/common.php';

if (API_CORS_ENABLED) {
    foreach (\Kanboard\Core\Http\Response::corsHeaders(API_CORS_ALLOW_ORIGIN) as $header => $value) {
        header($header.': '.$value);
    }

    // Browsers send preflight requests without credentials, so answer them
    // before the API authentication check.
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

echo $container['api']->execute();
