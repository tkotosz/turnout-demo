<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteUser;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\DeleteUser\Error\NotYourAccount;
use Turnout\Http\Auth\NotAllowed;

/** Someone else's account: a request not allowed, answered by the application (403). */
final readonly class AnswerNotYours
{
    #[NoThrow]
    public function __invoke(NotYourAccount $e): NotAllowed
    {
        return new NotAllowed('You can delete your own account only.');
    }
}
