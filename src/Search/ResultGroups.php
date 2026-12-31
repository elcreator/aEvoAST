<?php

namespace Elcreator\aEvoAST\Search;

/**
 * The lists a search is answered in, most trustworthy first: the code itself, then current
 * documentation (dDocs, packages, your own folders), then docs.evo.im, which is out of date
 * and only a hint for those who know the older versions. Each list is ranked on its own, so
 * an old page never stands above a current one.
 */
final class ResultGroups
{
    public const CODE = 'Code';
    public const DOCS = 'Documentation';
    public const OLD_DOCS = 'Old documentation (docs.evo.im, out of date: check it against the code)';

    /** How many old pages to show after current ones. */
    private const OLD_TOP = 3;

    /**
     * @param  array<int, array>  $chunks
     * @return array<string, array<int, array>>  by title; chunks keep their keys
     */
    public static function split(array $chunks): array
    {
        $groups = [self::CODE => [], self::DOCS => [], self::OLD_DOCS => []];
        foreach ($chunks as $i => $chunk) {
            $title = match (true) {
                ($chunk['meta']['layer'] ?? '') !== 'docs' => self::CODE,
                // The name of the published index and of the setup our guide used to give.
                preg_match('/^evo-docs(-[a-z]{2,3})?$/', (string) ($chunk['meta']['source'] ?? '')) === 1 => self::OLD_DOCS,
                default => self::DOCS,
            };
            $groups[$title][$i] = $chunk;
        }

        return array_filter($groups);
    }

    /**
     * How many results a list shows.
     *
     * @param  string[]  $answered  the lists before it that found something
     */
    public static function top(string $title, int $top, array $answered): int
    {
        return $title === self::OLD_DOCS && in_array(self::DOCS, $answered, true) ? min($top, self::OLD_TOP) : $top;
    }
}
