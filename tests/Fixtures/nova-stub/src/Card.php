<?php

namespace Laravel\Nova;

use JsonSerializable;

/**
 * Test-only stand-in for Laravel\Nova\Card (only what packages use).
 */
abstract class Card implements JsonSerializable
{
    public $component;

    public $width = '1/3';

    public $height = 'fixed';

    public array $meta = [];

    public function __construct($component = null)
    {
        $this->component = $component ?? $this->component;
    }

    public static function make(...$arguments): static
    {
        return new static(...$arguments);
    }

    public function component()
    {
        return $this->component;
    }

    public function width($width)
    {
        $this->width = $width;

        return $this;
    }

    public function withMeta(array $meta)
    {
        $this->meta = array_merge($this->meta, $meta);

        return $this;
    }

    public function meta()
    {
        return $this->meta;
    }

    public function jsonSerialize(): array
    {
        return array_merge([
            'component' => $this->component(),
            'width' => $this->width,
            'height' => $this->height,
        ], $this->meta());
    }
}
