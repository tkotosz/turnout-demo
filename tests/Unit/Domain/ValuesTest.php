<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\EmailAddress;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\UserName;

/** The value objects: made from what is valid only, and what they tell. */
final class ValuesTest extends TestCase
{
    public function testAUserNameHasAtLeastTwoCharacters(): void
    {
        $ada = UserName::from('ada');

        self::assertInstanceOf(UserName::class, $ada);
        self::assertSame('ada', $ada->asString());
        self::assertInstanceOf(UserName::class, UserName::from('al'));
        self::assertEquals(new InvalidValue('at least 2 characters'), UserName::from('a'));
        self::assertEquals(new InvalidValue('at least 2 characters'), UserName::from(''));
    }

    public function testAnEmailAddressHasAnAt(): void
    {
        $address = EmailAddress::from('ada@example.com');

        self::assertInstanceOf(EmailAddress::class, $address);
        self::assertSame('ada@example.com', $address->asString());
        self::assertSame('example.com', $address->domain());
        self::assertEquals(new InvalidValue('an email address, with an @'), EmailAddress::from('ada'));
    }

    public function testValuesAreEqualByWhatTheyHold(): void
    {
        $ada = self::userName('ada');
        $address = self::address('ada@example.com');

        self::assertTrue($ada->equals(self::userName('ada')));
        self::assertFalse($ada->equals(self::userName('alan')));
        self::assertTrue($address->equals(self::address('ada@example.com')));
        self::assertFalse($address->equals(self::address('alan@example.org')));
    }

    private static function userName(string $name): UserName
    {
        $userName = UserName::from($name);
        self::assertInstanceOf(UserName::class, $userName);

        return $userName;
    }

    private static function address(string $address): EmailAddress
    {
        $emailAddress = EmailAddress::from($address);
        self::assertInstanceOf(EmailAddress::class, $emailAddress);

        return $emailAddress;
    }
}
