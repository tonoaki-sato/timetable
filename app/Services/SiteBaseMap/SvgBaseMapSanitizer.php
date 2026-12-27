<?php

namespace App\Services\SiteBaseMap;

use DomainException;
use DOMAttr;
use DOMComment;
use DOMDocument;
use DOMDocumentType;
use DOMElement;
use DOMNode;
use DOMProcessingInstruction;

class SvgBaseMapSanitizer
{
    private const string SVG_NAMESPACE = 'http://www.w3.org/2000/svg';

    /**
     * 許可する静的SVG要素（ホワイトリスト）
     *
     * @var array<int, string>
     */
    private const array ALLOWED_TAGS = [
        'svg',
        'g',
        'defs',
        'title',
        'desc',
        'metadata',
        'rect',
        'circle',
        'ellipse',
        'line',
        'polyline',
        'polygon',
        'path',
        'text',
        'tspan',
        'clippath',
        'mask',
        'lineargradient',
        'radialgradient',
        'stop',
        'pattern',
        'marker',
        'symbol',
    ];

    /**
     * 許可するSVG属性（ホワイトリスト）
     *
     * @var array<int, string>
     */
    private const array ALLOWED_ATTRIBUTES = [
        'id',
        'class',
        'viewbox',
        'preserveaspectratio',
        'width',
        'height',
        'x',
        'y',
        'x1',
        'y1',
        'x2',
        'y2',
        'cx',
        'cy',
        'r',
        'rx',
        'ry',
        'd',
        'points',
        'transform',
        'fill',
        'fill-opacity',
        'fill-rule',
        'stroke',
        'stroke-width',
        'stroke-opacity',
        'stroke-linecap',
        'stroke-linejoin',
        'stroke-miterlimit',
        'stroke-dasharray',
        'stroke-dashoffset',
        'opacity',
        'color',
        'display',
        'visibility',
        'font-family',
        'font-size',
        'font-weight',
        'font-style',
        'font-variant',
        'letter-spacing',
        'word-spacing',
        'text-anchor',
        'dominant-baseline',
        'alignment-baseline',
        'baseline-shift',
        'dx',
        'dy',
        'rotate',
        'textlength',
        'lengthadjust',
        'paint-order',
        'shape-rendering',
        'text-rendering',
        'vector-effect',
        'clip-path',
        'clip-rule',
        'mask',
        'offset',
        'stop-color',
        'stop-opacity',
        'gradientunits',
        'gradienttransform',
        'spreadmethod',
        'fx',
        'fy',
        'patternunits',
        'patterncontentunits',
        'patterntransform',
        'markerwidth',
        'markerheight',
        'refx',
        'refy',
        'orient',
        'marker-start',
        'marker-mid',
        'marker-end',
        'style',
    ];

    /**
     * `url(#id)` のローカルフラグメント参照のみ許可する属性
     *
     * @var array<int, string>
     */
    private const array LOCAL_URL_ONLY_ATTRIBUTES = [
        'fill',
        'stroke',
        'clip-path',
        'mask',
        'marker-start',
        'marker-mid',
        'marker-end',
    ];

    /**
     * `style` 属性内で許可するCSSプロパティ（ホワイトリスト）
     *
     * @var array<int, string>
     */
    private const array ALLOWED_STYLE_PROPERTIES = [
        'fill',
        'fill-opacity',
        'fill-rule',
        'stroke',
        'stroke-width',
        'stroke-opacity',
        'stroke-linecap',
        'stroke-linejoin',
        'stroke-miterlimit',
        'stroke-dasharray',
        'stroke-dashoffset',
        'opacity',
        'color',
        'display',
        'visibility',
        'font-family',
        'font-size',
        'font-weight',
        'font-style',
        'text-anchor',
        'dominant-baseline',
        'paint-order',
        'shape-rendering',
        'text-rendering',
        'vector-effect',
        'clip-path',
        'clip-rule',
        'stop-color',
        'stop-opacity',
    ];

