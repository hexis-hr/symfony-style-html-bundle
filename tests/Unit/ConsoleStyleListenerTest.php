<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Tests\Unit;

use Hexis\SymfonyStyleHtmlBundle\Document\DocumentRenderer;
use Hexis\SymfonyStyleHtmlBundle\EventListener\ConsoleStyleListener;
use Hexis\SymfonyStyleHtmlBundle\Factory\StyleFactory;
use Hexis\SymfonyStyleHtmlBundle\Style\HtmlStyle;
use Hexis\SymfonyStyleHtmlBundle\Tests\Fixtures\Command\DemoFixtureCommand;
use Hexis\SymfonyStyleHtmlBundle\Theme\DefaultTheme;
use Hexis\SymfonyStyleHtmlBundle\Theme\ThemeRegistry;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\EventDispatcher\EventDispatcher;

final class ConsoleStyleListenerTest extends TestCase
{
    private function listener(string $default = 'ansi'): ConsoleStyleListener
    {
        $registry = new ThemeRegistry([new DefaultTheme()], 'default');
        $factory = new StyleFactory(new DocumentRenderer($registry), 'default', false);

        return new ConsoleStyleListener($factory, true, 'output-style', $default);
    }

    private function dispatch(ConsoleStyleListener $listener, DemoFixtureCommand $command, ArrayInput $input): void
    {
        $listener->onConsoleCommand(new ConsoleCommandEvent($command, $input, new BufferedOutput()));
    }

    public function testAddsGlobalOptionToEveryCommand(): void
    {
        $command = new DemoFixtureCommand();
        self::assertFalse($command->getDefinition()->hasOption('output-style'));

        $this->dispatch($this->listener(), $command, new ArrayInput([]));

        self::assertTrue($command->getDefinition()->hasOption('output-style'));
    }

    public function testInjectsHtmlStyleWhenRequested(): void
    {
        $command = new DemoFixtureCommand();

        $this->dispatch($this->listener(), $command, new ArrayInput(['--output-style' => 'html']));

        self::assertInstanceOf(HtmlStyle::class, $command->style());
    }

    public function testInjectsSymfonyStyleByDefault(): void
    {
        $command = new DemoFixtureCommand();

        $this->dispatch($this->listener(), $command, new ArrayInput([]));

        self::assertInstanceOf(SymfonyStyle::class, $command->style());
        self::assertNotInstanceOf(HtmlStyle::class, $command->style());
    }

    public function testDisplayHtmlAliasMapsToHtml(): void
    {
        $command = new DemoFixtureCommand();
        $command->getDefinition()->addOption(new InputOption('display-html', null, InputOption::VALUE_NONE));

        $this->dispatch($this->listener(), $command, new ArrayInput(['--display-html' => true]));

        self::assertInstanceOf(HtmlStyle::class, $command->style());
    }

    /**
     * End-to-end through a real Application: the added option must survive
     * Command::run()'s mergeApplicationDefinition() rebuild (regression guard).
     */
    public function testCommandRunsThroughApplicationWithGlobalOption(): void
    {
        $command = new DemoFixtureCommand();

        $dispatcher = new EventDispatcher();
        $dispatcher->addSubscriber($this->listener());

        $application = new Application('test');
        $application->setDispatcher($dispatcher);
        $application->setAutoExit(false);
        $application->add($command);

        $exitCode = $application->run(
            new ArrayInput(['command' => 'test:style-aware', '--output-style' => 'html']),
            new BufferedOutput(),
        );

        self::assertSame(0, $exitCode);
        self::assertInstanceOf(HtmlStyle::class, $command->style());
    }
}
