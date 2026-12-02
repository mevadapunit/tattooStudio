<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\Site;

use App\Domain\Site\Services\HtmlSanitizer;
use Tests\TestCase;

/** The DOMDocument allowlist used for everything saved in Admin › Site pages. */
final class HtmlSanitizerTest extends TestCase
{
    private HtmlSanitizer $html;

    protected function setUp(): void
    {
        parent::setUp();
        $this->html = new HtmlSanitizer;
    }

    public function test_scripts_handlers_and_bad_urls_are_removed(): void
    {
        $out = $this->html->clean('<p onclick="x()" style="color:red;position:fixed">Hi<script>alert(1)</script><a href="javascript:alert(1)" target="_blank">l</a><img src="x" onerror="alert(1)"></p>');
        $this->assertSame('<p style="color: red;">Hi<a target="_blank" rel="noopener noreferrer">l</a><img src="x"></p>', $out);
    }

    public function test_only_known_iframe_hosts_are_kept(): void
    {
        $this->assertSame('', $this->html->clean('<iframe src="https://evil.example/x"></iframe>'));
        $this->assertSame('', $this->html->clean('<iframe src="https://www.google.com/search?q=x"></iframe>'));
        $this->assertStringContainsString('youtube-nocookie.com', $this->html->clean('<iframe src="https://www.youtube-nocookie.com/embed/abc"></iframe>'));
        $this->assertStringContainsString('/maps/embed', $this->html->clean('<iframe src="https://www.google.com/maps/embed?pb=1"></iframe>'));
    }

    public function test_plain_text_and_code_blocks_are_left_alone(): void
    {
        $this->assertSame('Tom &amp; Jerry &lt;3', $this->html->clean('Tom & Jerry <3'));
        $this->assertSame('5 > 3 & 2', $this->html->clean('5 > 3 & 2'));
        $out = $this->html->deep([['t' => 'code', 'text' => '<b>x</b>'], ['t' => 'p', 'html' => '<b onclick="y">x</b>', 'href' => 'javascript:alert(1)']]);
        $this->assertSame('<b>x</b>', $out[0]['text']);
        $this->assertSame('<b>x</b>', $out[1]['html']);
        $this->assertSame('', $out[1]['href']);
    }

    public function test_svg_icons_keep_shapes_only(): void
    {
        $this->assertSame('<svg viewbox="0 0 1 1"><path d="M0"></path></svg>', $this->html->cleanSvg('<svg viewBox="0 0 1 1" onload="x"><path d="M0"/><script>1</script><foreignObject>x</foreignObject></svg>'));
    }
}
