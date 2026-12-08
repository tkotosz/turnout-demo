<?php

declare(strict_types=1);

namespace Turnout\Demo\Lookup;

/** Notes how many users were listed: a dead end on the value track, the listing goes on unchanged. */
final class Audit
{
    /** @var list<string> */
    public array $notes = [];

    /** @param list<array{name: string, url: string}> $listed */
    public function __invoke(array $listed): void
    {
        $this->notes[] = count($listed) . ' users listed';
    }
}
