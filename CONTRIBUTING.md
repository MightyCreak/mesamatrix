# How to contribute

You want to contribute to this project? Well thank you! That's very much
appreciated! 🥰

In this page, we'll see how to setup the project so you can edit it in your IDE.

If you have doubts, questions or suggestions, you can contact us on Matrix
at [#mesamatrix:matrix.org](https://matrix.to/#/%23mesamatrix:matrix.org).

* [Install locally](#install-locally)
  * [Prerequisites](#prerequisites)
  * [Install steps](#install-steps)
  * [Configuration (optional)](#configuration-optional)
  * [Initial setup](#initial-setup)
  * [Update Mesa data](#update-mesa-data)
  * [Run the PHP server](#run-the-php-server)
* [Coding style](#coding-style)
  * [PHP](#php)
  * [Javascript](#javascript)
  * [HTML](#html)
  * [CSS](#css)
* [Changelog](#changelog)
* [IDE configuration](#ide-configuration)
  * [VSCode](#vscode)

## Install locally

### Prerequisites

Mesamatrix requires the following software:

* [Composer](https://getcomposer.org/)
* [Git](https://git-scm.com)
* [PHP](https://www.php.net/) 8.4.1 or higher, with these packages:
  * [php-json](https://www.php.net/manual/book.json.php)
  * [php-xml](https://www.php.net/manual/book.simplexml.php)

### Install steps

Clone the Mesamatrix repository:

```sh
git clone git@github.com:MightyCreak/mesamatrix.git
```

Jump into the directory and install all the dependencies with Composer:

```sh
cd mesamatrix
composer install
```

### Configuration (optional)

There is a default config file in [`config/config.default.php`](./config/config.default.php).
It provides default values for the application, but is overridden by the
optional `config/config.php`.

The config file must `return` an array of sections. Its values are merged into
the default ones, so it only needs the values you want to change. For
instance, to change the log level of `private/mesamatrix.log`, create a
`config/config.php` file with this content:

```php
<?php

declare(strict_types=1);

use Monolog\Level;

return [
    "info" => [
        "log_level" => Level::Debug,
    ],
];
```

### Initial setup

For the initial setup, run the `mesamatrixctl` tool to clone the Mesa Git
repository and generate the XML file:

```sh
./mesamatrixctl setup -vv
./mesamatrixctl parse -vv
```

See [How to use `mesamatrixctl`](docs/README.md#how-to-use-mesamatrixctl) for the
available commands and verbosity options.

### Update Mesa data

Once setup is done, you can run the two commands that are needed to get the
latest information from Mesa:

```sh
./mesamatrixctl fetch -vv
./mesamatrixctl parse -vv
```

### Run the PHP server

As a developer, an easy way to spawn up a PHP server is by running this
command:

```sh
php -S 0.0.0.0:8080 -t public
```

## Coding style

Following the coding style of a project is important. It allows to have a
more readable and maintainable code base. It's also useful for code reviews
since there is no preference here, you simply have to follow the guidelines.
And remember, you control your IDE and not the other way around! 😉

### PHP

For PHP the project follows the [PSR-12](https://www.php-fig.org/psr/psr-12/)
coding style (except for the line limit, which was too constraining).

### Javascript

* Always use `var` for your variables
* Use `'` for strings

### HTML

* Use `"` for attributes

### CSS

* Don’t bind your CSS too much to your HTML structure and try to avoid IDs

## Changelog

Every pull request that changes something for the people visiting the website
or deploying Mesamatrix must add an entry to [`CHANGELOG.md`](./CHANGELOG.md),
under the `## [Unreleased]` section. The changelog follows the
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) format:

* Put the entry in the right sub-section: `Added`, `Changed`, `Deprecated`,
  `Removed`, `Fixed` or `Security` (create it if it doesn't exist yet).
* Write it for these people, not as a copy of the commit message: what changed
  for them, and why it matters.
* Start the entry with `**Breaking:**` if it requires an action from the people
  deploying Mesamatrix (e.g. a new minimum PHP version, a moved directory, or a
  configuration change).

Changes that don't affect them (e.g. refactoring, tests or CI) don't need an
entry: say so in the pull request description.

When a new version is released, the `[Unreleased]` entries are moved under a
new `## [x.y] - YYYY-MM-DD` section, and the version is tagged `vx.y`.

## IDE configuration

### VSCode

The recommended extensions for this project are in `.vscode/extensions.json`.
You don't have to install them all, it's simply recommended.

List of recommended extensions:

* [EditorConfig for Visual Studio Code](https://marketplace.visualstudio.com/items?itemName=EditorConfig.EditorConfig):
  the base to respect some common standards across the whole project
* Linters:
  * PHP: [phpcs](https://marketplace.visualstudio.com/items?itemName=shevaua.phpcs)
  * Markdown: [markdownlint](https://marketplace.visualstudio.com/items?itemName=DavidAnson.vscode-markdownlint)
  * Shell script: [ShellCheck](https://marketplace.visualstudio.com/items?itemName=timonwong.shellcheck)
* [Code Spell Checker](https://marketplace.visualstudio.com/items?itemName=streetsidesoftware.code-spell-checker):
  spelling checker to check for typos, even in the source code
* [Markdown All in One](https://marketplace.visualstudio.com/items?itemName=yzhang.markdown-all-in-one):
  several extensions for Markdown, especially useful for the table of contents
  generation
