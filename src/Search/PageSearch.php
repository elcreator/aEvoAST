<?php

namespace Elcreator\aEvoAST\Search;

use Elcreator\aEvoAST\Embeddings\Embedder;
use Elcreator\aEvoAST\Storage\FileWriter;
use Elcreator\aEvoAST\Storage\IndexMeta;
use Elcreator\aEvoAST\Storage\VectorSearch;

/**
 * Documentation pages that answer a question, out of the pages the caller names: for a search
 * field in the manager. The index holds the site's code too, and none of it can come out of here.
 */
final class PageSearch
{
    /**
     * @param  string         $indexFile  the merged index
     * @param  Embedder|null  $embedder   null: keywords only
     * @param  array<string, string>  $folders  source => folder, for docs that are not named after a package
     * @param  (\Closure(\Throwable): void)|null  $onEmbedError  told when the query could not be embedded
     */
    public function __construct(
        private string $indexFile,
        private ?Embedder $embedder = null,
        private array $folders = [],
        private float $vectorWeight = 1.0,
        private float $lexicalWeight = 0.3,
        private ?\Closure $onEmbedError = null,
    ) {
    }

    /**
     * @param  array<string, array{package: string, path: string, file: string}>  $pages  by id
     * @return string[]|null  ids of $pages, best first; null when this index cannot answer
     */
    public function rank(string $query, array $pages, int $limit): ?array
    {
        if ($limit < 1 || !is_file($this->indexFile)) {
            return null;
        }

        $known = [];
        foreach ($pages as $id => $page) {
            // Without the language: an English section answers for the translation the reader sees.
            $known[self::key('docs/' . $page['package'], $page['path'])] ??= (string) $id;
            if ($this->folders) {
                $known['file:' . self::real($page['file'])] ??= (string) $id;
            }
        }

        try {
            return $this->rankKnown($query, $known, $limit);
        } catch (\RuntimeException) {
            return null; // the index is damaged, or being written: `ast:search` says which
        }
    }

    /**
     * @param  array<string, string>  $known  page ids by source and path
     * @return string[]|null
     */
    private function rankKnown(string $query, array $known, int $limit): ?array
    {
        $vector = null;
        $cosine = new VectorSearch();
        $chunks = $scores = $owner = [];
        $isPage = fn(array $c): bool => ($c['meta']['layer'] ?? '') === 'docs' && $this->pageOf($c['meta'], $known) !== null;
        foreach ((new FileWriter())->iterateEmbeddings($this->indexFile, $isPage) as $i => $chunk) {
            // Not before there is a page to compare with: an index of code alone needs no embedder.
            if (!$chunks) {
                $vector = $this->embed($query);
                if ($vector === null && Tokenizer::tokens($query) === []) {
                    return null;
                }
            }
            if ($vector !== null && !empty($chunk['embedding'])) {
                $scores[$i] = $cosine->cosineSimilarity($vector, $chunk['embedding']);
            }
            unset($chunk['embedding']);
            $chunks[$i] = $chunk;
            $owner[$chunk['id']] = $this->pageOf($chunk['meta'], $known);
        }
        if (!$chunks) {
            return null;
        }

        $found = [];
        // All of them: a long page may hold the first hundred sections, and pages are what is counted.
        $results = (new HybridSearch(depth: count($chunks)))->search(
            $query,
            $vector,
            $chunks,
            count($chunks),
            mode: $vector === null ? 'lexical' : 'hybrid',
            vectorWeight: $this->vectorWeight,
            lexicalWeight: $this->lexicalWeight,
            vectorScores: $vector === null ? null : $scores,
        );
        foreach ($results as $result) {
            $found[$owner[$result['id']]] = true;
            if (count($found) === $limit) {
                break;
            }
        }

        return array_map('strval', array_keys($found));
    }

    /** The vector of the query, or null when the index or the embedder allows keywords only. */
    private function embed(string $query): ?array
    {
        if ($this->embedder === null) {
            return null;
        }
        $index = IndexMeta::read($this->indexFile);
        if (IndexMeta::isLexicalOnly($index) || !IndexMeta::sameSpace($index, IndexMeta::describe($this->embedder))) {
            return null;
        }

        try {
            return $this->embedder->embed($query) ?: null;
        } catch (\Throwable $e) {
            if ($this->onEmbedError) {
                ($this->onEmbedError)($e);
            }

            return null;
        }
    }

    /** @param array<string, string> $known */
    private function pageOf(array $meta, array $known): ?string
    {
        $source = (string) ($meta['source'] ?? '');
        $file = (string) ($meta['file'] ?? '');
        if (isset($this->folders[$source])) {
            $id = $known['file:' . self::real($this->folders[$source] . '/' . $file)] ?? null;
            if ($id !== null) {
                return $id;
            }
        }

        return $known[self::key($source, $file)]
            ?? $known[self::key(preg_replace('/-(uk|ru|pl|de|fr)$/', '', $source), $file)]
            ?? null;
    }

    private static function key(string $source, string $path): string
    {
        return strtolower($source . '|' . trim(str_replace('\\', '/', $path), '/'));
    }

    private static function real(string $file): string
    {
        return str_replace('\\', '/', realpath($file) ?: $file);
    }
}
