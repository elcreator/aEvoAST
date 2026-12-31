<?php

// The contract of dDocs, which is not a dependency.

namespace Dmi3yy\dDocs\Contracts;

if (!interface_exists(DocumentRanker::class)) {
    interface DocumentRanker
    {
        public function rank(string $query, array $documents, int $limit): ?array;
    }
}
