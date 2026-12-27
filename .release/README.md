# Commit and release standard

Use `<emoji> <Type>: <concise imperative English summary>`. The release tools
and note categories follow [Laravel QR Decoder](https://github.com/mapo-89/laravel-qr-decoder/tree/3ba1bf28e675572c18293213ce81023c3d720ba7/.release).
See the [tooling license](LICENSE.md) for attribution.

## Release branches

Start feature branches from the current `main`. Squash each reviewed feature
into the authorized `release/X.Y.Z` branch using a categorized commit. Direct
categorized commits on the release branch are also supported. Use
`💥 Breaking:` for compatibility removals. Ordinary work commits leave
`CHANGELOG.md` and package version metadata alone.

The release PR targets `main` and stays in draft while collecting changes.
The [application workflow](../.github/workflows/testing.yml) runs the full
Laravel matrix at both dependency profiles and audits the resolved packages.
The [release policy workflow](../.github/workflows/release-policy.yml) checks
commit titles, release PR structure and the tooling tests. Both workflows run
with read-only repository permissions and require no private CI dependencies.

## Read-only release notes preview

Run from the repository root with Node.js 24.

```bash
node .release/release.mjs notes --version 2.0.0 --ref HEAD
node --test .release/*.test.mjs
```

The configuration records the published upstream `v1.0.4` commit as the
starting point for release notes while the fork has no tags. Subsequent
ancestor tags take precedence. This preserves the existing release history
even if the previous release tag is absent from the checkout. The output
uses the shared categories and commit titles. No manual notes file is used.

## Prepare an explicitly authorized release

Start from an up-to-date local `main` and a clean checkout after the release
version has been approved.

```bash
node .release/branches.mjs start --version 2.0.0
```

After collecting the reviewed scope, push the release branch and open a draft
release PR when those actions have been authorized. Wait for successful
`testing.yml` and `release-policy.yml` PR runs on the exact implementation SHA.
Keep local `main` current and the release checkout clean. The preparation
command uses an authenticated GitHub CLI with read access to repository Actions.

```bash
node .release/branches.mjs prepare
```

Run preparation once when the release scope is final. It generates the changelog
entry from commits and creates the local metadata commit. Composer versions
come from Git tags, so the manifest needs no version field. Once authorized,
push the prepared commit and mark the PR ready for review. Require successful
runs of both workflows on that exact SHA and review approval before merging.
Further implementation changes require fresh CI and renewed preparation at
finalization.

An authorized release merge goes through the reviewed PR as a merge commit
titled `🚀 Release: X.Y.Z`. A later release tag must identify that merge
commit. After publication is authorized, register
`mapo-89/laravel-sevdesk-api` on Packagist using this repository as its source.
The [upstream package](https://packagist.org/packages/exlo89/laravel-sevdesk-api)
has its own Packagist entry.
