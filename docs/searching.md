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

## The documentation

Code tells you *what exists*; the docs tell you *how to use it*. A plain `ast:parse` indexes the documentation that installed packages bring. In Evolution CMS 3.6 that includes **dDocs**, the pages the manager opens under Help, so a search and the Help menu give the same answers.

```bash
php artisan ast:parse --layer=docs      # only the documentation
php artisan ast:merge
```

English pages are taken by default. For others set `docs_langs` in `config/aevoast.php`, such as `['en', 'uk']`; each language takes as long again to embed. A package without your language gives its English pages. If a package sorts its docs by language, only those folders are read. Turn all of this off with `'auto_docs' => false`.

Add folders of your own with `docs_paths`:

```php
'docs_paths' => [
    ['name' => 'handbook', 'path' => '/path/to/handbook', 'lang' => 'en'],
],
```

Results come in separate lists, most trustworthy first:

1. **Code**: what is really installed. Where a page says otherwise, the code is right.
2. **Documentation**: dDocs, installed packages and your own folders.
3. **Old documentation**: docs.evo.im, at most three pages when current documentation has an answer.

### The old documentation (docs.evo.im)

[docs.evo.im](https://github.com/evolution-cms/docs) is out of date and mostly helps those who know older versions. `ast:pull` takes it only on sites without dDocs, or if you ask with `--docs=en`. If you index a checkout yourself, name it `evo-docs` (or `evo-docs-ru`): the name is how a search knows to list it last.

Its `en/` folder is partly Russian: when this was measured (docs commit `83d4310`, February 2026), 992 of its 2,083 sections were. So aEvoAST detects Russian and Ukrainian in every section instead of trusting the folder name, and marks results that are not English:

```
#2 [docs:evo-docs in RU]
   Developers > API > runSnippet
   ...
```

- `--lang=en` shows only English documentation (code is always searched): `php artisan ast:search "clear the cache" --lang=en`
- English questions find Russian pages thanks to the multilingual default model (`bge-m3`). With the English-only `nomic-embed-text` they mostly don't: it found the right page in the top 5 for 4 of 20 test questions, `bge-m3` for 15. Keyword search can't bridge languages at all (it still matches identifiers and code such as `clearCache`).

## In the manager: the search of dDocs

dDocs, the Help of Evolution CMS 3.6, has a search field that finds the text as it is typed. With aEvoAST installed and an index merged (`ast:parse`, `ast:merge`), the same field first lists up to eight best matches of this index, so a question finds its page. It needs a dDocs version with the `DocumentRanker` contract; there is nothing to switch on.

- Only pages dDocs shows are listed: no code, and no docs.evo.im.
- The English index also answers for translated pages: a question in Ukrainian opens the Ukrainian page.
- Pages written or changed after the last `ast:parse` are found by dDocs' own search, below the best matches.
- A question goes to the embedder at each pause in typing. If it doesn't answer within 10 seconds, keywords do, and it is left alone for a minute. The first question after a few idle minutes takes longer, while Ollama loads the model. A remote OpenAI-compatible service is not used here unless `AST_DDOCS_REMOTE=true`: every pause would be a request you may pay for.
- Keywords are English only. Without an embedder, a question in another language is left to dDocs' own search.

`AST_DDOCS_SEARCH=false` turns it off, `AST_DDOCS_TIMEOUT` changes the 10 seconds (give Ollama time to load the model: cut off, it starts over).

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
