<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Acceptance;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Infrastructure\Sqlite\Database;
use Turnout\Demo\Infrastructure\Sqlite\Migrations;
use Turnout\Demo\Infrastructure\Sqlite\SqlitePasswords;
use Turnout\Demo\Infrastructure\Sqlite\SqliteUsers;
use Turnout\Http\Auth\InMemorySessions;
use Turnout\Http\Auth\Sessions;
use Turnout\Kernel;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;
use Turnout\Trace\Traces;
use Webmozart\Assert\Assert;

/**
 * The `http` suite: each scenario run as a browser on the site would, request by request through
 * the booted application (the kernel, as `public/index.php` boots it), on a database of its own
 * (SQLite in memory) and its sessions in memory. A signed-in user's session cookie is kept and
 * sent back, as a browser does.
 */
final class HttpContext implements Context
{
    private PDO $database;

    private Kernel $kernel;

    /** the answer to the last request */
    private ?ResponseInterface $response = null;

    /** @var array<string, string> the session cookie of each user signed in, by name */
    private array $sessions = [];

    /** @var array<string, string> the passwords the accounts were given, by name, for steps that sign in */
    private array $passwords = [];

    #[BeforeScenario]
    public function startEmpty(): void
    {
        $this->database = Database::open(':memory:');
        new Migrations($this->database, dirname(__DIR__, 2) . '/migrations')->run();
        $this->kernel = Kernel::boot(dirname(__DIR__, 2), [
            Traces::class => null,
            Sessions::class => new InMemorySessions(),
            PDO::class => $this->database,
        ]);
        $this->response = null;
        $this->sessions = [];
        $this->passwords = [];
    }

    #[Given(':name has an account with the email :email and the password :password')]
    public function hasAnAccount(string $name, string $email, string $password): void
    {
        new SqliteUsers($this->database)->add(new User($name, $email));
        new SqlitePasswords($this->database)->keep($name, $password);
        $this->passwords[$name] = $password;
    }

    #[Given(':name has signed in')]
    public function hasSignedIn(string $name): void
    {
        Assert::keyExists($this->passwords, $name, "$name has no account to sign in to");
        $this->signsIn($name, $this->passwords[$name]);
        Assert::same(Responses::status($this->response), 200, "$name could not sign in");
    }

    #[When(':name signs up with the email :email and the password :password')]
    public function signsUp(string $name, string $email, string $password): void
    {
        $this->signUp($name, $email, $password, $password, 'yes');
    }

    #[When(':name signs up with the email :email and the password :password without accepting the terms')]
    public function signsUpWithoutTheTerms(string $name, string $email, string $password): void
    {
        $this->signUp($name, $email, $password, $password, '');
    }

    #[When(':name signs up with the email :email, the password :password and the confirmation :confirmation')]
    public function signsUpConfirming(string $name, string $email, string $password, string $confirmation): void
    {
        $this->signUp($name, $email, $password, $confirmation, 'yes');
    }

    #[When(':name signs in with the password :password')]
    public function signsIn(string $name, string $password): void
    {
        $this->send(Requests::form('/session', ['name' => $name, 'password' => $password]));
        $cookie = Responses::cookie($this->response, 'session');
        if ($cookie !== null) {
            $this->sessions[$name] = $cookie;
        }
    }

    #[When(':name deletes the account of :account')]
    public function deletesTheAccountOf(string $name, string $account): void
    {
        $this->send($this->as($name, Requests::to('DELETE', "/users/$account")));
    }

    #[When(':name signs out')]
    public function signsOut(string $name): void
    {
        $this->send($this->as($name, Requests::to('DELETE', '/session')));
    }

    #[Then(':name has an account with the email :email')]
    public function hasAnAccountWithTheEmail(string $name, string $email): void
    {
        $answer = $this->kernel->handle(Requests::get("/users/$name"));

        Assert::same(Responses::status($answer), 200);
        Assert::same(Responses::json($answer), ['name' => $name, 'email' => $email]);
    }

    #[Then(':name has no account')]
    public function hasNoAccount(string $name): void
    {
        Assert::same(Responses::status($this->kernel->handle(Requests::get("/users/$name"))), 404);
    }

    #[Then(':name can sign in with the password :password')]
    public function canSignIn(string $name, string $password): void
    {
        $this->signsIn($name, $password);
        Assert::same(Responses::status($this->response), 200);
    }

    #[Then(':name can no longer sign in with the password :password')]
    public function canNoLongerSignIn(string $name, string $password): void
    {
        $this->signsIn($name, $password);
        Assert::same(Responses::status($this->response), 401);
    }

    #[Then('the sign-up is refused: :email is taken')]
    public function theSignUpIsRefusedAsTaken(string $email): void
    {
        $problem = Responses::problem($this->response);

        Assert::same($problem['status'], 409);
        Assert::same($problem['detail'], "$email is taken.");
    }

    #[Then('the sign-up is refused with these problems:')]
    public function theSignUpIsRefusedWith(TableNode $problems): void
    {
        $problem = Responses::problem($this->response);

        Assert::same($problem['status'], 422);
        Assert::same($problem['errors'], array_column($problems->getColumnsHash(), 'problem', 'field'));
    }

    #[Then(':name is signed in')]
    public function isSignedIn(string $name): void
    {
        Assert::same(Responses::status($this->response), 200);
        Assert::same(Responses::json($this->response), ['name' => $name]);
        Assert::keyExists($this->sessions, $name, 'a session cookie is set');
    }

    #[Then(':name is not signed in')]
    public function isNotSignedIn(string $name): void
    {
        $this->send($this->as($name, Requests::to('DELETE', '/session')));
        Assert::same(Responses::status($this->response), 401, 'the session cookie signs nobody in');
    }

    #[Then('the sign-in is refused')]
    public function theSignInIsRefused(): void
    {
        Assert::same(Responses::status($this->response), 401);
    }

    #[Then('the deletion is refused: the account of :account is not :name\'s')]
    public function theDeletionIsRefused(string $account, string $name): void
    {
        Assert::same(Responses::status($this->response), 403);
    }

    private function signUp(string $name, string $email, string $password, string $confirmation, string $terms): void
    {
        $this->send(Requests::form('/users', [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'confirmPassword' => $confirmation,
            'terms' => $terms,
        ]));
    }

    /** the request sent with the user's session cookie */
    private function as(string $name, ServerRequestInterface $request): ServerRequestInterface
    {
        Assert::keyExists($this->sessions, $name, "$name has not signed in");

        return Requests::withCookie($request, 'session', $this->sessions[$name]);
    }

    /** the request sent from the site's own pages, as a browser marks it */
    private function send(ServerRequestInterface $request): void
    {
        $this->response = $this->kernel->handle($request->withHeader('Sec-Fetch-Site', 'same-origin'));
    }
}
