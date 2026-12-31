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

    private const LANGUAGES = ['en', 'uk', 'ru', 'pl', 'de', 'fr'];

    /**
     * @param  string[]  $langs  languages wanted; a package without any of them gives its English pages
     * @return array<int, array{path: string, layer: string, name: string, version: string|null, lang: string, own: bool}>
     */
    public static function discover(string $vendorPath, array $langs = ['en']): array
    {
        $sources = [];

        foreach (InstalledPackages::forEvolution($vendorPath) as $package) {
            $root = $package['path'];
            $docs = is_dir($root . '/docs') ? $root . '/docs' : $root . '/Docs';
            if (!is_dir($docs)) {
                continue;
            }

            foreach (self::folders($docs, $langs) as $lang => $path) {
                $sources[] = [
                    'path'    => realpath($path),
                    'layer'   => 'docs',
                    'name'    => "docs/{$package['name']}" . ($lang === 'en' ? '' : "-{$lang}"),
                    'version' => $package['version'],
                    'lang'    => $lang,
                    'own'     => $package['own'],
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
}
