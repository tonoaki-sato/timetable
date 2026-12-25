<?php

namespace App\Support;

readonly class SvgViewBox
{
    public function __construct(
        public float $minX,
        public float $minY,
        public float $width,
        public float $height,
    ) {}

    public static function parse(
        ?string $viewBox,
        float $defaultWidth = 842.0,
        float $defaultHeight = 1191.0,
    ): self {
        if ($viewBox !== null && trim($viewBox) !== '') {
            $parts = preg_split('/[\s,]+/', trim($viewBox));
            if (is_array($parts) && count($parts) === 4) {
                $minX = (float) $parts[0];
                $minY = (float) $parts[1];
                $width = (float) $parts[2];
                $height = (float) $parts[3];
                if ($width > 0 && $height > 0) {
                    return new self($minX, $minY, $width, $height);
                }
            }
        }

        return new self(0.0, 0.0, $defaultWidth, $defaultHeight);
    }

    /**
     * @return array{width: float, height: float}
     */
    public function toDimensions(): array
    {
        return [
            'width' => $this->width,
            'height' => $this->height,
        ];
    }

    /**
     * @return array{x: float, y: float, width: float, height: float}
     */
    public function toRect(): array
    {
        return [
            'x' => $this->minX,
            'y' => $this->minY,
            'width' => $this->width,
            'height' => $this->height,
        ];
    }
}
