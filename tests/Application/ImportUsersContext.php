<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Demo\Application\ImportUsers\Data\Import;
use Turnout\Demo\Application\ImportUsers\Data\Row;
use Turnout\Demo\Application\ImportUsers\Error\InvalidField;
use Turnout\Demo\Application\ImportUsers\ImportUsers;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Pipeline\Invalid;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the ImportUsers use case (features/import_users.feature): running it, and what it answered. */
final class ImportUsersContext implements Context
{
    /** @param Pipelines $pipelines runs a use case, its steps made as the kernel makes them */
    public function __construct(private readonly Pipelines $pipelines, private readonly LastResult $lastResult)
    {
    }

    #[When('these users are imported:')]
    public function theseUsersAreImported(TableNode $rows): void
    {
        $this->lastResult->value = $this->pipelines->run(ImportUsers::class, new Import(array_map(
            static fn (array $row): Row => new Row($row['name'], $row['email']),
            $rows->getColumnsHash(),
        )));
    }

    #[Then('the import is refused with these problems:')]
    public function theImportIsRefusedWith(TableNode $problems): void
    {
        $refused = $this->lastResult->value;
        Assert::isInstanceOf($refused, Invalid::class);
        $expected = [];
        foreach ($problems->getColumnsHash() as $problem) {
            // rows numbered from 1, as a person counts them; the import's from 0
            $expected[(int) $problem['row'] - 1] = new InvalidField($problem['field'], $problem['problem']);
        }
        Assert::eq($refused->errors, $expected);
    }

    #[Then('the import is stopped: the name :name is taken')]
    public function theImportIsStoppedByAName(string $name): void
    {
        Assert::eq($this->lastResult->value, UserAlreadyExists::name($name));
    }

    #[Then('the import is stopped: :email is taken')]
    public function theImportIsStopped(string $email): void
    {
        Assert::eq($this->lastResult->value, UserAlreadyExists::email($email));
    }
}
