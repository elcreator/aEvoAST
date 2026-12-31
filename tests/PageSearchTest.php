<?php

namespace Elcreator\aEvoAST\Tests;

use Elcreator\aEvoAST\Embeddings\Embedder;
use Elcreator\aEvoAST\Integrations\DDocsRanker;
use Elcreator\aEvoAST\Search\PageSearch;
use Elcreator\aEvoAST\Storage\BinaryIndex;
use Elcreator\aEvoAST\Storage\IndexMeta;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/DocumentRankerContract.php';

class PageSearchTest extends TestCase
{
    private string $dir;
    private string $index;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/aast-pages-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
        $this->index = $this->dir . '/merged.embeddings.bin';
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir . '/*'));
        rmdir($this->dir);
    }

    private function write(array $chunks, ?Embedder $embedder = null): void
    {
        BinaryIndex::write($this->index, $chunks, $embedder ? IndexMeta::describe($embedder) : IndexMeta::lexicalOnly());
    }

    private static function doc(string $source, string $file, string $text, array $vector = [], int $n = 1): array
    {
        return ['id' => "{$source}::{$file}#{$n}", 'text' => $text, 'embedding' => $vector,
            'meta' => ['kind' => 'doc', 'layer' => 'docs', 'source' => $source, 'file' => $file, 'name' => 'x']];
    }

    private static function page(string $package, string $path): array
    {
        return ['package' => $package, 'path' => $path, 'file' => "/nowhere/{$path}"];
    }

    /** An embedder that answers every query with one vector, or fails. */
    private static function embedder(?array $vector, string $model = 'bge-m3'): Embedder
    {
        return new class($vector, $model) implements Embedder {
            public int $asked = 0;
            public function __construct(private ?array $vector, private string $model) {}
            public function getDriver(): string { return 'ollama'; }
            public function getModel(): string { return $this->model; }
            public function getDimensions(): int { return 2; }
            public function isRemote(): bool { return false; }
            public function isAvailable(): bool { return true; }
            public function embedBatch(array $texts): array { return []; }
            public function embed(string $text): array
            {
                $this->asked++;

                return $this->vector ?? throw new \RuntimeException('timed out');
            }
        };
    }

    public function testPagesComeBackOnceBestFirstAndOnlyThoseThatWereAskedFor(): void
    {
        $this->write([
            ['id' => 'core::1', 'text' => 'clearCache clear the cache', 'meta' => ['layer' => 'core', 'source' => 'evolution-cms', 'file' => 'cache.md']],
            self::doc('docs/a/b', 'mail.md', 'Send mail. The cache is mentioned once in this long page about letters and servers.'),
            self::doc('docs/a/b', 'cache.md', 'clear the cache', n: 1),
            self::doc('docs/a/b', 'cache.md', 'cache clear cache', n: 2),
            self::doc('docs/a/b', 'hidden.md', 'clear cache'),
            self::doc('evo-docs', 'cache.md', 'clear cache'),
        ]);
        $pages = ['m' => self::page('a/b', 'mail.md'), 'c' => self::page('A/B', 'cache.md')];

        $search = new PageSearch($this->index);

        $this->assertSame(['c', 'm'], $search->rank('clear the cache', $pages, 8));
        $this->assertSame(['c'], $search->rank('clear the cache', $pages, 1));
        $this->assertSame([], $search->rank('unrelated', $pages, 8));
    }

    public function testASectionInOneLanguageAnswersForThePageInAnother(): void
    {
        $this->write([
            self::doc('docs/a/b', 'cache.md', 'clear the cache'),
            self::doc('docs/a/b-uk', 'mail.md', 'cache'),
            self::doc('docs/a/c-de', 'mail.md', 'cache'),
        ]);
        $pages = ['uk-cache' => self::page('a/b', 'cache.md'), 'uk-mail' => self::page('a/b', 'mail.md'), 'own' => self::page('a/c-de', 'mail.md')];

        $found = (new PageSearch($this->index))->rank('cache', $pages, 8);
        sort($found);

        $this->assertSame(['own', 'uk-cache', 'uk-mail'], $found);
    }

    public function testALongPageDoesNotCrowdOutTheOthers(): void
    {
        $chunks = [];
        for ($n = 1; $n <= 150; $n++) {
            $chunks[] = self::doc('docs/a/b', 'long.md', 'cache', n: $n);
        }
        $chunks[] = self::doc('docs/a/b', 'short.md', 'one word about the cache among several others');
        $this->write($chunks);

        $this->assertSame(['l', 's'], (new PageSearch($this->index))->rank('cache', ['l' => self::page('a/b', 'long.md'), 's' => self::page('a/b', 'short.md')], 8));
    }

    public function testVectorsAnswerAQuestionWithoutEnglishWords(): void
    {
        $embedder = self::embedder([0.0, 1.0]);
        $this->write([
            ['id' => 'core::1', 'text' => 'code', 'embedding' => [0.0, 1.0], 'meta' => ['layer' => 'core', 'source' => 'evolution-cms']],
            self::doc('docs/a/b', 'mail.md', 'mail', [1.0, 0.1]),
            self::doc('docs/a/b', 'cache.md', 'cache', [0.1, 1.0]),
        ], $embedder);
        $pages = ['1' => self::page('a/b', 'mail.md'), '2' => self::page('a/b', 'cache.md')];

        $this->assertSame(['2', '1'], (new PageSearch($this->index, $embedder))->rank('очистити кеш', $pages, 8));
    }

    public function testItSaysSoWhenItCannotAnswer(): void
    {
        $pages = ['c' => self::page('a/b', 'cache.md')];
        $this->assertNull((new PageSearch($this->index))->rank('cache', $pages, 8), 'no index');

        $this->write([self::doc('docs/a/b', 'cache.md', 'cache', [0.0, 1.0])], self::embedder([0.0, 1.0]));
        $this->assertNull((new PageSearch($this->index))->rank('кеш', $pages, 8), 'no words it knows and no embedder');
        $this->assertNull((new PageSearch($this->index))->rank('cache', ['o' => self::page('x/y', 'z.md')], 8), 'none of these pages is indexed');
    }

    public function testKeywordsAnswerWhenTheEmbedderFailsOrIsAnother(): void
    {
        $this->write([self::doc('docs/a/b', 'cache.md', 'cache', [0.0, 1.0])], self::embedder([0.0, 1.0]));
        $pages = ['c' => self::page('a/b', 'cache.md')];
        $errors = [];
        $told = function (\Throwable $e) use (&$errors) { $errors[] = $e->getMessage(); };

        $this->assertSame(['c'], (new PageSearch($this->index, self::embedder(null), onEmbedError: $told))->rank('cache', $pages, 8));
        $this->assertSame(['timed out'], $errors);

        $other = self::embedder([0.0, 1.0], 'nomic-embed-text');
        $this->assertSame(['c'], (new PageSearch($this->index, $other))->rank('cache', $pages, 8));
        $this->assertSame(0, $other->asked);
    }

    public function testAnIndexWithoutThesePagesDoesNotBotherTheEmbedder(): void
    {
        $embedder = self::embedder([0.0, 1.0]);
        $this->write([['id' => 'core::1', 'text' => 'cache', 'embedding' => [0.0, 1.0], 'meta' => ['layer' => 'core', 'source' => 'evolution-cms']]], $embedder);

        $this->assertNull((new PageSearch($this->index, $embedder))->rank('cache', ['c' => self::page('a/b', 'cache.md')], 8));
        $this->assertSame(0, $embedder->asked);
    }

    public function testADamagedIndexIsNoAnswer(): void
    {
        file_put_contents($this->index, 'not an index');

        $this->assertNull((new PageSearch($this->index))->rank('cache', ['c' => self::page('a/b', 'cache.md')], 8));
    }

    public function testAFolderOfYourOwnIsFoundByItsFiles(): void
    {
        touch($this->dir . '/guide.md');
        $this->write([self::doc('handbook', 'guide.md', 'cache')]);
        $pages = ['g' => ['package' => 'project/docs', 'path' => 'sub/guide.md', 'file' => $this->dir . '/guide.md']];

        $this->assertSame(['g'], (new PageSearch($this->index, folders: ['handbook' => $this->dir]))->rank('cache', $pages, 8));
    }

    public function testTheRankerTakesTheDocumentsOfDDocs(): void
    {
        $this->write([self::doc('docs/dmi3yy/ddocs', 'guide/cache.md', 'cache')]);
        $documents = [['id' => 'abc', 'package_name' => 'dmi3yy/ddocs', 'relative_path' => 'guide/cache.md', 'absolute_path' => '/x']];

        $this->assertSame(['abc'], (new DDocsRanker(new PageSearch($this->index)))->rank('cache', $documents, 8));
    }
}
