# Commands

| Command | What it does |
|---|---|
| `ast:pull` | Download the ready-made index of Evolution CMS and its docs. `--tag=`, `--docs=en,ru`, `--no-docs`, `--source=`, `--merge` |
| `ast:parse` | Read sources into symbols and chunks (+ embeddings). `--source=`, `--layer=`, `--path= --name=`, `--lang=`, `--no-embeddings`, `--force`, `--format=bin\|json\|csv` |
| `ast:merge` | Combine all cached sources into `core/.ast/`. `--active-only`, `--output=`, `--format=bin\|json\|csv` |
| `ast:search "<question>"` | Search the merged index. `--top=`, `--mode=hybrid\|vector\|lexical`, `--layer=`, `--lang=`, `--source=`, `--include-overridden`, `--input=` |
| `ast:status` | Embedder, discovered sources, cache and index state |
