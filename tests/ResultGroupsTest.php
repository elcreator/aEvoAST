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
        ]);

        $this->assertSame([ResultGroups::CODE, ResultGroups::DOCS, ResultGroups::OLD_DOCS], array_keys($groups));
        // The keys index the vector scores.
        $this->assertSame([2, 5], array_keys($groups[ResultGroups::CODE]));
        $this->assertSame([1, 4], array_keys($groups[ResultGroups::DOCS]));
        $this->assertSame([0, 3], array_keys($groups[ResultGroups::OLD_DOCS]));
    }

    public function testOldDocsAreCutShortOnlyWhenCurrentOnesAnswered(): void
    {
        $groups = ResultGroups::split([self::chunk('docs', 'evo-docs')]);

        $this->assertSame([ResultGroups::OLD_DOCS], array_keys($groups));
        $this->assertSame([], ResultGroups::split([]));
        $this->assertSame(3, ResultGroups::top(ResultGroups::OLD_DOCS, 10, [ResultGroups::CODE, ResultGroups::DOCS]));
        $this->assertSame(2, ResultGroups::top(ResultGroups::OLD_DOCS, 2, [ResultGroups::DOCS]));
        $this->assertSame(10, ResultGroups::top(ResultGroups::OLD_DOCS, 10, [ResultGroups::CODE]));
        $this->assertSame(10, ResultGroups::top(ResultGroups::DOCS, 10, [ResultGroups::CODE]));
    }
}
