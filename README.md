# Hexis SymfonyStyle HTML Bundle

An HTML drop-in for the Symfony Console `SymfonyStyle`. Render any command's
output as themeable HTML in the browser via a global `--output-style=html`
option - no per-command changes required.

- Same API as `SymfonyStyle` (`title`, `section`, `table`, `success`, `info`,
  `progress*`, `ask`, ...), with correct return types.
- Global `--output-style=html|ansi|plain` option added to every command.
- Bootstrap-compatible class names by default + an optional, self-contained theme
  layer (ships with one; swap or add your own).
- Inline console tags (`<info>`, `<fg=red;bg=white>`, `<href=...>`) become
  HTML spans/links instead of literal text.
- Zero-touch ANSI->HTML converter for commands you cannot or do not want to
  instrument.
- Supports Symfony 5.4, 6, 7 and 8 on PHP 8.1+.

## Installation

```bash
composer require hexis/symfony-style-html-bundle
```

Register the bundle (Flex does this automatically):

```php
// config/bundles.php
return [
    Hexis\SymfonyStyleHtmlBundle\HexisSymfonyStyleHtmlBundle::class => ['all' => true],
];
```

## Usage

### Any command, no changes

With `register_global_option` enabled (default), every command accepts
`--output-style`:

```bash
bin/console app:my-command --output-style=html > out.html
```

Commands that opt in (below) emit **semantic** HTML. For commands that build
their own `SymfonyStyle` locally, capture their normal output and convert it
with `AnsiToHtmlConverter` (terminal-faithful HTML).

### Opt in for semantic HTML

Add the trait and use `$this->io`. The console listener injects the right style
based on `--output-style`:

```php
use Hexis\SymfonyStyleHtmlBundle\Console\HtmlStyleAwareTrait;
use Hexis\SymfonyStyleHtmlBundle\Console\StyleAwareInterface;
use Symfony\Component\Console\Command\Command;

final class MyCommand extends Command implements StyleAwareInterface
{
    use HtmlStyleAwareTrait;

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->io->title('Report');
        $this->io->success('Done');

        return Command::SUCCESS;
    }
}
```

Register the command as a service (autoconfigured in most apps) so the listener
can inject the style.

### In-process capture

```php
use Hexis\SymfonyStyleHtmlBundle\Style\HtmlStyle;

$io = $styleFactory->createHtmlStyle($input, $output);
$io->title('Report');
$io->table(['Name', 'Status'], [['Import', 'OK']]);

$fragment = $io->getHtml();      // <div class="console">...</div>
$document = $io->getDocument();  // standalone <!doctype html> with theme CSS
```

## Configuration

```yaml
# config/packages/hexis_symfony_style_html.yaml
hexis_symfony_style_html:
    default_format: ansi          # ansi|html|plain when no --output-style is given
    default_theme: default
    register_global_option: true  # add --output-style to every command
    option_name: output-style
    stream_to_output: true        # also write raw HTML to the console output
    document:
        inline_css: true          # embed theme CSS in getDocument()
```

## Themes

The default output uses Bootstrap-compatible class names (`alert alert-success`,
`table table-bordered`, ...) plus semantic hooks (`console-block--success`,
`console-table`, ...). The shipped theme (`DefaultTheme`) is an optional CSS
overlay; it makes output look good with no Bootstrap present.

Register a custom theme by implementing `ThemeInterface`; autoconfiguration tags
it for the registry:

```php
use Hexis\SymfonyStyleHtmlBundle\Theme\ThemeInterface;

final class CorporateTheme implements ThemeInterface
{
    public function getName(): string { return 'corporate'; }
    public function getCss(): string { return file_get_contents(__DIR__.'/corporate.css'); }
    public function getWrapperClass(): string { return 'console--theme-corporate'; }
}
```

Then set `default_theme: corporate`.

## Demo

```bash
bin/console hexis:style-html:demo --output-style=html --save=/tmp/demo.html
```

Open `/tmp/demo.html` in a browser to review every style output.

## Tests

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse
```
