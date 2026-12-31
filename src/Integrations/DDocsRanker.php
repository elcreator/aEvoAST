<?php

namespace Elcreator\aEvoAST\Integrations;

use Dmi3yy\dDocs\Contracts\DocumentRanker;
use Elcreator\aEvoAST\Search\PageSearch;

/**
 * Best matches of the search field in dDocs. Loaded only when the installed dDocs has the contract.
 */
final class DDocsRanker implements DocumentRanker
{
    public function __construct(private PageSearch $search)
    {
    }

    /** What dDocs calls: its documents in, the ids of those that answer out, best first. */
    public function rank(string $query, array $documents, int $limit): ?array
    {
        $pages = [];
        foreach ($documents as $document) {
            $pages[(string) $document['id']] = [
                'package' => (string) ($document['package_name'] ?? ''),
                'path'    => (string) ($document['relative_path'] ?? ''),
                'file'    => (string) ($document['absolute_path'] ?? ''),
            ];
        }

        return $this->search->rank($query, $pages, $limit);
    }
}
