<?php

declare(strict_types=1);

namespace Turnout\Demo;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Conflict\AnswerWithoutLog;
use Turnout\Demo\Conflict\Conflict;
use Turnout\Demo\Conflict\LogConflict;
use Turnout\Demo\Import\CheckRow;
use Turnout\Demo\Import\Imported;
use Turnout\Demo\Import\ReadRows;
use Turnout\Demo\Import\ReportInvalidRows;
use Turnout\Demo\Import\Row;
use Turnout\Demo\Lookup\Audit;
use Turnout\Demo\Lookup\Compare;
use Turnout\Demo\Lookup\Compared;
use Turnout\Demo\Lookup\Describe;
use Turnout\Demo\Lookup\FindCompared;
use Turnout\Demo\Lookup\FindUser;
use Turnout\Demo\Lookup\Found;
use Turnout\Demo\Lookup\Listed;
use Turnout\Demo\Lookup\ListUsers;
use Turnout\Demo\SignUp\CheckConfirmation;
use Turnout\Demo\SignUp\CheckEmail;
use Turnout\Demo\SignUp\CheckName;
use Turnout\Demo\SignUp\CheckPassword;
use Turnout\Demo\SignUp\CheckTerms;
use Turnout\Demo\SignUp\Created;
use Turnout\Demo\SignUp\NewUser;
use Turnout\Demo\SignUp\ReadSignUp;
use Turnout\Demo\SignUp\ReportInvalid;
use Turnout\Demo\SignUp\SignUp;
use Turnout\Demo\Users\Log;
use Turnout\Demo\Users\SaveUser;
use Turnout\Demo\Users\User;
use Turnout\Demo\Users\UserAlreadyExists;
use Turnout\Demo\Users\UserNotFound;
use Turnout\Demo\Users\Users;
use Turnout\Http\Respond;
use Turnout\Http\Routing\Route;
use Turnout\Http\ServerError;
use Turnout\Pipeline\NoneAccepted;
use Turnout\Pipeline\Pipeline;

/**
 * The whole application: its five routes, each read top to bottom (the route; what it needs read
 * from the request into typed values; the domain's steps; the response), then the errors every
 * route can give, answered once.
 */
final class Api
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, never> */
    public static function pipeline(Users $users, Respond $respond, Log $log = new Log(), Audit $audit = new Audit()): Pipeline
    {
        // POST /users: every field checked, every problem reported at once (validateAll)
        $checkSignUp = Pipeline::validateAll([
            'name' => Pipeline::for(SignUp::class)->pipe(new CheckName()),
            'email' => Pipeline::for(SignUp::class)->pipe(new CheckEmail()),
            'password' => Pipeline::for(SignUp::class)->pipe(new CheckPassword()),
            'confirm' => Pipeline::for(SignUp::class)->pipe(new CheckConfirmation()),
            'terms' => Pipeline::for(SignUp::class)->pipe(new CheckTerms()),
        ]);

        // an email address taken, answered by a pipeline: logged (a dead end, tee), then a 409. The
        // log can be down: LogConflict gives LogUnavailable, and the conflict is answered all the same
        $conflict = new Conflict($respond);
        $answerConflict = Pipeline::for(UserAlreadyExists::class, 'Answer a conflict')
            ->tee(new LogConflict($log))
            ->pipe($conflict)
            ->pipeError(new AnswerWithoutLog($conflict));

        $createUser = Pipeline::for(ServerRequestInterface::class, 'Create a user')
            ->pipe(Route::post('/users'))
            ->pipe(new ReadSignUp())
            ->pipe($checkSignUp)
            ->pipe(new NewUser())
            ->pipe(new SaveUser($users))
            ->pipe(new Created($respond))
            ->pipeError($answerConflict)
            ->pipeError(new ReportInvalid($respond));

        // POST /users/import: every row checked, every problem at once (validateEach); then each
        // saved (each), the first conflict stopping it
        $importUsers = Pipeline::for(ServerRequestInterface::class, 'Import users')
            ->pipe(Route::post('/users/import'))
            ->pipe(new ReadRows())
            ->pipe(Pipeline::validateEach(Pipeline::for(Row::class, 'Check a row')->pipe(new CheckRow())))
            ->pipe(Pipeline::each(Pipeline::for(User::class, 'Save a user')->pipe(new SaveUser($users))))
            ->pipe(new Imported($respond))
            ->pipeError($answerConflict)
            ->pipeError(new ReportInvalidRows($respond));

        // GET /users: each user described (each), the listing audited on the way (tee)
        $listUsers = Pipeline::for(ServerRequestInterface::class, 'List users')
            ->pipe(Route::get('/users'))
            ->pipe(new ListUsers($users))
            ->pipe(Pipeline::each(Pipeline::for(User::class, 'Describe a user')->pipe(new Describe())))
            ->tee($audit)
            ->pipe(new Listed($respond));

        // GET /users/{name}: not found goes on, answered after the routes
        $getUser = Pipeline::for(ServerRequestInterface::class, 'Get a user')
            ->pipe(Route::get('/users/{name}'))
            ->pipe(new FindUser($users))
            ->pipe(new Found($respond));

        // GET /compare/{first}/{second}: both users found (all), the first not found stopping it
        $compareUsers = Pipeline::for(ServerRequestInterface::class, 'Compare two users')
            ->pipe(Route::get('/compare/{first}/{second}'))
            ->pipe(Compared::of(...), 'Read the names')
            ->pipe(Pipeline::all([
                'first' => Pipeline::for(Compared::class)->pipe(new FindCompared($users, 'first')),
                'second' => Pipeline::for(Compared::class)->pipe(new FindCompared($users, 'second')),
            ]))
            ->pipe(new Compare($respond));

        return Pipeline::for(ServerRequestInterface::class, 'Users API')
            ->pipe(Pipeline::choose($createUser, $importUsers, $listUsers, $getUser, $compareUsers))
            ->pipeError(static fn (UserNotFound $e): ResponseInterface => $respond->problem(404, 'No such user', "There is no user named $e->name."), 'No such user')
            ->pipeError(static fn (Unreadable $e): ResponseInterface => $respond->problem(400, 'Unreadable request', $e->reason), 'Unreadable request')
            ->pipeError(static fn (NoneAccepted $e): ResponseInterface => $respond->problem(404, 'Not Found'), 'No such route')
            // anything that broke (the store down): a 500, prepared in advance
            ->pipeError(new ServerError($respond->problem(500, 'Something broke')), 'Something broke');
    }
}
