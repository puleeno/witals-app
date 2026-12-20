<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Contracts;

interface RenderableInterface
{
    public function render(): string;
}
