<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

use Turnout\Pipeline\NoThrow;

final class CheckTerms
{
    #[NoThrow]
    public function __invoke(Request $request): bool|Problem
    {
        return ($request->body['terms'] ?? '') === 'yes' ? true : new Problem('accepted');
    }
}
