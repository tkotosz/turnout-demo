<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Demo\Application\CompareUsers\CompareUsers;
use Turnout\Demo\Application\CompareUsers\Data\Comparison;
use Turnout\Demo\Application\CompareUsers\Data\Pair;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\ConfirmDeletion;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeletedUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeleteMatching;
use Turnout\Demo\Application\DeleteMatchingUsers\DeleteMatchingUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\DeletionNotConfirmed;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\NoMatches;
use Turnout\Demo\Application\DeleteUser\Data\DeleteAccount;
use Turnout\Demo\Application\DeleteUser\DeleteUser;
use Turnout\Demo\Application\DeleteUser\Error\NotYourAccount;
use Turnout\Demo\Application\GetUser\Data\UserName;
use Turnout\Demo\Application\GetUser\GetUser;
use Turnout\Demo\Application\ImportUsers\Data\Import;
use Turnout\Demo\Application\ImportUsers\Data\Row;
use Turnout\Demo\Application\ImportUsers\Error\InvalidField;
use Turnout\Demo\Application\ImportUsers\ImportUsers;
use Turnout\Demo\Application\ListUsers\Component\Audit;
use Turnout\Demo\Application\ListUsers\Data\Listing;
use Turnout\Demo\Application\ListUsers\Data\PageOfUsers;
use Turnout\Demo\Application\ListUsers\ListUsers;
use Turnout\Demo\Application\SignIn\Data\NameAndPassword;
use Turnout\Demo\Application\SignIn\Error\WrongCredentials;
use Turnout\Demo\Application\SignIn\SignIn;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Application\SignUp\Error\Problem;
use Turnout\Demo\Application\SignUp\SignUp;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Domain\Users;
use Turnout\Pipeline\Answer;
use Turnout\Pipeline\AnswersBy;
use Turnout\Pipeline\Invalid;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/**
 * The application tests (Behat, `application` suite): the scenarios of features/ run through the
 * use cases, given their commands, on the application's own container with the in-memory
 * adapters (TestContainer). No request, no console: what the application decides, on its own.
 *
 * Behat makes the container, and this context, anew for each scenario, and gives the context and
 * each step the services they name by type (the adapters a step sets up); a step runs its use
 * case named by class, as a pipeline names it. Every step is defined here; checks use
 * webmozart/assert (PHPUnit's assertions fail outside its runner).
 */
final class ApplicationContext implements Context
{
    /** what the last use case gave: its value or its domain error */
    private mixed $result = null;

    /** the user signed in, as the sign-in use case gave them */
    private ?User $signedIn = null;

    /** @var array<string, string> the passwords the accounts were given, by name, for steps that sign in */
    private array $passwords = [];

    /** the answers given to the questions the last use case asked */
    private ?AnswersBy $answers = null;

    /** @param Pipelines $pipelines runs a use case, its steps made as the kernel makes them */
    public function __construct(private readonly Pipelines $pipelines)
    {
    }

    #[Given(':name has an account with the email :email and the password :password')]
    public function hasAnAccount(
        string $name,
        string $email,
        string $password,
        Users $users,
        Passwords $passwords,
    ): void {
        $users->add(new User($name, $email));
        $passwords->keep($name, $password);
        $this->passwords[$name] = $password;
    }

    #[Given(':name has signed in')]
    public function hasSignedIn(string $name): void
    {
        Assert::keyExists($this->passwords, $name, "$name has no account to sign in to");
        $this->signsIn($name, $this->passwords[$name]);
        Assert::isInstanceOf($this->result, User::class, "$name could not sign in");
        $this->signedIn = $this->result;
    }

    #[When(':name signs up with the email :email and the password :password')]
    public function signsUp(string $name, string $email, string $password): void
    {
        $this->result = $this->pipelines->run(SignUp::class, new NewUser($name, $email, $password, $password, 'yes'));
    }

    #[When(':name signs up with the email :email and the password :password without accepting the terms')]
    public function signsUpWithoutTheTerms(string $name, string $email, string $password): void
    {
        $this->result = $this->pipelines->run(SignUp::class, new NewUser($name, $email, $password, $password, ''));
    }

    #[When(':name signs up with the email :email, the password :password and the confirmation :confirmation')]
    public function signsUpConfirming(string $name, string $email, string $password, string $confirmation): void
    {
        $this->result = $this->pipelines->run(
            SignUp::class,
            new NewUser($name, $email, $password, $confirmation, 'yes'),
        );
    }

