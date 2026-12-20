<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Contracts;

interface JsInjectable
{
    /** @return array<string, mixed> */
    public function getJsData(): array;

    /** @return array<string, mixed> */
    public function getJsConstants(): array;

    /** @return array<string, mixed> */
    public function getJsVariables(): array;
}
