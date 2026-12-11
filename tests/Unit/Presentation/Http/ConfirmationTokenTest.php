<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Presentation\Http;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Presentation\Http\DeleteMatchingUsers\ConfirmationToken;

/** The token a 428 gives for the users it shows: the same names, the same token, in any order. */
final class ConfirmationTokenTest extends TestCase
{
    public function testTheSameNamesInAnyOrderGiveTheSameTokenAndOtherNamesAnother(): void
    {
        $token = ConfirmationToken::of(['ada', 'alan']);

        self::assertSame($token, ConfirmationToken::of(['alan', 'ada']));
        self::assertNotSame($token, ConfirmationToken::of(['ada']));
        self::assertNotSame($token, ConfirmationToken::of(['ada', 'alan', 'grace']));
        self::assertNotSame(ConfirmationToken::of(['a', 'b']), ConfirmationToken::of(["a\nb"]), 'names kept apart');
        self::assertSame(64, strlen($token));
    }
}
