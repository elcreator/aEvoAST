# Videos

aEvoAST in a real Evolution CMS 3.5.12 (Docker, PHP 8.4, sqlite), driving the `ast:*` artisan commands in a web terminal.
There is **no Ollama** on the recording machine, so the clips use the keyword path (`ast:parse --no-embeddings`,
`--mode=lexical`). Click a clip for the MP4. The files live in
[elcreator/videoassets](https://github.com/elcreator/videoassets/tree/main/aEvoAST), where
[the gallery](https://github.com/elcreator/videoassets/blob/main/aEvoAST/README.md) also has screenshots.

## Building the index

See the [quick start](../README.md#quick-start-about-10-minutes).

### Status before anything is indexed
`ast:status` shows the embedder (no Ollama here), the sources it found (core, the DocLister extra, your own code) and that nothing is indexed yet.

[![Status before anything is indexed](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/01-status.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/01-status.mp4)

### Parse the project into a keyword-only index
`ast:parse --no-embeddings` reads core, extras and your own code into symbol maps and keyword-only chunk files in `core/storage/ast-cache`.

[![Parse the project into a keyword-only index](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/02-parse-keyword-only.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/02-parse-keyword-only.mp4)

### Re-index only your own code (--layer=local)
After you add a snippet class, `ast:parse --layer=local` re-reads only your code (it needs `--force` here, a known issue), and after a merge the new method is searchable.

[![Re-index only your own code (--layer=local)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/03-parse-local-layer.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/03-parse-local-layer.mp4)

### Merge everything into one project index
`ast:merge` builds the project index in `core/.ast/`, counts the chunks your code overrides, and `--active-only --output=` writes a copy that keeps only the winners.

[![Merge everything into one project index](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/04-merge.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/04-merge.mp4)

## Searching

See [Searching](searching.md) and [Layers](architecture.md#layers).

### Search in plain English and read the results
`ast:search "run a snippet by name from PHP"` finds `Core::runSnippet`, and the captions explain the signature, the `[layer:source]` tag, the score and the file.

[![Search in plain English and read the results](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/05-search-and-read-results.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/05-search-and-read-results.mp4)

### Limit results with --top and --layer
`--top` sets how many results you get, and `--layer=local` or `--layer=extra` limits the search to your own code or to installed extras.

[![Limit results with --top and --layer](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/06-search-top-and-layer.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/06-search-top-and-layer.mp4)

### Search one source with --source
`--source=` limits the search to one source, such as your snippets folder or the DocLister package.

[![Search one source with --source](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/07-search-source.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/07-search-source.mp4)

### See what you override with --include-overridden
Your patched copy of `Mail::Send()` replaces core's in the results, and `--include-overridden` shows the core original marked `[OVERRIDDEN]`.

[![See what you override with --include-overridden](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/08-overrides.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/08-overrides.mp4)

### Search modes without Ollama
Without Ollama, the default hybrid mode falls back to keyword search, while `--mode=vector` refuses to run.

[![Search modes without Ollama](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/16-search-modes.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/16-search-modes.mp4)

## The documentation layer

See [Add the documentation](searching.md#add-the-documentation).

### Add the documentation layer
`ast:parse --path=… --layer=docs --name=evo-docs --lang=en` adds 2,084 sections of the Evolution CMS docs, and results then come as separate Code and Documentation lists.

[![Add the documentation layer](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/09-docs-layer.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/09-docs-layer.mp4)

### Configure the docs once with docs_paths
After you list the docs in `docs_paths` in `config/aevoast.php` and clear Evolution's config cache, `ast:status` shows `evo-docs` as a docs source.

[![Configure the docs once with docs_paths](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/10-docs-config.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/10-docs-config.mp4)

### Filter documentation by language with --lang
About half of the `en/` docs folder is still in Russian, so those sections are marked `in RU`, and `--lang=en` keeps only the English ones.

[![Filter documentation by language with --lang](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/11-search-lang.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/11-search-lang.mp4)

## Download instead of building

See [ast:pull](pull.md).

### ast:pull when there is no index for your version
This 3.5.12 tree reports version 3.5.11, so `ast:pull` finds no `index-3.5.11` release and says so, listing the releases that do exist.

[![ast:pull when there is no index for your version](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/14-pull-no-index.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/14-pull-no-index.mp4)

### ast:pull a neighbouring release (--tag, --merge)
`ast:pull --tag=index-3.5.12 --merge` downloads and verifies a neighbouring release, and `--no-docs`, `--source=` and `--docs=` choose what to take without downloading unchanged files again.

[![ast:pull a neighbouring release (--tag, --merge)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/15-pull-tag-and-merge.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/15-pull-tag-and-merge.mp4)

## Index files and AI assistants

See [The index file](architecture.md#the-index-file) and [Using it with an AI assistant](ai-assistants.md).

### Look inside with --format=json
`--format=json` writes a chunk file you can read, and `ast:merge` and `ast:search` work with that format too.

[![Look inside with --format=json](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/12-format-json.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/12-format-json.mp4)

### Use it with an AI assistant
For AI assistants: the `merged.symbols.json` API map, a `CLAUDE.md`/`AGENTS.md` rule that has a terminal assistant look methods up, and search results you can copy and paste into a question.

[![Use it with an AI assistant](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/13-symbols-for-ai.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/13-symbols-for-ai.mp4)

## Common problems

See [Common problems](troubleshooting.md).

### Common messages before anything is indexed
The messages you get before anything is indexed: searching before a merge, merging before a parse, an unknown `--source`, and parsing without Ollama.

[![Common messages before anything is indexed](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/17-errors-before-index.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/17-errors-before-index.mp4)

### Common messages about the index itself
The messages about the index itself: a wrong `--mode`, vector search on a keyword-only index, an index or published release built with another model, and a corrupt file.

[![Common messages about the index itself](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/18-errors-index.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/18-errors-index.mp4)
