<?php

namespace Tests\Unit\Services\SiteBaseMap;

use App\Services\SiteBaseMap\SvgBaseMapSanitizer;
use DomainException;
use Tests\TestCase;

class SvgBaseMapSanitizerTest extends TestCase
{
    private SvgBaseMapSanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sanitizer = new SvgBaseMapSanitizer;
    }

    public function test_it_throws_on_empty_content(): void
    {
        $this->expectException(DomainException::class);

        $this->sanitizer->sanitizeAndExtract("   \n\t  ");
    }

    public function test_it_throws_on_non_svg_or_malformed_xml(): void
    {
        $this->expectException(DomainException::class);

        $this->sanitizer->sanitizeAndExtract('<html><body><p>Not SVG</p></body></html>');
    }

    public function test_it_removes_forbidden_tags_event_handlers_and_dangerous_uris(): void
    {
        $rawSvg = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xhtml="http://www.w3.org/1999/xhtml" viewBox="0, 0, 1200, 800" onload="alert(1)">
    <script>alert('xss')</script>
    <style>body { background: url(https://evil.example/track.png); }</style>
    <foreignObject><div>bad</div></foreignObject>
    <iframe src="https://evil.example"></iframe>
    <object data="https://evil.example"></object>
    <embed src="https://evil.example" />
    <animate attributeName="href" to="javascript:alert(1)" />
    <set attributeName="onbegin" to="alert(1)" />
    <use href="https://evil.example/x.svg#a" />
    <xhtml:script>alert('ns')</xhtml:script>
    <defs>
        <linearGradient id="grad1">
            <stop offset="0%" stop-color="#ffffff" />
            <stop offset="100%" stop-color="#cccccc" />
        </linearGradient>
    </defs>
    <g onclick="evil()">
        <a href="java&#x09;script:alert(1)"><text x="10" y="20">Bad Link</text></a>
        <a href="#safe-anchor"><rect x="10" y="10" width="50" height="30" style="fill: #fff; background: expression(alert(1))" /></a>
        <rect x="20" y="20" width="40" height="40" fill="url(#grad1)" stroke="#000" style="fill: #123456; stroke: #000; background-image: url(https://evil.example/bg.png)" />
        <rect x="30" y="30" width="10" height="10" fill="url(https://evil.example/evil.svg#g)" />
        <circle cx="50" cy="50" r="10" fill="#ff0000" />
        <image href="data:image/svg+xml;base64,PHN2Zz48L3N2Zz4=" formaction="vbscript:msgbox(1)" src="data:text/html,alert(1)" />
        <text x="15" y="25" font-size="10">Safe Label</text>
    </g>
</svg>
SVG;

        $result = $this->sanitizer->sanitizeAndExtract($rawSvg);

        $this->assertSame('0 0 1200 800', $result['viewbox']);
        $this->assertStringNotContainsString('<script', $result['xml']);
        $this->assertStringNotContainsString('<style', $result['xml']);
        $this->assertStringNotContainsString('foreignObject', $result['xml']);
        $this->assertStringNotContainsString('<iframe', $result['xml']);
        $this->assertStringNotContainsString('<object', $result['xml']);
        $this->assertStringNotContainsString('<embed', $result['xml']);
        $this->assertStringNotContainsString('<animate', $result['xml']);
        $this->assertStringNotContainsString('<set', $result['xml']);
        $this->assertStringNotContainsString('<use', $result['xml']);
        $this->assertStringNotContainsString('<a ', $result['xml']);
        $this->assertStringNotContainsString('<image', $result['xml']);
        $this->assertStringNotContainsString('xhtml:', $result['xml']);
        $this->assertStringNotContainsString('onload=', $result['xml']);
        $this->assertStringNotContainsString('onclick=', $result['xml']);
        $this->assertStringNotContainsString('javascript:', $result['xml']);
        $this->assertStringNotContainsString('vbscript:', $result['xml']);
        $this->assertStringNotContainsString('data:text/html', $result['xml']);
        $this->assertStringNotContainsString('data:image/svg+xml', $result['xml']);
        $this->assertStringNotContainsString('expression(', $result['xml']);
        $this->assertStringNotContainsString('evil.example', $result['xml']);

        $this->assertStringContainsString('<linearGradient id="grad1">', $result['xml']);
        $this->assertStringContainsString('fill="url(#grad1)"', $result['xml']);
        $this->assertStringContainsString('style="fill: #123456; stroke: #000;"', $result['xml']);
        $this->assertStringContainsString('<circle cx="50" cy="50" r="10" fill="#ff0000"/>', $result['xml']);
        $this->assertStringContainsString('Safe Label', $result['xml']);
    }

    public function test_it_rejects_doctype_with_internal_entity_subset(): void
    {
        $this->expectException(DomainException::class);

        $this->sanitizer->sanitizeAndExtract('<!DOCTYPE svg [<!ENTITY xxe "bad">]><svg xmlns="http://www.w3.org/2000/svg"><text>&xxe;</text></svg>');
    }

    public function test_it_strips_comments_and_processing_instructions(): void
    {
        $rawSvg = '<?xml version="1.0"?><?xml-stylesheet type="text/xsl" href="evil.xsl"?><svg xmlns="http://www.w3.org/2000/svg"><!-- secret --><rect width="10" height="10"/></svg>';

        $result = $this->sanitizer->sanitizeAndExtract($rawSvg);

        $this->assertStringNotContainsString('xml-stylesheet', $result['xml']);
        $this->assertStringNotContainsString('secret', $result['xml']);
        $this->assertStringContainsString('<rect width="10" height="10"/>', $result['xml']);
    }

    public function test_it_resolves_viewbox_from_lowercase_attribute_width_height_or_default(): void
    {
        $lowercaseViewboxSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewbox="-10.5  20  500.5, 300.25"><rect width="10" height="10"/></svg>';
        $this->assertSame('-10.5 20 500.5 300.25', $this->sanitizer->sanitizeAndExtract($lowercaseViewboxSvg)['viewbox']);

        $dimensionsSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="800px" height="600mm"><rect width="10" height="10"/></svg>';
        $this->assertSame('0 0 800 600', $this->sanitizer->sanitizeAndExtract($dimensionsSvg)['viewbox']);

        $percentSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="100%" height="100%"><rect width="10" height="10"/></svg>';
        $this->assertSame('0 0 842 1191', $this->sanitizer->sanitizeAndExtract($percentSvg)['viewbox']);
    }
}
