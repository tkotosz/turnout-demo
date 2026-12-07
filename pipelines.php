<?php

declare(strict_types=1);

// The pipelines the viewer shows: `vendor/bin/turnout view` (it reads pipelines.php by default).

use Turnout\Demo\Users\App;
use Turnout\Demo\Users\Users;

return ['Users' => App::pipeline(new Users())];
