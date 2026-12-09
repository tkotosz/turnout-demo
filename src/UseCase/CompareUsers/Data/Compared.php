<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\CompareUsers\Data;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Http\Routing\Matched;

/** The two names `GET /compare/{first}/{second}` gives. */
final readonly class Compared
{
    #[NoThrow]
    public function __construct(public string $first, public string $second)
    {
    }

    /** @param Matched<array{first: non-empty-string, second: non-empty-string}> $matched */
    #[NoThrow]
    public static function of(Matched $matched): self
    {
        return new self($matched->params['first'], $matched->params['second']);
    }
}
