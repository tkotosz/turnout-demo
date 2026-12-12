<?php

declare(strict_types=1);

namespace Turnout\Demo\Domain;

use Tkotosz\NoThrow\NoThrow;

/** A user's name: at least 2 characters. There is no other kind: `from` gives one or says why not. */
final readonly class UserName
{
    #[NoThrow]
    private function __construct(private string $name)
    {
    }

    #[NoThrow]
    public static function from(string $name): self|InvalidValue
    {
        return strlen($name) >= 2 ? new self($name) : new InvalidValue('at least 2 characters');
    }

    #[NoThrow]
    public function asString(): string
    {
        return $this->name;
    }

    #[NoThrow]
    public function equals(self $other): bool
    {
        return $this->name === $other->name;
    }
}
