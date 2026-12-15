# OpenProfile Cards for WordPress

Show up-to-date public [OpenProfile](https://github.com/OpenProfile-id/openprofile) profiles in a Gutenberg block, an author box or a shortcode. This plugin has its own version and release cycle. It works with openprofile.id or a self-hosted OpenProfile instance.

## Install

1. Download the **openprofile-cards** ZIP from a [successful workflow run](https://github.com/OpenProfile-id/openprofile-wordpress/actions/workflows/plugin.yml) or a [plugin release](https://github.com/OpenProfile-id/openprofile-wordpress/releases). GitHub’s source archive includes development files. The installable ZIP contains only the plugin directory.
2. In WordPress, open **Plugins → Add Plugin → Upload Plugin**, select the ZIP and activate **OpenProfile Cards**.
3. Under **Settings → OpenProfile**, choose the server, enable profile requests and test with a published profile.
4. Insert an **OpenProfile** block and enter the username, stable profile ID or profile URL. You can also use a shortcode.

```text
[openprofile profile="poolie" theme="paper" profilelink="1"]
```

Replace the example username with a published profile on your chosen server. The plugin resolves usernames to stable IDs. It refreshes cached public fields on demand, by default after 15 minutes. A full-page cache can delay what readers see.

Requires WordPress 6.6 or later and PHP 7.4 or later. See the [plugin guide](openprofile-cards/readme.txt) for author boxes, available themes, field controls, network requests and caching.

## Development

The plugin lives in `openprofile-cards/`. No frontend build is required. Run the following from the repository root with Git, PHP, Node.js and unzip available.

```sh
php tests/references.php
node --check openprofile-cards/block/editor.js
node --check openprofile-cards/includes/settings.js
bash bin/package.sh
```

The packaging script reads the current Git commit and writes `dist/openprofile-cards-<version>.zip`. It checks the plugin header, PHP constant, block metadata and WordPress stable tag. Commit changes to the plugin before packaging.

## Release process

GitHub Actions checks PHP 7.4 and 8.4 and saves the installable ZIP as a workflow artifact. When publishing a GitHub release, use a matching tag such as `v1.0.0`. After the checks pass, the release job attaches the plugin ZIP. Publishing to WordPress.org and updating installed sites are separate steps.
