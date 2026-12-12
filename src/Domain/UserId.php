<?php

declare(strict_types=1);

namespace Turnout\Demo\Domain;

use Tkotosz\NoThrow\NoThrow;

/**
 * Which user it is, for good: a UUID (version 4), given when the user is made (`Users::nextId()`),
 * never changed. The name can be what a request names a user by; the application refers to them
 * by this.
 */
final readonly class UserId
{
    #[NoThrow]
    private function __construct(private string $id)
    {
    }

    #[NoThrow]
    public static function from(string $id): self|InvalidValue
    {
        return self::isUuid($id) ? new self($id) : new InvalidValue('a UUID, in lowercase');
    }

    /** xxxxxxxx-xxxx-4xxx-Yxxx-xxxxxxxxxxxx: lowercase hex digits, 4 the version, Y one of 8, 9, a, b */
    #[NoThrow]
    private static function isUuid(string $id): bool
    {
        $digits = str_replace('-', '', $id);

        return strlen($id) === 36
            && $id[8] === '-' && $id[13] === '-' && $id[18] === '-' && $id[23] === '-'
            && strlen($digits) === 32 && ctype_xdigit($digits) && strtolower($digits) === $digits
            && $id[14] === '4' && in_array($id[19], ['8', '9', 'a', 'b'], true);
    }

    #[NoThrow]
    public function asString(): string
    {
        return $this->id;
    }

    #[NoThrow]
    public function equals(self $other): bool
    {
        return $this->id === $other->id;
    }
}
