<?php

namespace Tests\Feature;

use App\Support\SafeContent;
use Tests\TestCase;

class SafeContentTest extends TestCase
{
    public function test_rich_text_rendering_removes_active_content_and_preserves_formatting(): void
    {
        $html = SafeContent::html('<p onclick="bad()">Halo <strong>Scriptiva</strong></p><script>bad()</script><a href="java&#x73;cript:bad()">tautan</a><img src="data:text/html,bad" onerror="bad()"><a href="https://example.com">Aman</a>');
        $this->assertStringContainsString('<p>Halo <strong>Scriptiva</strong></p>', $html);
        $this->assertStringContainsString('href="https://example.com"', $html);
        $this->assertStringNotContainsString('bad()', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('data:text/html', $html);
    }
}
