<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Presentation\Http;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Presentation\Http\DeleteMatchingUsers\Confirmation;
use Turnout\Demo\Tests\Requests;

/** The names a request confirms the deletion of: its body's `confirm` list, or none. */
final class ConfirmationTest extends TestCase
{
    public function testTheNamesSentBack(): void
    {
        self::assertSame(['ada', 'alan'], Confirmation::in(Requests::json('/users/delete-matching', ['prefix' => 'a', 'confirm' => ['ada', 'alan']])));
        self::assertSame(['ada'], Confirmation::in(Requests::to('POST', '/users/delete-matching')->withParsedBody(['prefix' => 'a', 'confirm' => ['ada']])), 'from a form too (confirm[]=ada)');
    }

    public function testNoneWhenItConfirmsNothing(): void
    {
        self::assertNull(Confirmation::in(Requests::json('/users/delete-matching', ['prefix' => 'a'])));
        self::assertNull(Confirmation::in(Requests::json('/users/delete-matching', ['prefix' => 'a', 'confirm' => 'ada'])), 'not a list');
        self::assertNull(Confirmation::in(Requests::json('/users/delete-matching', ['prefix' => 'a', 'confirm' => ['ada', 3]])), 'not names');
    }
}
