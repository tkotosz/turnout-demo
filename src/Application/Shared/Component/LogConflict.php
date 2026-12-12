<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\Shared\Component;

use Throwable;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\Shared\Error\LogUnavailable;
use Turnout\Demo\Domain\Log;
use Turnout\Demo\Domain\UserAlreadyExists;

/**
 * Logs a name or an email address already taken: a dead end, the error goes on unchanged. Writing a log can
 * fail: that is returned as LogUnavailable, not thrown, so it is in the types and handled.
 */
final readonly class LogConflict
{
    public function __construct(private Log $log)
    {
    }

    #[NoThrow]
    public function __invoke(UserAlreadyExists $e): ?LogUnavailable
    {
        try {
            $this->log->write("$e->value given again, already taken");
        } catch (Throwable $failure) {
            return new LogUnavailable($e, $failure->getMessage());
        }

        return null;
    }
}