    #[When(':name signs in with the password :password')]
    public function signsIn(string $name, string $password): void
    {
        Assert::stringNotEmpty($name);
        Assert::stringNotEmpty($password);
        $this->result = $this->pipelines->run(SignIn::class, new NameAndPassword($name, $password));
    }

    #[When(':name deletes the account of :account')]
    public function deletesTheAccountOf(string $name, string $account): void
    {
        Assert::notNull($this->signedIn, "$name has not signed in");
        Assert::same($this->signedIn->name, $name);
        $this->result = $this->pipelines->run(DeleteUser::class, new DeleteAccount($this->signedIn, $account));
    }

    #[Then(':name has an account with the email :email')]
    public function hasAnAccountWithTheEmail(string $name, string $email): void
    {
        Assert::eq($this->user($name), new User($name, $email));
    }

    #[Then(':name has no account')]
    public function hasNoAccount(string $name): void
    {
        Assert::isInstanceOf($this->user($name), UserNotFound::class);
    }

    #[Then(':name can sign in with the password :password')]
    public function canSignIn(string $name, string $password): void
    {
        $this->signsIn($name, $password);
        Assert::isInstanceOf($this->result, User::class);
    }

    #[Then(':name can no longer sign in with the password :password')]
    public function canNoLongerSignIn(string $name, string $password): void
    {
        $this->signsIn($name, $password);
        Assert::isInstanceOf($this->result, WrongCredentials::class);
    }

    #[Then('the sign-up is refused: :email is taken')]
    public function theSignUpIsRefusedAsTaken(string $email): void
    {
        Assert::eq($this->result, new UserAlreadyExists($email));
    }

    #[Then('the sign-up is refused with these problems:')]
    public function theSignUpIsRefusedWith(TableNode $problems): void
    {
        Assert::isInstanceOf($this->result, Invalid::class);
        $told = [];
        foreach ($this->result->errors as $field => $problem) {
            Assert::isInstanceOf($problem, Problem::class);
            $told[$field] = $problem->what;
        }
        Assert::same($told, array_column($problems->getColumnsHash(), 'problem', 'field'));
    }

    #[Then(':name is signed in')]
    public function isSignedInNow(string $name): void
    {
        Assert::isInstanceOf($this->result, User::class);
        Assert::same($this->result->name, $name);
    }

    #[Then('the sign-in is refused')]
    public function theSignInIsRefused(): void
    {
        Assert::isInstanceOf($this->result, WrongCredentials::class);
    }

    #[Then('the deletion is refused: the account of :account is not :name\'s')]
    public function theDeletionIsRefused(string $account, string $name): void
    {
        Assert::eq($this->result, new NotYourAccount($account));
    }

    #[Given('these users have accounts:')]
    public function theseUsersHaveAccounts(TableNode $accounts, Users $users): void
    {
        foreach ($accounts->getColumnsHash() as $account) {
            $users->add(new User($account['name'], $account['email']));
        }
    }

    #[Given(':count more users have accounts')]
    public function moreUsersHaveAccounts(int $count, Users $users): void
    {
        for ($n = 1; $n <= $count; $n++) {
            $users->add(new User(sprintf('user%02d', $n), sprintf('user%02d@example.net', $n)));
        }
    }

    #[When('someone looks up :name')]
    public function someoneLooksUp(string $name): void
    {
        $this->result = $this->user($name);
    }

    #[When('someone lists the users')]
    public function someoneListsTheUsers(): void
    {
        $this->result = $this->pipelines->run(ListUsers::class, new PageOfUsers());
    }

    #[When('someone lists page :page of the users')]
    public function someoneListsAPage(int $page): void
    {
        Assert::positiveInteger($page);
        $this->result = $this->pipelines->run(ListUsers::class, new PageOfUsers($page));
    }

    #[When('someone compares :first and :second')]
    public function someoneCompares(string $first, string $second): void
    {
        Assert::stringNotEmpty($first);
        Assert::stringNotEmpty($second);
        $this->result = $this->pipelines->run(CompareUsers::class, new Pair($first, $second));
    }

    #[When('these users are imported:')]
    public function theseUsersAreImported(TableNode $rows): void
    {
        $this->result = $this->pipelines->run(ImportUsers::class, new Import(array_map(
            static fn (array $row): Row => new Row($row['name'], $row['email']),
            $rows->getColumnsHash(),
        )));
    }

    #[When('the users whose names start with :prefix are deleted, and the deletion is confirmed')]
    public function theMatchingUsersAreDeletedConfirmed(string $prefix): void
    {
        $this->deleteMatching($prefix, true);
    }

    #[When('the users whose names start with :prefix are deleted, and the deletion is not confirmed')]
    public function theMatchingUsersAreDeletedNotConfirmed(string $prefix): void
    {
        $this->deleteMatching($prefix, false);
    }

