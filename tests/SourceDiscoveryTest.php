<?php

namespace Elcreator\aEvoAST\Tests;

use Elcreator\aEvoAST\Parsers\SourceDiscovery;
use PHPUnit\Framework\TestCase;

class SourceDiscoveryTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/aast-disc-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->root)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $f) {
            $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
        }
        rmdir($this->root);
    }

    private function dirs(string ...$dirs): void
    {
        foreach ($dirs as $d) {
            mkdir($this->root . '/' . $d, 0777, true);
        }
    }

    private function config(): array
    {
        return ['auto_extras' => true, 'extra_vendors' => ['seiger'], 'local_paths' => ['assets/snippets', 'core/custom']];
    }

    public function testEvolutionBasePathIsTheCoreDirectory(): void
    {
        // What base_path() is in Evolution CMS: <site>/core, with core/src/Core.php inside.
        $this->dirs('core/src', 'core/vendor/seiger/slang', 'assets/snippets', 'core/custom');
        file_put_contents($this->root . '/core/src/Core.php', '<?php class Core {}');
        file_put_contents($this->root . '/core/composer.lock', json_encode(['packages' => [
            ['name' => 'seiger/slang', 'version' => 'v3.0.1'],
        ]]));

        $found = (new SourceDiscovery($this->config()))->discover($this->root . '/core');
        $byName = array_column($found, null, 'name');

        $this->assertSame('core', $byName['evolution-cms']['layer']);
        $this->assertSame(realpath($this->root . '/core/src'), realpath($byName['evolution-cms']['path']));

        $this->assertSame('extra', $byName['seiger/slang']['layer']);
        $this->assertSame('v3.0.1', $byName['seiger/slang']['version']);

        // Local code is relative to the site, not to core/.
        $this->assertArrayHasKey('local/snippets', $byName);
        $this->assertArrayHasKey('local/custom', $byName);
        $this->assertSame(realpath($this->root . '/assets/snippets'), realpath($byName['local/snippets']['path']));
    }

    public function testProjectInstalledAsAPackage(): void
    {
        $this->dirs('vendor/evolution-cms/evolution/core', 'assets/snippets');

        $found = (new SourceDiscovery(['local_paths' => ['assets/snippets'], 'auto_extras' => false]))->discover($this->root);
        $byName = array_column($found, null, 'name');

        $this->assertSame(realpath($this->root . '/vendor/evolution-cms/evolution/core'), realpath($byName['evolution-cms']['path']));
        $this->assertArrayHasKey('local/snippets', $byName);
    }

    public function testNothingToDiscoverIsAnEmptyList(): void
    {
        $this->dirs('empty');

        $this->assertSame([], (new SourceDiscovery(['auto_extras' => false, 'local_paths' => []]))->discover($this->root . '/empty'));
    }

    public function testTheVersionOfACoreInstalledFromABranchIsTheOneThatRuns(): void
    {
        $this->dirs('core/src');
        $versionFor = function (string $locked): ?string {
            file_put_contents($this->root . '/core/composer.lock', json_encode(['packages' => [['name' => 'evolution-cms/evolution', 'version' => $locked]]]));

            $discovery = new class (['auto_extras' => false, 'local_paths' => []]) extends SourceDiscovery {
                protected function runningCoreVersion(): ?string
                {
                    return '3.6.0';
                }
            };

            return $discovery->discover($this->root)[0]['version'];
        };

        $this->assertSame('3.6.0', $versionFor('3.6.x-dev'));
        $this->assertSame('3.6.0', $versionFor('dev-main'));
        $this->assertSame('3.5.13', $versionFor('3.5.13'));
    }

    public function testDocumentationSourcesComeFromConfigAbsoluteOrRelativeToTheSite(): void
    {
        $this->dirs('core/src', 'docs-rel/en', 'elsewhere');
        file_put_contents($this->root . '/core/src/Core.php', '<?php class Core {}');

        $config = ['auto_extras' => false, 'local_paths' => [], 'docs_paths' => [
            ['name' => 'evo-docs', 'path' => 'docs-rel/en', 'lang' => 'en'],
            ['path' => $this->root . '/elsewhere', 'lang' => 'ru'],
            ['name' => 'gone', 'path' => $this->root . '/missing'],
        ]];
        $byName = array_column((new SourceDiscovery($config))->discover($this->root . '/core'), null, 'name');

        $this->assertSame('docs', $byName['evo-docs']['layer']);
        $this->assertSame('en', $byName['evo-docs']['lang']);
        $this->assertSame(realpath($this->root . '/docs-rel/en'), realpath($byName['evo-docs']['path']));
        $this->assertSame('ru', $byName['elsewhere']['lang']);
        $this->assertArrayNotHasKey('gone', $byName);
    }

    /** @param array<string, array> $packages name => extra composer fields */
    private function install(array $packages): void
    {
        $this->dirs('core/src', 'core/vendor/composer');
        file_put_contents($this->root . '/core/src/Core.php', '<?php class Core {}');
        $list = [];
        foreach ($packages as $name => $fields) {
            $list[] = $fields + ['notification-url' => 'https://packagist.org/downloads/', 'name' => $name, 'version' => 'v1.2.0', 'install-path' => "../{$name}"];
        }
        file_put_contents($this->root . '/core/vendor/composer/installed.json', json_encode(['packages' => $list]));
    }

    private function docs(array $config = []): array
    {
        $found = (new SourceDiscovery($config + ['auto_extras' => false, 'local_paths' => []]))->discover($this->root . '/core');

        return array_column(array_filter($found, fn($s) => $s['layer'] === 'docs'), null, 'name');
    }

    public function testInstalledPackagesBringTheirDocumentation(): void
    {
        $this->install([
            'dmi3yy/ddocs' => [], 'seiger/sgallery' => [], 'seiger/stask' => [], 'guzzlehttp/psr7' => ['type' => 'library'],
            'acme/shop' => ['type' => 'evolutioncms-module', 'dist' => ['type' => 'path']], 'seiger/nodocs' => [],
        ]);
        $v = 'core/vendor/';
        $this->dirs("{$v}dmi3yy/ddocs/docs/en", "{$v}dmi3yy/ddocs/docs/uk", "{$v}seiger/sgallery/docs/pages", "{$v}seiger/sgallery/docs/audit",
            "{$v}seiger/stask/docs/en", "{$v}guzzlehttp/psr7/docs", "{$v}acme/shop/docs", "{$v}seiger/nodocs");

        $docs = $this->docs();

        $this->assertSame(['docs/dmi3yy/ddocs', 'docs/seiger/sgallery', 'docs/seiger/stask', 'docs/acme/shop'], array_keys($docs));
        $this->assertSame(realpath($this->root . "/{$v}dmi3yy/ddocs/docs/en"), $docs['docs/dmi3yy/ddocs']['path']);
        $this->assertSame(realpath($this->root . "/{$v}seiger/sgallery/docs/pages"), $docs['docs/seiger/sgallery']['path']);
        $this->assertSame('v1.2.0', $docs['docs/dmi3yy/ddocs']['version']);
        $this->assertFalse($docs['docs/dmi3yy/ddocs']['own']);
        $this->assertTrue($docs['docs/acme/shop']['own'], 'a path repository is the site\'s own: not for a remote embedder');
        $this->assertSame([], $this->docs(['auto_docs' => false]));
    }

    public function testTheCodeOfEveryPackageForEvolutionIsAnExtra(): void
    {
        $this->install([
            'elcreator/amount' => ['type' => 'evolutioncms-plugin'],
            'acme/shop' => ['type' => 'library', 'require' => ['evolution-cms/evolution' => '^3.5']],
            'acme/private' => ['type' => 'evolutioncms-module', 'notification-url' => null],
            'elcreator/hybridauth' => ['type' => 'library'], 'guzzlehttp/psr7' => [], 'evolution-cms/evolution' => [],
            'acme/custom' => ['type' => 'evolutioncms-plugin', 'install-path' => '../../custom/packages/custom'],
            'acme/exact' => ['type' => 'evolutioncms-plugin'], 'seiger/slang' => [], 'acme/gone' => ['type' => 'evolutioncms-plugin'],
        ]);
        $this->dirs(...array_map(fn($p) => "core/vendor/{$p}", ['elcreator/amount', 'acme/shop', 'acme/private', 'elcreator/hybridauth',
            'guzzlehttp/psr7', 'evolution-cms/evolution', 'acme/exact', 'seiger/slang', 'seiger/unlisted']));
        $this->dirs('core/custom/packages/custom');

        $config = ['auto_docs' => false, 'local_paths' => ['core/custom', 'core/vendor/acme/exact'], 'extra_vendors' => ['seiger']];
        $found = (new SourceDiscovery($config))->discover($this->root . '/core');
        $extras = array_column(array_filter($found, fn($s) => $s['layer'] === 'extra'), null, 'name');

        $this->assertSame(['elcreator/amount', 'acme/shop', 'acme/private', 'seiger/slang', 'seiger/unlisted'], array_keys($extras));
        $this->assertSame('v1.2.0', $extras['elcreator/amount']['version']);
        $this->assertFalse($extras['elcreator/amount']['own']);
        $this->assertTrue($extras['acme/private']['own']);
    }

    public function testDocumentationLanguagesFallBackToEnglish(): void
    {
        $this->install(['dmi3yy/ddocs' => [], 'seiger/stask' => [], 'seiger/polish' => []]);
        $v = 'core/vendor/';
        $this->dirs("{$v}dmi3yy/ddocs/docs/en", "{$v}dmi3yy/ddocs/docs/ua", "{$v}seiger/stask/docs/en", "{$v}seiger/polish/docs/pl");

        $docs = $this->docs(['docs_langs' => ['uk']]);

        $this->assertSame(['docs/dmi3yy/ddocs-uk', 'docs/seiger/stask'], array_keys($docs));
        $this->assertSame('uk', $docs['docs/dmi3yy/ddocs-uk']['lang']);
        $this->assertSame('en', $docs['docs/seiger/stask']['lang']);
    }
}
