<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\SignUp;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\SignUp\Data\NewUser;

/**
 * The command line read into the use case's command: the password typed once is its own
 * confirmation, and the `--terms` flag is the form's `yes`.
 */
final readonly class ToNewUser
{
    #[NoThrow]
    public function __invoke(SignUpInput $input): NewUser
    {
        return new NewUser($input->name, $input->email, $input->password, $input->password, $input->terms ? 'yes' : '');
    }
}
