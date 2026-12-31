<?php

namespace Elcreator\aEvoAST\Parsers;

/**
 * The documentation installed packages bring with them: what dDocs shows under Help in
 * Evolution CMS 3.6 (its own pages about the CMS, and docs/ of the other packages).
 * The rules follow dDocs, which may not be installed, so it is not asked.
 */
final class PackageDocs
{
    /** dDocs, whose pages describe Evolution CMS itself and replace docs.evo.im. */
    public const CMS_DOCS = 'docs/dmi3yy/ddocs';

    private const VENDORS = ['dmi3yy', 'seiger', 'evolution-cms', 'evolution-cms-extras', 'evolutioncms-services', 'elcreator'];
    private const LANGUAGES = ['en', 'uk', 'ru', 'pl', 'de', 'fr'];

    /**
     * @param  string[]  $langs  languages wanted; a package without any of them gives its English pages
     * @return array<int, array{path: string, layer: string, name: string, version: string|null, lang: string, own: bool}>
     */
    public static function discover(string $vendorPath, array $langs = ['en']): array
    {
        $installed = $vendorPath . '/composer/installed.json';
        $data = is_file($installed) ? json_decode((string) file_get_contents($installed), true) : null;
        $sources = [];

        foreach (is_array($data) ? ($data['packages'] ?? $data) : [] as $package) {
            $name = is_array($package) ? (string) ($package['name'] ?? '') : '';
            $root = $vendorPath . '/composer/' . ($package['install-path'] ?? "../{$name}");
            if ($name === '' || $name === 'evolution-cms/evolution' || !self::isEvolutionPackage($package)) {
                continue;
            }
            $docs = is_dir($root . '/docs') ? $root . '/docs' : $root . '/Docs';
            if (!is_dir($docs)) {
                continue;
            }

            foreach (self::folders($docs, $langs) as $lang => $path) {
                $sources[] = [
                    'path'    => realpath($path),
                    'layer'   => 'docs',
                    'name'    => "docs/{$name}" . ($lang === 'en' ? '' : "-{$lang}"),
                    'version' => $package['version'] ?? null,
                    'lang'    => $lang,
                    // A path repository is code of this site, not a published package.
                    'own'     => ($package['dist']['type'] ?? '') === 'path',
                ];
            }
        }

        return $sources;
    }

    /** @return array<string, string> language => folder */
    private static function folders(string $docs, array $langs): array
    {
        $available = [];
        foreach (self::LANGUAGES as $lang) {
            if (is_dir("{$docs}/{$lang}")) {
                $available[$lang] = "{$docs}/{$lang}";
            }
        }
        if (!isset($available['uk']) && is_dir($docs . '/ua')) {
            $available['uk'] = $docs . '/ua';
        }
        if (!$available) {
            return ['en' => is_dir($docs . '/pages') ? $docs . '/pages' : $docs];
        }

        $wanted = array_map(fn($l) => $l === 'ua' ? 'uk' : $l, $langs);

        return array_intersect_key($available, array_flip($wanted))
            ?: ($wanted ? array_intersect_key($available, ['en' => 1]) : []);
    }

    private static function isEvolutionPackage(array $package): bool
    {
        return in_array(strtolower(strtok($package['name'], '/')), self::VENDORS, true)
            || str_contains(strtolower((string) ($package['type'] ?? '')), 'evolution')
            || isset($package['require']['evolution-cms/evolution']);
    }
}
