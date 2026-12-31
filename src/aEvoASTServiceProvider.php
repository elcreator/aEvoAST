<?php

namespace Elcreator\aEvoAST;

use Dmi3yy\dDocs\Contracts\DocumentRanker;
use Illuminate\Support\ServiceProvider;
use Elcreator\aEvoAST\Commands\AstParseCommand;
use Elcreator\aEvoAST\Commands\AstPullCommand;
use Elcreator\aEvoAST\Commands\AstMergeCommand;
use Elcreator\aEvoAST\Commands\AstSearchCommand;
use Elcreator\aEvoAST\Commands\AstStatusCommand;
use Elcreator\aEvoAST\Embeddings\Embedder;
use Elcreator\aEvoAST\Embeddings\EmbedderFactory;
use Elcreator\aEvoAST\Integrations\DDocsRanker;
use Elcreator\aEvoAST\Parsers\SourceDiscovery;
use Elcreator\aEvoAST\Parsers\SymbolMapParser;
use Elcreator\aEvoAST\Search\PageSearch;

class aEvoASTServiceProvider extends ServiceProvider
{
    /**
     * Manager icon: a Tabler name for 3.6 (check the installed blade-tabler-icons has it: `svg()` throws on one it
     * lacks) and Font Awesome 5 for 3.5. No menu entry uses it yet.
     */
    public const MODULE_ICON = 'tabler-binary-tree';
    public const MODULE_ICON_FALLBACK = 'fa fa-project-diagram';

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                AstParseCommand::class,
                AstPullCommand::class,
                AstMergeCommand::class,
                AstSearchCommand::class,
                AstStatusCommand::class,
            ]);
        }

        $this->publishes([
            __DIR__ . '/../config/aevoast.php' => config_path('aevoast.php'),
        ], 'aevoast-config');
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/aevoast.php', 'aevoast');

        $this->app->singleton(SymbolMapParser::class, function () {
            return new SymbolMapParser();
        });

        $this->app->singleton(Embedder::class, function ($app) {
            return EmbedderFactory::make($app['config']['aevoast']);
        });

        if (interface_exists(DocumentRanker::class) && $this->app['config']->get('aevoast.ddocs.enabled', true)) {
            $this->app->bind(DocumentRanker::class, fn($app) => new DDocsRanker($this->pageSearch($app)));
        }
    }

    private function pageSearch($app): PageSearch
    {
        $config = $app['config']['aevoast'];
        $format = $config['output']['format'] ?? 'bin';

        // Somebody is typing: ask once and briefly, and leave an embedder that failed alone for a minute.
        $embedder = EmbedderFactory::make(['request' => ['timeout' => $config['ddocs']['timeout'] ?? 10, 'retries' => 0]] + $config);
        // Ollama costs nothing per question, wherever it runs (a container name counts as remote).
        $paid = $embedder->getDriver() !== 'ollama' && $embedder->isRemote();
        if (($paid && !($config['ddocs']['remote'] ?? false)) || $app['cache']->get('aevoast.embedder_down')) {
            $embedder = null;
        }

        return new PageSearch(
            base_path($config['output']['path'] ?? '.ast') . "/merged.embeddings.{$format}",
            $embedder,
            array_column($app->make(SourceDiscovery::class)->docsPaths(base_path()), 'path', 'name'),
            (float) ($config['search']['vector_weight'] ?? 1.0),
            (float) ($config['search']['lexical_weight'] ?? 0.3),
            fn() => $app['cache']->put('aevoast.embedder_down', true, 60),
        );
    }
}
