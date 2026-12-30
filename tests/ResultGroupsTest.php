<?php

namespace Elcreator\aEvoAST\Tests;

use Elcreator\aEvoAST\Search\ResultGroups;
use PHPUnit\Framework\TestCase;

class ResultGroupsTest extends TestCase
{
    private static function chunk(string $layer, string $source): array
    {
        return ['id' => "{$source}::x", 'text' => 'x', 'meta' => ['layer' => $layer, 'source' => $source]];
    }

    public function testCodeComesFirstThenCurrentDocsThenTheOldOnes(): void
    {
        $groups = ResultGroups::split([
            self::chunk('docs', 'evo-docs'),
            self::chunk('docs', 'docs/dmi3yy/ddocs'),
            self::chunk('core', 'evolution-cms'),
            self::chunk('docs', 'evo-docs-ru'),
            self::chunk('docs', 'our-handbook'),
            self::chunk('local', 'local/custom'),
        ], 10);

        $this->assertSame([ResultGroups::CODE, ResultGroups::DOCS, ResultGroups::OLD_DOCS], array_keys($groups));
        // The keys index the vector scores.
        $this->assertSame([2, 5], array_keys($groups[ResultGroups::CODE]['chunks']));
        $this->assertSame([1, 4], array_keys($groups[ResultGroups::DOCS]['chunks']));
        $this->assertSame([0, 3], array_keys($groups[ResultGroups::OLD_DOCS]['chunks']));
        $this->assertSame([10, 10, 3], array_column($groups, 'top'));
    }

    public function testOldDocsAloneAreShownInFullButStillNamedOld(): void
    {
        $groups = ResultGroups::split([self::chunk('docs', 'evo-docs')], 10);

        $this->assertSame([ResultGroups::OLD_DOCS], array_keys($groups));
        $this->assertSame(10, $groups[ResultGroups::OLD_DOCS]['top']);
        $this->assertSame([], ResultGroups::split([], 10));
    }
}