    #[Then('they find :name with the email :email')]
    public function theyFind(string $name, string $email): void
    {
        Assert::eq($this->result, new User($name, $email));
    }

    #[Then('nobody is found by the name :name')]
    public function nobodyIsFound(string $name): void
    {
        Assert::eq($this->result, new UserNotFound($name));
    }

    #[Then('/^they see page (\d+) of (\d+): (.+)$/')]
    public function theySeeAPageOf(int $page, int $pages, string $names): void
    {
        Assert::isInstanceOf($this->result, Listing::class);
        Assert::same([$this->result->page, $this->result->pages], [$page, $pages]);
        Assert::same(array_column($this->result->users, 'name'), self::names($names));
    }

    #[Then('they see page :page of :pages, with :count users on it')]
    public function theySeeAPageWith(int $page, int $pages, int $count): void
    {
        Assert::isInstanceOf($this->result, Listing::class);
        Assert::same([$this->result->page, $this->result->pages], [$page, $pages]);
        Assert::count($this->result->users, $count);
    }

    #[Then('the audit notes :note')]
    public function theAuditNotes(string $note, Audit $audit): void
    {
        Assert::same($audit->notes, [$note]);
    }

    #[Then(':first and :second share an email domain')]
    public function theyShareADomain(string $first, string $second): void
    {
        $this->assertCompared($first, $second, true);
    }

    #[Then(':first and :second don\'t share an email domain')]
    public function theyDontShareADomain(string $first, string $second): void
    {
        $this->assertCompared($first, $second, false);
    }

    #[Then('the import is refused with these problems:')]
    public function theImportIsRefusedWith(TableNode $problems): void
    {
        Assert::isInstanceOf($this->result, Invalid::class);
        $expected = [];
        foreach ($problems->getColumnsHash() as $problem) {
            // rows numbered from 1, as a person counts them; the import's from 0
            $expected[(int) $problem['row'] - 1] = new InvalidField($problem['field'], $problem['problem']);
        }
        Assert::eq($this->result->errors, $expected);
    }

    #[Then('the import is stopped: :email is taken')]
    public function theImportIsStopped(string $email): void
    {
        Assert::eq($this->result, new UserAlreadyExists($email));
    }

    #[Then('/^deleting (.+) was asked to be confirmed$/')]
    public function deletingWasAsked(string $names): void
    {
        Assert::notNull($this->answers);
        Assert::eq($this->answers->asked(), [new ConfirmDeletion(self::names($names))]);
        Assert::eq($this->result, new DeletedUsers(self::names($names)));
    }

    #[Then('/^the deletion of (.+) is not confirmed$/')]
    public function theDeletionIsNotConfirmed(string $names): void
    {
        Assert::eq($this->result, new DeletionNotConfirmed(self::names($names)));
    }

    #[Then('no name starts with :prefix')]
    public function noNameStartsWith(string $prefix): void
    {
        Assert::eq($this->result, new NoMatches($prefix));
    }

    #[Then('nothing was asked')]
    public function nothingWasAsked(): void
    {
        Assert::notNull($this->answers);
        Assert::same($this->answers->asked(), []);
    }

    /** Deletes the users whose names start with the prefix, answering its question yes or no. */
    private function deleteMatching(string $prefix, bool $confirm): void
    {
        Assert::stringNotEmpty($prefix);
        $this->answers = new AnswersBy(
            Answer::to(ConfirmDeletion::class, static fn (ConfirmDeletion $q): bool => $confirm),
        );
        $this->result = $this->pipelines->resolve(DeleteMatchingUsers::class)
            ->run(new DeleteMatching($prefix), null, $this->answers);
    }

    private function assertCompared(string $first, string $second, bool $sameDomain): void
    {
        Assert::isInstanceOf($this->result, Comparison::class);
        Assert::same([$this->result->first->name, $this->result->second->name], [$first, $second]);
        Assert::same($this->result->sameDomain, $sameDomain);
    }

    /**
     * "ada, alan" as names
     *
     * @return non-empty-list<string>
     */
    private static function names(string $listed): array
    {
        $names = array_values(array_filter(
            array_map(trim(...), explode(',', $listed)),
            static fn (string $name): bool => $name !== '',
        ));
        Assert::notEmpty($names);

        return $names;
    }

    /** the user of this name, as the get-user use case gives them */
    private function user(string $name): mixed
    {
        Assert::stringNotEmpty($name);

        return $this->pipelines->run(GetUser::class, new UserName($name));
    }
}
