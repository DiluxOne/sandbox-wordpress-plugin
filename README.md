# DiluxOne Sandbox
\nMerge queue test 2 (DiluxOne/.github#451).

A toy WordPress plugin where [DiluxOne's shared workflows](https://github.com/DiluxOne/.github) are proved end to end (DiluxOne/.github#287, item 12) before a version of them reaches a real plugin. Nothing here is published: its release runs as a rehearsal.

`make pre-pr` runs what CI runs.

Merge queue test 1 (DiluxOne/.github#451).

<!-- dx:dev-build:start (kept in step by DiluxOne/.github, scripts/sync-repos.py; edit it there: kinds/wordpress-plugin/readme-block.md) -->
## Development build

Every push to `main` publishes a **development build** of this plugin: a zip of the plugin as it is on `main`, versioned `X.Y.Z-dev.N`, on this repository's Releases page under the tag `dev`. It is a pre-release, not on wordpress.org, and replaced by the next push.

To try it, download the zip from that release, then in WordPress go to *Plugins → Add New → Upload Plugin*. Once `X.Y.Z` is published on wordpress.org, WordPress offers the site that release as its update, as for any other plugin. How DiluxOne tries its development builds before a release: [DiluxOne/.github, `docs/plugin-releases.md`](https://github.com/DiluxOne/.github/blob/main/docs/plugin-releases.md#development-builds-and-how-diluxones-own-sites-use-them).
<!-- dx:dev-build:end -->
