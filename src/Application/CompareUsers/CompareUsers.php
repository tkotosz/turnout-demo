<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\CompareUsers;

use Turnout\Demo\Application\CompareUsers\Component\Compare;
use Turnout\Demo\Application\CompareUsers\Component\FindCompared;
use Turnout\Demo\Application\CompareUsers\Data\Comparison;
use Turnout\Demo\Application\CompareUsers\Data\Pair;
use Turnout\Demo\Application\CompareUsers\ReadModel\ComparedUsers;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** Two users compared: both found (`all`), the first not found stopping it. */
final readonly class CompareUsers
{
    public function __construct(private ComparedUsers $users)
    {
    }

    /** @return Pipeline<Pair, Comparison, UserNotFound|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Pair::class, 'Compare two users')
            ->pipe(Pipeline::all([
                'first' => Pipeline::for(Pair::class)->pipe(new FindCompared($this->users, 'first')),
                'second' => Pipeline::for(Pair::class)->pipe(new FindCompared($this->users, 'second')),
            ]))
            ->pipe(Compare::class);
    }
}
