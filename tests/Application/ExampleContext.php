<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use Behat\Behat\Context\Context;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Gherkin\Node\ExampleNode;
use Behat\Gherkin\Node\FeatureNode;
use Behat\Gherkin\Node\ScenarioInterface;
use Behat\Hook\BeforeScenario;
use Behat\Hook\BeforeSuite;
use Turnout\Demo\Tests\TestContainer;
use Turnout\Trace\Traces;

use function Safe\glob;
use function Safe\rmdir;
use function Safe\unlink;

/**
 * The example runs (`TURNOUT_EXAMPLES=1 vendor/bin/behat`): the runs of the use cases the scenarios
 * run, kept by the test container's `Traces` (tests/services.php) to replay in the viewer. A shared
 * context with no steps, only hooks: before the suite, the folder emptied, so it holds the examples
 * of the last run only; before each scenario, its title written in CurrentExample, the label of the
 * runs it gives (`Sign up › A new user signs up`). Without TURNOUT_EXAMPLES, nothing is kept and
 * the label is never read.
 */
final class ExampleContext implements Context
{
    public function __construct(private readonly CurrentExample $current)
    {
    }

    /**
     * The runs of the last suite removed: the traces in each pipeline's folder and the pipelines'
     * documents (`_pipelines/`), as `Traces` writes them. Nothing else in the folder is touched.
     */
    #[BeforeSuite]
    public static function emptyTheFolder(): void
    {
        // a hook before the suite has no scenario's container: the folder is the test container's
        $container = TestContainer::create();
        if (!$container->has(Traces::class)) {
            return;
        }
        $folder = $container->get(Traces::class)->folder();
        if (!is_dir($folder)) {
            return;
        }
        foreach (glob("$folder/*/*.json") as $file) {
            unlink($file);
        }
        foreach (glob("$folder/*", GLOB_ONLYDIR) as $pipeline) {
            if (glob("$pipeline/*") === []) {
                rmdir($pipeline);
            }
        }
    }

    #[BeforeScenario]
    public function nameTheExample(BeforeScenarioScope $scope): void
    {
        $this->current->label = self::label($scope->getFeature(), $scope->getScenario());
    }

    /**
     * `Sign up › A new user signs up`; for a row of a scenario outline, the outline's title and the
     * row's values: `Sign in › A wrong name or password is refused, without saying which (name:
     * "bob", password: "analytical engine")`.
     */
    private static function label(FeatureNode $feature, ScenarioInterface $scenario): string
    {
        if (!$scenario instanceof ExampleNode) {
            return $feature->getTitle() . ' › ' . $scenario->getTitle();
        }
        $values = [];
        foreach ($scenario->getTokens() as $name => $value) {
            $values[] = "$name: \"$value\"";
        }

        return $feature->getTitle() . ' › ' . $scenario->getOutlineTitle() . ' (' . implode(', ', $values) . ')';
    }
}
