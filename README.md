# elcreator/aEvoAST

**aEvoAST helps Evolution CMS developers and their AI assistants find the real methods and documentation pages that answer a plain-English question by hybrid keyword and vector search over an index of core, extras and your own code.**

```bash
php artisan ast:search "check if the manager user has a permission"
```

```
#1 [core:evolution-cms]
   EvolutionCMS\Core::hasPermission($pm, $context = …) [public] - Returns 1 if user has the currect permission
   core/src/Core.php
```

It indexes Evolution CMS itself, the extras you installed, and your own snippets, plugins and modules, and (optionally) the documentation. You don't need to know AI to use it: under the hood it is a search engine over your code, and it works fully offline.

## Features

- Hybrid search: keywords (BM25 over the words in names and summaries) and vectors (cosine similarity) are ranked separately and fused. Works fully offline.
- A ready-made index of Evolution CMS and its documentation, downloaded with `ast:pull` and checked against the release manifest before it is installed.
- Override tracking: when your code overrides core, the winner is shown and the overridden version stays in the index.
- Results come as two lists, **Code** and **Documentation**, and documentation that is not English is marked.
- `merged.symbols.json`, a map of every class and method (signatures only), to hand to an AI assistant.
- The search field of dDocs (the Help of Evolution CMS 3.6) lists the [best matches](docs/searching.md#in-the-manager-the-search-of-ddocs) of this index first.
- With a remote embedding service, your own code is never sent unless you allow it.

## Who is this for?

- **You remember what you want, not what it is called.** "How do I run a snippet from PHP?" `grep` finds nothing; `ast:search` finds `Core::runSnippet`.
- **You use an AI assistant** (Claude, ChatGPT, Cursor, Copilot...) **to write Evo code.** Assistants guess Evo's API from memory and invent methods that don't exist. Give them real signatures from *your* version, and they stop guessing. See [Using it with an AI assistant](docs/ai-assistants.md).
- **You override core in your own code** and want to see what you changed and where.

## Requirements

- Evolution CMS 3.3+
- PHP 8.2+
- [Ollama](https://ollama.com/) with `bge-m3` (optional, recommended): without it, search uses keywords only.

## Quick start (about 10 minutes)

**1. Install**

```bash
cd core
composer require elcreator/aevoast
```

**2. Install Ollama (optional, recommended)**

[Ollama](https://ollama.com/) runs a small AI model *on your computer* that understands what a question means, so a question that doesn't repeat the method's name can still find it. Nothing leaves your machine. Install it, then:

```bash
ollama pull bge-m3
```

`bge-m3` is a 1.2 GB download. It is the default because it understands Russian as well as English (half of the Evolution CMS docs are still Russian) and found the right answer far more often than the lighter `nomic-embed-text` in our [measurements](docs/quality.md). Short on disk or RAM? `ollama pull nomic-embed-text` and set `AST_OLLAMA_MODEL=nomic-embed-text` (English only, 274 MB).

No Ollama? Skip this step. Everything still works with keyword search, only a little less clever ([details](docs/searching.md#no-ollama-keyword-search-only)).

**3. Get the index.** Evolution CMS itself is the same for everybody, so you don't have to analyse it yourself: download the ready-made index (about 22 MB with the English documentation), then add your own code.

```bash
php artisan ast:pull                      # Evolution CMS, for your version
php artisan ast:parse --layer=local       # your own snippets, plugins and modules
php artisan ast:parse --layer=docs        # dDocs (the Help of Evolution CMS 3.6) and docs of installed packages
php artisan ast:merge
```

`ast:pull` looks for a published index matching your Evolution CMS version and your embedding model (see [Download instead of building](docs/pull.md)). If there is none, or you'd rather build it yourself:

```bash
php artisan ast:parse                     # a few minutes the first time, longer with the documentation
php artisan ast:merge
```

`ast:parse` reads the code and turns every class and method into a searchable entry. `ast:merge` puts core, extras, your code and the documentation into one index, `core/.ast/`.

**4. Ask**

```bash
php artisan ast:search "run a snippet by name from PHP"      # finds Core::runSnippet
php artisan ast:search "clear the cache"                      # code and the documentation page
php artisan ast:search "send an email"
```

That's it. Add `--top=20` for more results, `--layer=local` to look only at your own code.

## Keep it up to date

| You did | Run |
|---|---|
| Wrote or changed your own code | `php artisan ast:parse --layer=local` then `ast:merge` |
| Updated Evolution CMS | `php artisan ast:pull` (the new version's index) then `ast:merge`, or `ast:parse` then `ast:merge` to build it |
| Updated an extra (`composer update`) | `php artisan ast:parse` then `ast:merge` (only changed versions are re-read) |
| Switched embedding model | `php artisan ast:parse --force` then `ast:merge` |
| Not sure what state things are in | `php artisan ast:status` |

## Privacy

By default everything runs on your computer. If you point aEvoAST at a *remote* embedding service (see [Embedders](docs/configuration.md#embedders)), your **own code (layer `local`) is never sent** unless you explicitly set `AST_ALLOW_REMOTE_LOCAL=true`. Open-source core, extras and docs may be sent.

## Documentation

- [Searching](docs/searching.md): reading the results, the documentation, keyword search without Ollama
- [Download instead of building](docs/pull.md): `ast:pull` and the published indexes
- [Using it with an AI assistant](docs/ai-assistants.md)
- [Commands](docs/commands.md)
- [Configuration](docs/configuration.md): `config/aevoast.php` and embedders
- [How it works](docs/architecture.md): layers, output files, the index file
- [Measuring quality](docs/quality.md)
- [Common problems](docs/troubleshooting.md)
- [Publishing an index (maintainers)](docs/publishing.md)

## Videos

All 18 demo clips, by topic: [docs/videos.md](docs/videos.md).

[![Search in plain English and read the results](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/05-search-and-read-results.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/05-search-and-read-results.mp4)

## Development

```bash
composer install
composer test
```

## License

MIT
