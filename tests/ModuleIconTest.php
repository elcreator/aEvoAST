<?php

namespace Elcreator\aEvoAST\Tests;

use PHPUnit\Framework\TestCase;

/** The manager icon pair: a Tabler name the installed set has (3.6) and a Font Awesome 5 fallback (3.5). */
class ModuleIconTest extends TestCase
{
    public function testNamesATablerIconWithAFontAwesomeFallback(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__) . '/src/aEvoASTServiceProvider.php');
        preg_match("/MODULE_ICON = '([^']+)'/", $source, $icon);
        preg_match("/MODULE_ICON_FALLBACK = '([^']+)'/", $source, $fallback);

        $this->assertMatchesRegularExpression('/^tabler-[a-z0-9-]+$/', $icon[1] ?? '');
        $this->assertMatchesRegularExpression('/^fab? fa-[a-z0-9-]+$/', $fallback[1] ?? '');

        $package = 'secondnetwork/blade-tabler-icons';
        if (class_exists(\Composer\InstalledVersions::class) && \Composer\InstalledVersions::isInstalled($package)) {
            $this->assertFileExists(\Composer\InstalledVersions::getInstallPath($package) . '/resources/svg/' . substr($icon[1], 7) . '.svg');
        }
    }
}
