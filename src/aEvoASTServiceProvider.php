<?php

namespace Elcreator\aEvoAST;

use Illuminate\Support\ServiceProvider;
use Elcreator\aEvoAST\Commands\AstParseCommand;
use Elcreator\aEvoAST\Commands\AstPullCommand;
use Elcreator\aEvoAST\Commands\AstMergeCommand;
use Elcreator\aEvoAST\Commands\AstSearchCommand;
use Elcreator\aEvoAST\Commands\AstStatusCommand;
use Elcreator\aEvoAST\Embeddings\Embedder;
use Elcreator\aEvoAST\Embeddings\EmbedderFactory;
use Elcreator\aEvoAST\Parsers\SymbolMapParser;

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
    }
}
