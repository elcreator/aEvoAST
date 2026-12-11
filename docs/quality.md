# Measuring quality

20 questions about Evo's own API ("clear the cache", "fire a plugin event", ...), each with the method or documentation page that answers it (`eval/queries.json`, `eval/run.php`). Evolution CMS 3.5.9 core and the docs repository at commit `83d4310`.

## See it in action

[![Search modes without Ollama](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/16-search-modes.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/16-search-modes.mp4)

| Code (2,709 methods) | right method in top 5 | in top 10 | mean reciprocal rank |
|---|---|---|---|
| keywords only | 9 | 13 | 0.37 |
| `nomic-embed-text` vectors only | 9 | 12 | 0.27 |
| `bge-m3` vectors only | 15 | 16 | 0.38 |
| **`bge-m3` + keywords (default)** | 14 | **17** | **0.52** |

| Documentation (2,083 sections, half Russian) | right page in top 5 | in top 10 | MRR |
|---|---|---|---|
| keywords only | 9 | 9 | 0.35 |
| `nomic-embed-text` vectors only | 4 | 4 | 0.15 |
| **`bge-m3` vectors only** | **15** | 16 | **0.61** |
| `bge-m3` + keywords (default) | 12 | 16 | 0.52 |

What to take from it: the model matters most; on top of a good model, keywords add the exact-name matches vectors blur (code), but only help documentation a little, so for docs `--mode=vector` can be the better choice. The set is small (20 questions) and written by the maintainers, so read the table as a direction, not a score. On documentation a page counts as right if it mentions the method's name; pages that explain the topic without naming it are marked wrong, which understates every row.

## Running the measurement yourself

`eval/run.php` reports hit@1/5/10 and MRR for vector, keyword and hybrid search, with and without documentation (`--model=bge-m3`, `--only=docs`, `--prefix=0`):

```bash
php eval/run.php --code=core/src --docs=/path/to/docs/en --ollama=http://localhost:11434
```

It needs Ollama and a few minutes the first time (vectors are cached). Change the chunker or the model, run it again, and only then believe the change helped.
