# Commands

| Command | What it does |
|---|---|
| `ast:pull` | Download the ready-made index of Evolution CMS and its docs. `--tag=`, `--docs=en,ru`, `--no-docs`, `--source=`, `--merge` |
| `ast:parse` | Read sources into symbols and chunks (+ embeddings). `--source=`, `--layer=`, `--path= --name=`, `--lang=`, `--no-embeddings`, `--force`, `--format=bin\|json\|csv` |
| `ast:merge` | Combine all cached sources into `core/.ast/`. `--active-only`, `--output=`, `--format=bin\|json\|csv` |
| `ast:search "<question>"` | Search the merged index. `--top=`, `--mode=hybrid\|vector\|lexical`, `--layer=`, `--lang=`, `--source=`, `--include-overridden`, `--input=` |
| `ast:status` | Embedder, discovered sources, cache and index state |

## See it in action

[![Status before anything is indexed](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/01-status.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/01-status.mp4)

[![Parse the project into a keyword-only index](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/02-parse-keyword-only.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/02-parse-keyword-only.mp4)

[![Merge everything into one project index](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/04-merge.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/04-merge.mp4)
