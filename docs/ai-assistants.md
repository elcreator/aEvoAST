# Using it with an AI assistant

aEvoAST is not an AI and sends nothing anywhere. It is the *lookup* that makes an assistant's answers correct. Three ways to use it, easiest first.

## See it in action

[![Use it with an AI assistant](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/13-symbols-for-ai.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/13-symbols-for-ai.mp4)

**1. Copy-paste.** Search, then paste the relevant lines into your question:

```bash
php artisan ast:search "get template variable values of a document" --top=5
```

> *Using these Evolution CMS methods: `Core::getTemplateVars($idnames, $fields, $docid, ...)`, `Core::getTemplateVarOutput(...)`. Write a snippet that prints the "price" TV of document 42.*

**2. Let the assistant run it.** Assistants that work in your terminal (Claude Code, Codex, Cursor's agent...) can run `ast:search` themselves. Tell them once, in the instruction file they read (`CLAUDE.md`, `AGENTS.md`, `.cursorrules`...):

```markdown
## Evolution CMS API
Before using any Evolution CMS method, class or event, look it up instead of guessing:
`cd core && php artisan ast:search "<what you need, in plain English>"`
Use only signatures that appear in the results. Documentation hits explain usage; where they disagree with the code, the code is right. "Old documentation" is out of date: only a hint.
```

**3. Give it the whole map.** `core/.ast/merged.symbols.json` lists every class and method (signatures only, no bodies). It is small enough to attach to a chat or to put in an assistant's context as a reference.

Your own code overriding core? The index keeps both: the winner is shown, the overridden version is hidden unless you pass `--include-overridden`. See [Layers](architecture.md#layers).
