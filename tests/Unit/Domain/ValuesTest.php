<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\EmailAddress;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\UserId;
use Turnout\Demo\Domain\UserName;

/** The value objects: made from what is valid only, and what they tell. */
final class ValuesTest extends TestCase
{
    private const string ADA = '4ba06277-23a7-4c8d-9c93-50ef5572784e';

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

    public function testAUserIdIsAUuidOfVersion4InLowercase(): void
    {
        $id = UserId::from('4ba06277-23a7-4c8d-9c93-50ef5572784e');

        self::assertInstanceOf(UserId::class, $id);
        self::assertSame('4ba06277-23a7-4c8d-9c93-50ef5572784e', $id->asString());
        $notIds = [
            'uppercase' => '4BA06277-23A7-4C8D-9C93-50EF5572784E',
            'version 1' => '4ba06277-23a7-1c8d-9c93-50ef5572784e',
            'variant c' => '4ba06277-23a7-4c8d-cc93-50ef5572784e',
            'short' => '4ba06277-23a7-4c8d-9c93-50ef5572784',
            'a dash moved' => '4ba0627-723a7-4c8d-9c93-50ef5572784e',
            'not hex' => '4ba06277-23a7-4c8d-9c93-50ef5572784g',
            'a name' => 'ada',
        ];
        foreach ($notIds as $why => $notAnId) {
            self::assertEquals(new InvalidValue('a UUID, in lowercase'), UserId::from($notAnId), $why);
        }
    }

    public function testValuesAreEqualByWhatTheyHold(): void
    {
        $ada = self::userName('ada');
        $address = self::address('ada@example.com');

        self::assertTrue($ada->equals(self::userName('ada')));
        self::assertFalse($ada->equals(self::userName('alan')));
        self::assertTrue($address->equals(self::address('ada@example.com')));
        self::assertFalse($address->equals(self::address('alan@example.org')));
        self::assertTrue(self::id(self::ADA)->equals(self::id(self::ADA)));
        self::assertFalse(self::id(self::ADA)->equals(self::id('3548e970-162d-4a62-b74c-d1f39a1c92bc')));
    }

    private static function id(string $id): UserId
    {
        $userId = UserId::from($id);
        self::assertInstanceOf(UserId::class, $userId);

        return $userId;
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
