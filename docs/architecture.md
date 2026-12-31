# How it works

1. **Parse**: `nikic/php-parser` extracts class, method and function signatures plus the first sentence of each docblock (no bodies).
2. **Chunk**: one entry per method (or per class/file via `chunk_by`); documentation is cut by heading.
3. **Embed** *(optional)*: each chunk becomes a vector that captures its meaning.
4. **Merge**: core, extras, your code and docs go into one index, with override tracking.
5. **Search**: keywords (BM25 over the words in names and summaries) and vectors (cosine similarity) are ranked separately and fused.

`--mode=hybrid` (default) uses both, `vector` or `lexical` only one. Signatures alone embed poorly and names alone miss paraphrases, so the fusion is better than either.

## Layers

| Layer | Priority | What |
|---|---|---|
| `core` | 0 (lowest) | Evolution CMS itself |
| `extra` | 1 | Installed packages made for Evolution CMS, by their Composer type or requirements |
| `local` | 2 (highest) | Your snippets, plugins, modules, `core/custom` |
| `docs` | n/a | Documentation sections (never overrides code) |

When the same class or method exists in several layers, the **highest layer wins**; lower versions are kept and marked `overridden`, so you (and an assistant) can see what you changed.

## Output files

```
core/storage/ast-cache/                      # per-source cache
  evolution-cms_3.5.9.symbols.json           # compact symbol map (readable)
  evolution-cms_3.5.9.embeddings.bin         # chunks + vectors, binary
  evo-docs.embeddings.bin                    # the documentation
  pulled.json                                # what ast:pull installed, from which release
core/.ast/                                   # merged project index
  merged.symbols.json
  merged.embeddings.bin
```

## The index file

`*.embeddings.bin` is a small binary format: a header (model, vector size, counts), the chunks (compressed JSON lines), and the vectors as raw 32-bit floats. Compared with the same index as JSON it is about a fifth of the size (the Evolution CMS core with 1,024-number vectors: 11 MB against 58 MB) and several times quicker to read (measured: 4,800 chunks in 0.6 s, against 1.1 s for only 2,700 chunks of JSON). Either way it is read one chunk at a time, so a search stays around 20 MB of PHP memory however large the index. The header says how long every part is, and a file whose parts don't add up is refused, since these files can come from a download.

Want to look inside? Build with `--format=json` (one chunk per line, readable) or read the symbol maps, which are always JSON. Set `AST_OUTPUT_FORMAT` to change the default.
