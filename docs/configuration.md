# Configuration

Publish and edit `config/aevoast.php`:

## See it in action

[![Configure the docs once with docs_paths](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/10-docs-config.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/10-docs-config.mp4)

```bash
php artisan vendor:publish --provider="Elcreator\aEvoAST\aEvoASTServiceProvider"
```

```php
return [
    'embedder'      => env('AST_EMBEDDER', 'ollama'),   // 'ollama' or 'openai'
    'ollama'        => ['url' => 'http://localhost:11434', 'model' => 'bge-m3'],
    'search'        => ['vector_weight' => 1.0, 'lexical_weight' => 0.3],   // how hybrid search weighs the two
    'output'        => ['path' => '.ast', 'format' => 'bin'],       // 'bin' (default), 'json' or 'csv'
    'pull'          => ['repo' => 'elcreator/aEvoAST', 'docs_langs' => ['en']],   // ast:pull
    'auto_extras'   => true,                  // find installed packages made for Evolution CMS
    'extra_vendors' => ['evolution-cms-extras', 'seiger'],   // plus everything of these vendors
    'local_paths'   => ['assets/snippets', 'assets/plugins', 'assets/modules', 'core/custom'],
    'auto_docs'     => true,                  // docs of dDocs and of installed packages
    'docs_langs'    => ['en'],                // their languages: en, uk, ru, pl, de, fr
    'docs_paths'    => [],                    // your own folders, see "The documentation"
    'chunk_by'      => 'method',              // 'method', 'class' or 'file'
];
```

## Embedders

Ollama is the default. Any OpenAI-compatible `/embeddings` endpoint (OpenAI, a gateway, OpenRouter, LM Studio, llama.cpp) works too, for machines that can't run Ollama:

```env
AST_EMBEDDER=openai
AST_OPENAI_URL=https://api.openai.com/v1
AST_OPENAI_KEY=sk-...
AST_OPENAI_MODEL=text-embedding-3-small
```

- Vectors from different models can't be compared. Each embeddings file records its model; `ast:parse` rebuilds a cache made by another model, `ast:merge` refuses to mix models, `ast:search` refuses to query an index with a different one.
- A remote endpoint never receives the `local` layer unless `AST_ALLOW_REMOTE_LOCAL=true`.
- Code and documentation of packages that are not from Packagist (a path or private repository) count as your own too and stay local the same way. Those of any other package are sent.
- `vendor/` and `node_modules/` folders inside a source are skipped, and so is the `tests/` folder of an extra.
