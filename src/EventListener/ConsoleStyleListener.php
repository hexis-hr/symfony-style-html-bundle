<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\EventListener;

use Hexis\SymfonyStyleHtmlBundle\Console\StyleAwareInterface;
use Hexis\SymfonyStyleHtmlBundle\Factory\StyleFactory;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Adds the global --output-style option to every command and injects an
 * HTML/ANSI/plain style into commands that opt in via {@see StyleAwareInterface}.
 *
 * The option is added on the COMMAND event (before Command::run() performs its
 * strict input bind), then the input is re-bound so the value is available. A
 * console listener cannot replace a style a command news up locally, so only
 * StyleAware commands get the automatic swap; un-instrumented commands keep
 * their normal output (and can be HTML-ised via the AnsiToHtmlConverter at the
 * capture boundary).
 */
final class ConsoleStyleListener implements EventSubscriberInterface
{
    private const FORMATS = ['ansi', 'html', 'plain'];
    private const ALIAS_OPTION = 'display-html';

    public function __construct(
        private StyleFactory $factory,
        private bool $registerGlobalOption = true,
        private string $optionName = 'output-style',
        private string $defaultFormat = 'ansi',
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [ConsoleEvents::COMMAND => ['onConsoleCommand', 0]];
    }

    public function onConsoleCommand(ConsoleCommandEvent $event): void
    {
        $command = $event->getCommand();
        if (null === $command) {
            return;
        }

        $input = $event->getInput();

        if ($this->registerGlobalOption && !$command->getDefinition()->hasOption($this->optionName)) {
            // Use Command::addOption() (not getDefinition()->addOption()): it writes
            // to the native definition too, so the option survives the
            // mergeApplicationDefinition() rebuild that Command::run() performs.
            $command->addOption(
                $this->optionName,
                null,
                InputOption::VALUE_REQUIRED,
                'Output format: ansi, html or plain.',
            );

            try {
                $input->bind($command->getDefinition());
            } catch (\Throwable) {
                // Other unknown tokens may still be present; the strict bind in
                // Command::run() will surface those. Ignore here.
            }
        }

        if (!$command instanceof StyleAwareInterface) {
            return;
        }

        $format = $this->resolveFormat($input, $command->getDefinition());
        $command->setIo($this->factory->create($input, $event->getOutput(), $format));
    }

    private function resolveFormat(InputInterface $input, InputDefinition $definition): string
    {
        if ($definition->hasOption(self::ALIAS_OPTION)) {
            try {
                if ((bool) $input->getOption(self::ALIAS_OPTION)) {
                    return 'html';
                }
            } catch (\Throwable) {
                // option not bound; ignore
            }
        }

        $value = null;
        if ($definition->hasOption($this->optionName)) {
            try {
                $value = $input->getOption($this->optionName);
            } catch (\Throwable) {
                $value = null;
            }
        }

        if (null === $value || '' === $value) {
            return $this->defaultFormat;
        }

        $value = strtolower((string) $value);

        return in_array($value, self::FORMATS, true) ? $value : $this->defaultFormat;
    }
}
