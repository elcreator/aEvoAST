<?php

namespace Elcreator\aEvoAST\Tests;

use Elcreator\aEvoAST\Embeddings\EmbedderFactory;
use PHPUnit\Framework\TestCase;

class EmbedderFactoryTest extends TestCase
{
    /** @return array{0: int, 1: int} seconds and retries the embedder was made with */
    private function limits(array $config): array
    {
        $embedder = EmbedderFactory::make($config);
        $read = fn (string $name) => (new \ReflectionProperty($embedder, $name))->getValue($embedder);

        return [$read('timeout'), $read('retries')];
    }

    public function testRequestLimitsKeepTheirDefaults(): void
    {
        $this->assertSame([300, 3], $this->limits([]));
        $this->assertSame([120, 2], $this->limits(['embedder' => 'openai']));
    }

    public function testCallerThatCannotWaitSetsRequestLimits(): void
    {
        $request = ['request' => ['timeout' => 10, 'retries' => 0]];

        $this->assertSame([10, 0], $this->limits($request));
        $this->assertSame([10, 0], $this->limits($request + ['embedder' => 'openai']));
        $this->assertSame([1, 0], $this->limits(['request' => ['timeout' => 0, 'retries' => -1]]));
    }

    public function testQueryLimitStopsWaitingForAServerThatDoesNotAnswer(): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0');
        $url = 'http://' . stream_socket_get_name($server, false);
        $embedder = EmbedderFactory::make(['ollama' => ['url' => $url], 'request' => ['timeout' => 1, 'retries' => 0]]);
        $start = microtime(true);

        try {
            $embedder->embed('question');
            $this->fail('A server that does not answer must fail the request');
        } catch (\RuntimeException) {
            $this->assertLessThan(5, microtime(true) - $start);
        }
    }
}
