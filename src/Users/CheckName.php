<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

use Turnout\Pipeline\NoThrow;

final class CheckName
{
    #[NoThrow]
    public function __invoke(Request $request): string|Problem
    {
        $name = $request->body['name'] ?? '';

        return strlen($name) >= 2 ? $name : new Problem('at least 2 characters');
    }
}
