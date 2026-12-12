<?php

declare(strict_types=1);

namespace Turnout\Demo\Domain;

use Tkotosz\NoThrow\NoThrow;

/** An email address: with an @, at least. There is no other kind: `from` gives one or says why not. */
final readonly class EmailAddress
{
    #[NoThrow]
    private function __construct(private string $address)
    {
    }

    #[NoThrow]
    public static function from(string $address): self|InvalidValue
    {
        return str_contains($address, '@') ? new self($address) : new InvalidValue('an email address, with an @');
    }

    #[NoThrow]
    public function asString(): string
    {
        return $this->address;
    }

    /** What comes after the @: `example.com`. */
    #[NoThrow]
    public function domain(): string
    {
        return explode('@', $this->address, 2)[1];
    }

    #[NoThrow]
    public function equals(self $other): bool
    {
        return $this->address === $other->address;
    }
}
