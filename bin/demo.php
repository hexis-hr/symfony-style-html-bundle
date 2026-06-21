<?php

declare(strict_types=1);

// Standalone runner that exercises the demo command through the real console
// pipeline (dispatcher + ConsoleStyleListener) and writes a sample HTML doc.
//
//   php bin/demo.php /tmp/demo.html

require __DIR__ . '/../vendor/autoload.php';

use Hexis\SymfonyStyleHtmlBundle\Command\StyleHtmlDemoCommand;
use Hexis\SymfonyStyleHtmlBundle\Document\DocumentRenderer;
use Hexis\SymfonyStyleHtmlBundle\EventListener\ConsoleStyleListener;
use Hexis\SymfonyStyleHtmlBundle\Factory\StyleFactory;
use Hexis\SymfonyStyleHtmlBundle\Theme\DefaultTheme;
use Hexis\SymfonyStyleHtmlBundle\Theme\ThemeRegistry;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\EventDispatcher\EventDispatcher;

$target = $argv[1] ?? sys_get_temp_dir() . '/hexis-style-html-demo.html';

$registry = new ThemeRegistry([new DefaultTheme()], 'default');
$factory = new StyleFactory(new DocumentRenderer($registry), 'default', false);

$dispatcher = new EventDispatcher();
$dispatcher->addSubscriber(new ConsoleStyleListener($factory, true, 'output-style', 'ansi'));

$application = new Application('demo');
$application->setDispatcher($dispatcher);
$application->setAutoExit(false);
$application->add(new StyleHtmlDemoCommand());

$application->run(
    new ArrayInput([
        'command' => 'hexis:style-html:demo',
        '--output-style' => 'html',
        '--save' => $target,
        '--no-interaction' => true,
    ]),
    new ConsoleOutput(),
);

echo 'Wrote ' . $target . "\n";