    /**
     * 生のSVG文字列を検証・サニタイズし、正規化済みXMLとviewBoxを抽出する
     *
     * @return array{xml: string, viewbox: string}
     */
    public function sanitizeAndExtract(string $rawContent): array
    {
        if (trim($rawContent) === '') {
            throw new DomainException('SVGファイルの内容が空です。');
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $prevUseInternalErrors = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($rawContent, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseInternalErrors);

        $root = $dom->documentElement;
        if (! $loaded || ! $root instanceof DOMElement || ! $this->isAllowedSvgNamespace($root->namespaceURI) || strtolower((string) ($root->localName ?: $root->nodeName)) !== 'svg') {
            throw new DomainException('有効なSVGファイルではありません。');
        }

        if ($dom->doctype instanceof DOMDocumentType) {
            if (trim((string) $dom->doctype->internalSubset) !== '') {
                throw new DomainException('DTDエンティティ宣言を含むSVGファイルは許可されていません。');
            }
            $dom->removeChild($dom->doctype);
        }

        $this->sanitizeSvgDom($dom);

        $viewbox = $this->extractViewboxFromSvgRoot($root);

        $sanitizedXml = $dom->saveXML();
        if ($sanitizedXml === false) {
            throw new DomainException('SVGファイルのサニタイズ保存に失敗しました。');
        }

        return [
            'xml' => $sanitizedXml,
            'viewbox' => $viewbox,
        ];
    }

    /**
     * SVG DOM ツリーをホワイトリスト方式で検証・無害化
     */
    protected function sanitizeSvgDom(DOMDocument $dom): void
    {
        $root = $dom->documentElement;
        if (! $root instanceof DOMElement) {
            return;
        }

        $topLevelNodes = [];
        foreach ($dom->childNodes as $child) {
            $topLevelNodes[] = $child;
        }

        foreach ($topLevelNodes as $child) {
            if ($child !== $root) {
                $dom->removeChild($child);
            }
        }

        $this->sanitizeNodeRecursive($dom, $root, true);
    }

    /**
     * DOMノードを再帰的に走査し、未許可の要素・属性・コメント・処理命令を除去
     */
    protected function sanitizeNodeRecursive(DOMDocument $dom, DOMNode $node, bool $isRoot = false): void
    {
        $childrenToInspect = [];
        foreach ($node->childNodes as $child) {
            $childrenToInspect[] = $child;
        }

        if ($node instanceof DOMElement) {
            $tagName = strtolower((string) ($node->localName ?: $node->nodeName));
            if (! $isRoot && (! $this->isAllowedSvgNamespace($node->namespaceURI) || ! in_array($tagName, self::ALLOWED_TAGS, true))) {
                $node->parentNode?->removeChild($node);

                return;
            }

            $this->sanitizeElementAttributes($node, $isRoot);
        } elseif ($node instanceof DOMComment || $node instanceof DOMProcessingInstruction || $node instanceof DOMDocumentType) {
            $node->parentNode?->removeChild($node);

            return;
        }

        foreach ($childrenToInspect as $child) {
            if ($child->parentNode === $node) {
                $this->sanitizeNodeRecursive($dom, $child, false);
            }
        }
    }

    /**
     * 要素の属性をホワイトリスト検証し、危険・未許可属性を除去
     */
    protected function sanitizeElementAttributes(DOMElement $element, bool $isRoot): void
    {
        if (! $element->hasAttributes()) {
            return;
        }

        /** @var array<int, DOMAttr> $attrs */
        $attrs = [];
        foreach ($element->attributes as $attr) {
            if ($attr instanceof DOMAttr) {
                $attrs[] = $attr;
            }
        }

        $styleReplacement = null;
        $hasStyleReplacement = false;

        foreach ($attrs as $attr) {
            $attrName = strtolower((string) $attr->nodeName);
            $attrLocal = strtolower((string) ($attr->localName ?: $attr->nodeName));
            $attrValue = (string) $attr->nodeValue;

            if ($attrName === 'xmlns' && $isRoot && trim($attrValue) === self::SVG_NAMESPACE) {
                continue;
            }

            if ($attrName === 'xmlns' || str_starts_with($attrName, 'xmlns:') || str_starts_with($attrName, 'on') || str_starts_with($attrLocal, 'on')) {
                $element->removeAttributeNode($attr);

                continue;
            }

            if ($attr->namespaceURI !== null && $attr->namespaceURI !== '') {
                $element->removeAttributeNode($attr);

                continue;
            }

            if (in_array($attrLocal, ['href', 'src', 'action', 'formaction', 'data', 'ping'], true)) {
                $element->removeAttributeNode($attr);

                continue;
            }

            if (! in_array($attrLocal, self::ALLOWED_ATTRIBUTES, true)) {
                $element->removeAttributeNode($attr);

                continue;
            }

            if ($attrLocal === 'style') {
                $sanitizedStyle = $this->sanitizeStyleAttribute($attrValue);
                if ($sanitizedStyle === null) {
                    $element->removeAttributeNode($attr);
                } elseif ($sanitizedStyle !== $attrValue) {
                    $element->removeAttributeNode($attr);
                    $styleReplacement = $sanitizedStyle;
                    $hasStyleReplacement = true;
                }

                continue;
            }

            if (str_contains($attrValue, "\0") || $this->containsDangerousScheme($attrValue)) {
                $element->removeAttributeNode($attr);

                continue;
            }

            if (in_array($attrLocal, self::LOCAL_URL_ONLY_ATTRIBUTES, true) && ! $this->isSafePaintOrRefValue($attrValue)) {
                $element->removeAttributeNode($attr);
            }
        }

        if ($hasStyleReplacement && $styleReplacement !== null) {
            $element->setAttribute('style', $styleReplacement);
        }
    }

    /**
     * `style` 属性を宣言単位でホワイトリスト検証・再構築
     */
    protected function sanitizeStyleAttribute(string $rawStyle): ?string
    {
        if (str_contains($rawStyle, "\0")) {
            return null;
        }

        // CSSコメントを除去して難読化を防止
        $withoutComments = (string) preg_replace('/\/\*.*?\*\//s', '', $rawStyle);
        $declarations = explode(';', $withoutComments);
        $safeDeclarations = [];

        foreach ($declarations as $declaration) {
            $trimmed = trim($declaration);
            if ($trimmed === '' || ! str_contains($trimmed, ':')) {
                continue;
            }

            [$rawProperty, $rawValue] = explode(':', $trimmed, 2);
            $property = strtolower(trim($rawProperty));
            $value = trim($rawValue);

            if (! in_array($property, self::ALLOWED_STYLE_PROPERTIES, true) || $value === '') {
                continue;
            }

            $normalizedForCheck = (string) preg_replace('/[\x00-\x20]+/', '', strtolower($value));
            if (str_contains($value, '\\')
                || str_contains($normalizedForCheck, 'javascript:')
                || str_contains($normalizedForCheck, 'vbscript:')
                || str_contains($normalizedForCheck, 'expression(')
                || str_contains($normalizedForCheck, '@import')
                || str_contains($normalizedForCheck, 'behavior:')
                || str_contains($normalizedForCheck, 'data:')
            ) {
                continue;
            }

            if (! $this->isSafePaintOrRefValue($value)) {
                continue;
            }

            $safeDeclarations[] = "{$property}: {$value}";
        }

        if ($safeDeclarations === []) {
            return null;
        }

        return implode('; ', $safeDeclarations).';';
    }

    /**
     * 塗り・線・クリップ等における `url(...)` がローカル `#id` 参照のみかを検証
     */
    protected function isSafePaintOrRefValue(string $value): bool
    {
        if (preg_match('/url\s*\(/i', $value) !== 1) {
            return true;
        }

        return preg_match('/^\s*url\(\s*#[A-Za-z0-9_\-:]+\s*\)\s*$/i', $value) === 1;
    }

    /**
     * 空白・制御文字を除去した上で危険なスキームが含まれるか判定
     */
    protected function containsDangerousScheme(string $value): bool
    {
        $collapsed = (string) preg_replace('/[\x00-\x20]+/', '', strtolower($value));

        return str_contains($collapsed, 'javascript:')
            || str_contains($collapsed, 'vbscript:')
            || str_contains($collapsed, 'data:text/html')
            || str_contains($collapsed, 'data:image/svg')
            || str_contains($collapsed, 'data:application/xhtml');
    }

    /**
     * SVG名前空間または名前空間未指定のみを許可
     */
    protected function isAllowedSvgNamespace(?string $namespaceUri): bool
    {
        return $namespaceUri === null || $namespaceUri === '' || $namespaceUri === self::SVG_NAMESPACE;
    }

    /**
     * ルート `<svg>` 要素から viewBox を抽出（未指定時は width/height から生成）
     */
    protected function extractViewboxFromSvgRoot(DOMElement $root): string
    {
        $rawViewBox = '';
        if ($root->hasAttribute('viewBox')) {
            $rawViewBox = $root->getAttribute('viewBox');
        } elseif ($root->hasAttribute('viewbox')) {
            $rawViewBox = $root->getAttribute('viewbox');
        }

        $trimmed = trim($rawViewBox);
        if ($trimmed !== '' && preg_match('/^(-?\d+(?:\.\d+)?)[\s,]+(-?\d+(?:\.\d+)?)[\s,]+(\d+(?:\.\d+)?)[\s,]+(\d+(?:\.\d+)?)$/', $trimmed, $m) === 1) {
            return "{$m[1]} {$m[2]} {$m[3]} {$m[4]}";
        }

        $w = $this->parseNumericLength($root->getAttribute('width'));
        $h = $this->parseNumericLength($root->getAttribute('height'));
        if ($w !== null && $h !== null && (float) $w > 0 && (float) $h > 0) {
            return "0 0 {$w} {$h}";
        }

        return '0 0 842 1191';
    }

    /**
     * SVG の長さ属性から正の数値を取得（%指定は除外）
     */
    protected function parseNumericLength(string $value): ?string
    {
        $trimmed = trim($value);
        if ($trimmed === '' || str_contains($trimmed, '%')) {
            return null;
        }

        if (preg_match('/^(\d+(?:\.\d+)?)(?:px|pt|mm|cm|in|pc|em|rem)?$/i', $trimmed, $m) === 1) {
            return $m[1];
        }

        return null;
    }
}
