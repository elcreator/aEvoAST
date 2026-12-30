# Download instead of building

Building the index of Evolution CMS means embedding a few thousand methods and, with the docs, a few thousand more sections: minutes of work on a fast machine with Ollama, which not everyone has. The same index is published once per Evolution CMS release as a GitHub release (`index-3.5.9`), and `ast:pull` fetches it:

## See it in action

[![ast:pull when there is no index for your version](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/14-pull-no-index.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/14-pull-no-index.mp4)

[![ast:pull a neighbouring release (--tag, --merge)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/15-pull-tag-and-merge.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aEvoAST/15-pull-tag-and-merge.mp4)

```bash
php artisan ast:pull                    # the index for your Evolution CMS version, plus the English docs.evo.im if the site has no dDocs
php artisan ast:pull --docs=en,ru       # more documentation languages
php artisan ast:pull --no-docs          # code only
php artisan ast:pull --tag=index-3.5.8  # a specific release (a neighbouring version is mostly right)
php artisan ast:pull --merge            # and run ast:merge straight away
```

What you need to know:

- **It fits your setup or it isn't taken.** An index only works with the model that made it. The published ones use `bge-m3`; if you've configured another model, `ast:pull` says so and takes nothing, and you build with `ast:parse`.
- **Nothing is trusted until checked.** Every file's size and SHA-256 are compared with the release's `manifest.json`, then the file itself is validated (right model, right number of vectors, not truncated) before it goes into the cache. A file that fails is not installed.
- **Your own code is never in it.** Add it with `ast:parse --layer=local`, as in the [quick start](../README.md#quick-start-about-10-minutes). Nothing about your project is uploaded by any of this.
- **It is a plain cache.** The downloaded files sit in `core/storage/ast-cache/` named exactly as `ast:parse` would name them, so `ast:parse` treats them as up to date and `ast:merge` picks them up. Running `ast:pull` again downloads only what changed.
- Behind a rate limit or a private mirror? `AST_PULL_TOKEN` (a GitHub token, sent to the API only), `AST_PULL_REPO` and `AST_PULL_API` change where it looks.

If you see `There is no published index for index-<version>`, nobody has published one for your exact version yet; the message lists the ones that exist.
