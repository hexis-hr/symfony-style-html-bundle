<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Tests\Fixtures\Command;

use Hexis\SymfonyStyleHtmlBundle\Console\HtmlStyleAwareTrait;
use Hexis\SymfonyStyleHtmlBundle\Console\StyleAwareInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\StyleInterface;

#[AsCommand(name: 'test:style-aware', description: 'Fixture StyleAware command.')]
final class DemoFixtureCommand extends Command implements StyleAwareInterface
{
    use HtmlStyleAwareTrait;

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->io?->success('done');

        return Command::SUCCESS;
    }

    public function style(): ?StyleInterface
    {
        return $this->io;
    }
}
