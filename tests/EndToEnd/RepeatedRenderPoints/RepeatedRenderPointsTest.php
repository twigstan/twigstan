<?php

declare(strict_types=1);

namespace TwigStan\EndToEnd\RepeatedRenderPoints;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;
use TwigStan\Application\AnalyzeCommand;
use TwigStan\DependencyInjection\ContainerFactory;

/**
 * The partial is included by one line of the layout, which is rendered for three pages. Two of them have the same context.
 * The layout itself is the fourth render point, without a context.
 */
final class RepeatedRenderPointsTest extends TestCase
{
    #[TestWith([OutputInterface::VERBOSITY_NORMAL, 1])]
    #[TestWith([OutputInterface::VERBOSITY_VERY_VERBOSE, 3])]
    public function test(int $verbosity, int $expected): void
    {
        $command = ContainerFactory::fromFile(dirname(__DIR__, 3), __DIR__ . '/../../twigstan.php')
            ->create()
            ->getByType(AnalyzeCommand::class);

        $tester = new CommandTester($command);
        $tester->execute(['paths' => ['tests/EndToEnd/RepeatedRenderPoints']], ['verbosity' => $verbosity]);

        $output = $tester->getDisplay();
        self::assertStringContainsString('Found 1 error', $output);
        self::assertSame($expected, substr_count($output, '🎯 '), $output);
    }
}
