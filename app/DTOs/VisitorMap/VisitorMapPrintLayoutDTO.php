<?php

namespace App\DTOs\VisitorMap;

readonly class VisitorMapPrintLayoutDTO
{
    /**
     * @param  list<array<string, mixed>>  $pages
     */
    public function __construct(
        public float $pageWidthPt,
        public float $pageHeightPt,
        public float $marginPt,
        public string $paperSize,
        public string $layoutTemplate,
        public array $pages,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'page_width_pt' => $this->pageWidthPt,
            'page_height_pt' => $this->pageHeightPt,
            'margin_pt' => $this->marginPt,
            'paper_size' => $this->paperSize,
            'layout_template' => $this->layoutTemplate,
            'pages' => $this->pages,
        ];
    }
}
