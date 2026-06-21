<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Command;

use Hexis\SymfonyStyleHtmlBundle\Console\HtmlStyleAwareTrait;
use Hexis\SymfonyStyleHtmlBundle\Console\StyleAwareInterface;
use Hexis\SymfonyStyleHtmlBundle\Style\HtmlStyle;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\StyleInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Kitchen-sink command exercising every console style output, used for visual
 * review of the HTML rendering. Run with `--output-style=html` to emit HTML, and
 * `--save=path.html` to write a standalone themed document.
 */
#[AsCommand(
    name: 'hexis:style-html:demo',
    description: 'Render a kitchen-sink sample of every console style output.',
)]
class StyleHtmlDemoCommand extends Command implements StyleAwareInterface
{
    use HtmlStyleAwareTrait;

    protected function configure(): void
    {
        $this->addOption('save', null, InputOption::VALUE_REQUIRED, 'Write the standalone HTML document to this path.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = $this->io instanceof SymfonyStyle ? $this->io : new SymfonyStyle($input, $output);

        $io->title('Console Style HTML - Demo');
        $io->text(['This command exercises every SymfonyStyle output.', 'Pass <info>--output-style=html</info> to render it as HTML.']);

        $io->section('Messages');
        $io->success('Operation completed successfully.');
        $io->info('Informational message.');
        $io->warning('Something deserves your attention.');
        $io->error('An error occurred while processing.');
        $io->note('A note with extra context.');
        $io->caution('Destructive action - proceed carefully.');
        $io->comment('A throwaway comment with <info>inline</info> tags.');

        $io->section('Inline formatting');
        $io->writeln('Plain, <info>info</info>, <comment>comment</comment>, <error>error</error>, <fg=magenta;options=bold>magenta bold</> and <href=https://symfony.com>a link</>.');

        $io->section('Listing');
        $io->listing(['First item', 'Second item', 'Third item']);

        $io->section('Table');
        $io->table(
            ['Name', 'Status', 'Duration'],
            [
                ['Import customers', '<info>OK</info>', '1.2s'],
                ['Sync invoices', '<error>FAILED</error>', '0.4s'],
                new TableSeparator(),
                ['Total', '1/2', '1.6s'],
            ],
        );

        $io->section('Definition list');
        $io->definitionList(
            'Run summary',
            ['Environment' => 'prod'],
            ['Started at' => '2026-06-19 09:00:00'],
            new TableSeparator(),
            ['Result' => 'partial'],
        );

        $io->section('Progress');
        $io->progressStart(5);
        for ($i = 0; $i < 5; ++$i) {
            $io->progressAdvance();
        }
        $io->progressFinish();

        if ($io instanceof HtmlStyle) {
            $io->section('Questions (non-interactive in HTML)');
            $io->ask('What is your name?', 'world');
            $io->confirm('Continue?', true);

            $save = $input->getOption('save');
            if (is_string($save) && '' !== $save) {
                file_put_contents($save, $io->getDocument());
                $io->success(sprintf('Standalone HTML document written to %s', $save));
            }
        }

        return Command::SUCCESS;
    }

    /**
     * Exposes the injected style for tests/embedding.
     */
    public function style(): ?StyleInterface
    {
        return $this->io;
    }
}
