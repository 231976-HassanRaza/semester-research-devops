<?php

declare(strict_types=1);

namespace App;

interface MlClientInterface
{
    /** @return array<string, mixed>|null health payload, or null if the ML service is unreachable */
    public function health(): ?array;

    /**
     * @param array<string, mixed> $features
     * @return array{status:int, body:array<string, mixed>}
     */
    public function predict(array $features): array;
}
