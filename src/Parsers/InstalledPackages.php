<?php

namespace Elcreator\aEvoAST\Parsers;

/**
 * The installed packages that are made for Evolution CMS, whoever made them.
 */
final class InstalledPackages
{
    /** Vendors whose packages do not all say they are for Evolution CMS. */
    private const VENDORS = ['dmi3yy', 'seiger', 'evolution-cms', 'evolution-cms-extras', 'evolutioncms-services'];

    /**
     * @return array<int, array{name: string, path: string, version: string|null, own: bool}>  own: not published on
     *         Packagist (a path or private repository), so not for a remote embedder without permission
     */
    public static function forEvolution(string $vendorPath): array
    {
        $installed = $vendorPath . '/composer/installed.json';
        $data = is_file($installed) ? json_decode((string) file_get_contents($installed), true) : null;
        $found = [];

        foreach (is_array($data) ? ($data['packages'] ?? $data) : [] as $package) {
            $name = is_array($package) ? (string) ($package['name'] ?? '') : '';
            $path = realpath($vendorPath . '/composer/' . ($package['install-path'] ?? "../{$name}"));
            if ($name === '' || $name === 'evolution-cms/evolution' || $path === false || !is_dir($path) || !self::isForEvolution($package)) {
                continue;
            }

            $found[] = [
                'name'    => $name,
                'path'    => $path,
                'version' => $package['version'] ?? null,
                'own'     => ($package['dist']['type'] ?? '') === 'path'
                    || !str_starts_with((string) ($package['notification-url'] ?? ''), 'https://packagist.org/'),
            ];
        }

        return $found;
    }

    private static function isForEvolution(array $package): bool
    {
        return in_array(strtolower(strtok($package['name'], '/')), self::VENDORS, true)
            || str_contains(strtolower((string) ($package['type'] ?? '')), 'evolution')
            || isset($package['require']['evolution-cms/evolution']);
    }
}
