# AGENTS.md

Development and delivery guidelines for this project. Follow them for every change.

## Development: TDD

We use TDD to develop features and fix bugs:

1. Write a failing test first (red).
2. Write the minimum code that makes it pass (green).
3. Refactor while keeping the tests green.

Never write production code without a failing test that justifies it. Tests must not hit the network or
run external programs (the only exception is `ProcCommandRunner`, a thin adapter tested with the PHP binary itself): depend on the small interfaces (`HttpClient`, `CommandRunner`, `FileFetcher`,
`LinkFinder`, `DownloadLinkSource`) and use the fakes in `tests/Fakes/`.

Run the tests with:

```
composer install
vendor/bin/phpunit
```

## Delivery: small increments as a zip

Deliveries are made by providing small increments:

- A zip file containing **all the created and edited files**, even if there is only one file,
  each sitting at its correct path relative to the project root.
- The zip contains only created/edited files, never the whole project or `vendor/`.
- In the chat, print the list of `rm` commands needed to delete the files or folders that must be
  removed to deliver the feature (if any). If nothing has to be deleted, say so explicitly.

Example:

```
rm src/OldFile.php
rm -r old-folder
```

Keep each increment small and focused on a single feature or fix.
