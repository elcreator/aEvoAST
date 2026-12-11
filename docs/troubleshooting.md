# Common problems

| You see | What it means |
|---|---|
| `No sources found` | Run it from the Evo `core` folder. Also check `config/aevoast.php` (`local_paths`, `docs_paths`). |
| `ollama embedder is not available` | Ollama isn't running or the model isn't pulled: `ollama pull bge-m3`. The tool continues with keyword search. |
| `The index was built with X but the configured embedder is Y` | An index only works with the model that made it. Either set the config back, or rebuild: `php artisan ast:parse --force && php artisan ast:merge`. |
| `Embeddings file not found` | Run `ast:pull` (or `ast:parse`) and then `ast:merge` first. |
| `There is no published index for index-...` | Nobody has published an index for your exact Evolution CMS version. Try a neighbouring one with `--tag=`, or build with `ast:parse`. |
| `... does not match its checksum: not installed` | The download was damaged or tampered with. Run `ast:pull` again; if it keeps happening, build locally. |
| `Corrupt index ...` | An index file is cut off or damaged. `ast:parse --force` rebuilds it, `ast:pull` fetches it again. |
| `GitHub refused the request ... rate limit` | Set `AST_PULL_TOKEN` to a GitHub token (no scopes needed), or wait. |
| Results look unrelated | Rephrase using the words a method would use. Check `ast:status` that the source you expect is listed. |
| Out of memory on a large project | Give PHP more: `php -d memory_limit=1G artisan ast:parse`. Or skip extras you don't need (`extra_vendors`) / parse one source at a time with `--source=`. |

## See it in action

[![Common messages before anything is indexed](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/17-errors-before-index.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/17-errors-before-index.mp4)

[![Common messages about the index itself](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/18-errors-index.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/18-errors-index.mp4)
