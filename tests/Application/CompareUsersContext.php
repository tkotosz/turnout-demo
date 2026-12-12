<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Demo\Application\CompareUsers\CompareUsers;
use Turnout\Demo\Application\CompareUsers\Data\Comparison;
use Turnout\Demo\Application\CompareUsers\Data\Pair;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/**
 * The steps of the CompareUsers use case (features/compare_users.feature): running it, and what it
 * answered. A name nobody has is checked by UsersContext, which the GetUser feature uses too.
 */
final class CompareUsersContext implements Context
{
    /** @param Pipelines $pipelines runs a use case, its steps made as the kernel makes them */
    public function __construct(private readonly Pipelines $pipelines, private readonly LastResult $lastResult)
    {
    }

    #[When('someone compares :first and :second')]
    public function someoneCompares(string $first, string $second): void
    {
        Assert::stringNotEmpty($first);
        Assert::stringNotEmpty($second);
        $this->lastResult->value = $this->pipelines->run(CompareUsers::class, new Pair($first, $second));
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

    private function assertCompared(string $first, string $second, bool $sameDomain): void
    {
        $comparison = $this->lastResult->value;
        Assert::isInstanceOf($comparison, Comparison::class);
        Assert::same([$comparison->first->name->asString(), $comparison->second->name->asString()], [$first, $second]);
        Assert::same($comparison->sameDomain, $sameDomain);
    }
}
