# Searching

## See it in action

[![Search in plain English and read the results](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/05-search-and-read-results.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/05-search-and-read-results.mp4)

[![Limit results with --top and --layer](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/06-search-top-and-layer.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/06-search-top-and-layer.mp4)

## Reading the results

```
#1 (vector 0.661, keywords 17.16) [core:evolution-cms]
   EvolutionCMS\Core::hasPermission($pm, $context = …) [public] - Returns 1 if user has the currect permission
   core/src/Core.php
```

- `EvolutionCMS\Core::hasPermission(...)` is the method, with its parameters (`= …` means optional) and the one-line description from its docblock.
- `[core:evolution-cms]` is where it lives: `core`, an `extra` (like `seiger/slang`), `local` (your code) or `docs`.
- The two numbers are how strongly the *meaning* (`vector`) and the *words* (`keywords`) matched. Don't compare them across searches; they only order the results of one search.
- The last line is the file.

**Results are suggestions, not answers.** The best match is sometimes #3, and sometimes a question simply isn't in the index. Skim the first few, then open the file. Try rephrasing with the words the method would use: "delete cache" and "clear the cache" can rank differently.

## Add the documentation

Code tells you *what exists*; the docs tell you *how to use it*. Clone the [Evolution CMS documentation](https://github.com/evolution-cms/docs) next to your project, then either index it once:

```bash
git clone https://github.com/evolution-cms/docs
php artisan ast:parse --path=/path/to/docs/en --layer=docs --name=evo-docs --lang=en
php artisan ast:merge
```

or list it in `config/aevoast.php` so a plain `ast:parse` always includes it:

```php
'docs_paths' => [
    ['name' => 'evo-docs', 'path' => '/path/to/docs/en', 'lang' => 'en'],
],
```

Search results then come as two lists, **Code** and **Documentation**, so a page of prose never pushes the method you need off the screen. The docs repository keeps one folder per language: add one entry per language you want searched.

**Heads-up: the `en/` folder is not fully English yet.** When this was measured (docs commit `83d4310`, February 2026), about half of its sections (992 of 2,083) were still written in Russian, including much of the developer and extras documentation. The `ru/` and `ua/` folders are more complete. So aEvoAST detects the language of every section itself instead of trusting the folder name, and marks results that are not English:

```
#2 [docs:evo-docs in RU]
   Developers > API > runSnippet
   ...
```

- `--lang=en` shows only English documentation (code is always searched): `php artisan ast:search "clear the cache" --lang=en`
- If you read Russian or Ukrainian, index those folders too, with their own entries in `docs_paths`.
- English questions find Russian pages thanks to the multilingual default model (`bge-m3`). With the English-only `nomic-embed-text` they mostly don't: it found the right page in the top 5 for 4 of 20 test questions, `bge-m3` for 15. Keyword search can't bridge languages at all (it still matches identifiers and code such as `clearCache`).

## No Ollama: keyword search only

Without Ollama, the index still works. Build it without embeddings:

```bash
php artisan ast:parse --no-embeddings
php artisan ast:merge
php artisan ast:search "send an email" --mode=lexical
```

Keyword search splits names into words (`clearCache` becomes "clear cache") and matches them against your question and each method's docblock summary:

```
#1 [core:evolution-cms]  EvolutionCMS\ManagerTheme::sendRepairMail($email, $hash, $mode) ...
#2 [core:evolution-cms]  EvolutionCMS\Mail::Send() [public] - Create a message and send it.
```

It misses questions that share no words with the method or its description, which the AI model can still catch. If you add Ollama later, run `ast:parse` again: the keyword-only cache is replaced.
