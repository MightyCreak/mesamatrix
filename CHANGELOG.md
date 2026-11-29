<!-- markdownlint-configure-file { "MD024": { "siblings_only": true } } -->

# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Each version matches a `v*` tag, created on the commit that changed the version
number in `config/config.default.php`.

## [Unreleased]

### Added

- `mesamatrixctl` sends a `Mesamatrix-LinkChecker` user agent when checking
  extension URLs, with a page explaining what the bot is.
- PHPStan static analysis, also run in the CI.

### Changed

- **Breaking:** minimum PHP version is now 8.4.
- The pages are rendered from Twig templates (new `templates/` directory).
- `mesamatrixctl` only prints warnings and errors by default: use `-v`, `-vv`
  or `-vvv` for more output, or `-q` to silence it. The `log_level` setting
  only applies to the log file.
- The home page is faster to generate: `features.xml` is parsed once per
  request instead of six times, and the matrices and leaderboards no longer
  run one XPath query per extension and driver.
- The `mesamatrixctl` documentation moved to `docs/README.md`.

### Removed

- `nv30` driver tracking.

### Fixed

- Parsing of the `GL_ARB_multi_draw_indirect` support.
- The color of the "Translation" vendor.
- An invalid `features.xml` now returns an HTTP 500 error, instead of a blank
  page with HTTP 200 (home page) or an empty feed being cached (RSS).
- The path is now shown in the warning about a missing default config file.
- The `config.php` example in `CONTRIBUTING.md`, which had no effect.

### Security

- All the HTML output is now escaped: commit subjects, contributor names,
  extension names and links, and driver hints could inject markup into the
  pages.

## [3.2] - 2026-06-30

### Added

- The "Fork me on GitHub" ribbon fades in and out when the screen is too small.

### Changed

- Improved the matrix tables layout.

## [3.1] - 2026-06-29

### Added

- Dark theme, with a toggle button.
- Rusticl OpenCL support, including the optional core features and the
  optional OpenCL 2.x features.
- Links to the Vulkan extensions documentation.
- Warning when an extension link is invalid, with the reason.
- Donation page.
- Matomo analytics.
- New drivers: panvk, pvr, dzn, asahi, hasvk, nvk, iris, crocus, Honeykrisp and
  KosmicKrisp. freedreno, asahi and zink are also tracked for Rusticl.
- Unique identifiers (`guid`) for the RSS items.
- The matrix tables are in a scrollable container, with sticky header rows.
- Docker deployment: `Dockerfile`, `compose.yaml` and a cron script to update
  the data.
- Developer tooling: PHP_CodeSniffer (PSR-12), PHPUnit tests, GitHub CI and an
  `.editorconfig` file.

### Changed

- **Breaking:** the web root moved from `http/` to `public/`, and the sources
  from `lib/` to `src/`.
- **Breaking:** minimum PHP version is now 8.3.
- **Breaking:** the configuration is only read from `config/config.default.php`
  and the optional `config/config.php`.
- The commit history is parsed from the latest commit backwards.
- The drivers details of each API are collapsed in a `<details>` element, and
  the content is aligned to the left.
- The Vulkan and OpenCL extra extensions are merged into their API section.
- The "Emulation" vendor is renamed "Translation", and Asahi is listed under
  Apple.
- Drivers and vendors are sorted alphabetically, with the Software vendor first.
- Score colors use CSS instead of JavaScript.
- Updated the Khronos and Vulkan documentation URLs.
- Improved the detection of valid extension URLs.

### Removed

- The drivers page.
- Drivers: swr, i965 (replaced by iris and crocus) and Clover.
- Parsing of the old `docs/GL3.txt` file.

### Fixed

- Errors when `features.xml` doesn't exist yet.
- The theme switch on the other pages.
- The banner text color in dark mode.
- RSS: more recent items are gathered, and HTML styling tags are removed.
- `mesamatrixctl` on macOS.
- An extension is only compared against the same API.
- PHP deprecation warnings.

## [3.0] - 2021-05-23

### Added

- Vulkan support: parsing, matrix and leaderboard.
- OpenCL support, including the vendor specific extensions.
- Each API has its own leaderboard, ranked by extensions done then by API
  version.
- `parse --regenerate-xml` (`-r`) option, to regenerate the XML from the
  already parsed commits.
- Option to exclude some commits from the parsing.
- New drivers: virgl, etnaviv, v3d, zink, panfrost, v3dv, d3d12, vc4, lima,
  lavapipe, turnip and venus, and the "Emulation" vendor.
- RSS: colorized diffs, and the feed is cached in a file.
- Link to the Matrix room.

### Changed

- **Breaking:** minimum PHP version is now 7.2.
- **Breaking:** the generated file is now `features.xml`, with a new tag
  hierarchy (`api > vendors > vendor > drivers > driver`, etc.).
- Follows the Mesa `main` branch.
- Links point to GitLab instead of cgit.
- `setup` only fetches the last year of the Mesa history.
- RSS only shows the commits from the last year.
- The page styles are reset with Normalize.css.

### Fixed

- Vulkan 1.0 showing a 0% score.
- Highlighting of the OpenGL and Vulkan table columns.
- The footer showing the last update twice.
- The "More..." link of the commits table.

## [2.0] - 2018-05-27

### Added

- Vendors and their drivers.
- Leaderboard, with a score in percentage for each OpenGL version and driver.
- Latest commits of the features file, and an RSS feed of these commits with
  their diffs.
- Modification date of each extension and driver, faded with its age.
- Links to the OpenGL extensions specifications, checked and cached.
- `mesamatrixctl` command-line tool (`setup`, `fetch` and `parse`) and a cron
  script.
- About page and drivers page ("AMD drivers decoder ring").
- Row and column highlighting in the matrix.
- Hints shown as tooltips (jQuery Tipsy).
- Extensions supported outside of the OpenGL versions.
- Extension dependencies.
- New drivers: OpenSWR and freedreno.
- Open Graph data, banner, GitHub ribbon and shortcut icon.
- Logging with Monolog, and Composer for dependency management.

### Changed

- **Breaking:** the license is now AGPL v3 (was GPL v3).
- **Breaking:** the web files are in `http/` and the sources in `lib/`.
- The features file is parsed into an XML file, only for the new commits.
- Parses Mesa's `features.txt` (formerly `GL3.txt`).
- Latest OpenGL versions are displayed first.
- The website is now at mesamatrix.net.

### Removed

- Flattr donations.
- Old drivers.

### Fixed

- Several parsing issues, including OpenGL ES and sub-extensions.
- Drivers with the same score get the same rank.

## [1.0] - 2014-09-03

### Added

- First release: an HTML page showing the OpenGL and OpenGL ES features of each
  Mesa driver, parsed from Mesa's `GL3.txt`.
- Extension status per driver: done, started or not started, with the hints
  from `GL3.txt` in the cell titles.
- Sub-extensions and totals per OpenGL version.
- Last update time, in the visitor's time zone.
- Flattr donations.

[unreleased]: https://github.com/MightyCreak/mesamatrix/compare/v3.2...HEAD
[3.2]: https://github.com/MightyCreak/mesamatrix/compare/v3.1...v3.2
[3.1]: https://github.com/MightyCreak/mesamatrix/compare/v3.0...v3.1
[3.0]: https://github.com/MightyCreak/mesamatrix/compare/v2.0...v3.0
[2.0]: https://github.com/MightyCreak/mesamatrix/compare/v1.0...v2.0
[1.0]: https://github.com/MightyCreak/mesamatrix/releases/tag/v1.0
