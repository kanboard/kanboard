<?php

namespace KanboardTests\units\Core\Http;

use KanboardTests\units\Base;
use Kanboard\Core\Http\Response;

class ResponseTest extends Base
{
    public function testCorsHeadersAllowAnyOrigin(): void
    {
        $headers = Response::corsHeaders('*');

        $this->assertEquals('*', $headers['Access-Control-Allow-Origin']);
        $this->assertEquals('GET, POST, OPTIONS', $headers['Access-Control-Allow-Methods']);
        $this->assertEquals('Authorization, Content-Type', $headers['Access-Control-Allow-Headers']);
        $this->assertEquals('86400', $headers['Access-Control-Max-Age']);
        $this->assertArrayNotHasKey('Vary', $headers);
    }

    public function testCorsHeadersForSpecificOriginVaryOnOrigin(): void
    {
        $headers = Response::corsHeaders('https://example.com');

        $this->assertEquals('https://example.com', $headers['Access-Control-Allow-Origin']);
        $this->assertEquals('Origin', $headers['Vary']);
    }
}
