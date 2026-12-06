# Mesamatrix documentation

* [How to contribute](#how-to-contribute)
* [How to use `mesamatrixctl`](#how-to-use-mesamatrixctl)
  * [`setup` command](#setup-command)
  * [`fetch` command](#fetch-command)
  * [`parse` command](#parse-command)
  * [`build` command](#build-command)
* [Deploy using Docker Compose](#deploy-using-docker-compose)
  * [Run the containers](#run-the-containers)
  * [Initialize Mesamatrix](#initialize-mesamatrix)
  * [Automatic updates](#automatic-updates)
* [Deploy without Docker](#deploy-without-docker)

## How to contribute

If you want to contribute to the project, please check [CONTRIBUTING.md](/CONTRIBUTING.md).

## How to use `mesamatrixctl`

`mesamatrixctl` is a CLI tool to administer your Mesamatrix installation. By
default, it only outputs warnings and errors, but it can become more verbose
when passed `-v`, `-vv` or `-vvv` (notices, info and debug messages
respectively, `-vv` also shows the `git` commands being run). Use `-q` to
silence it completely.

The console verbosity is independent of the `log_level` setting in
`config/config.php`, which only controls what is written to
`private/mesamatrix.log`.

Run `./mesamatrixctl list` to see the available commands, or
`./mesamatrixctl help <command_name>` for more detailed help.

### `setup` command

Initializes Mesamatrix: clones the Mesa repository. Must be called once.

### `fetch` command

Pulls the latest commits from the Mesa git repository. Call it regularly to
always be up to date.

### `parse` command

Parses the latest commits, generates the XML used by the website, then builds
the website (see the [`build` command](#build-command)).

Options:

* `-f`/`--force`: Force to parse all the commits again
* `-r`/`--regenerate-xml`: Regenerate the XML based on the already parsed commits

### `build` command

Generates the website as static files in `site/`: the HTML pages
(`index.html`, `about.html`, `donate.html` and `bot.html`), the RSS feed
(`rss.xml`) and a copy of the assets (the `assets/` directory: CSS, JavaScript
and images). Only the files whose content changed are rewritten, and the files
that are no longer part of the website are removed: don't put your own files in
`site/`.

The `parse` command already runs it: you only need it after changing the
configuration or the templates. Until `features.xml` has been generated,
`index.html` explains how to set Mesamatrix up, and there is no RSS feed.

The links in the RSS feed use the `site_url` setting (`https://mesamatrix.net/`
by default), so set it in `config/config.php` if your website has another URL:

```php
<?php

declare(strict_types=1);

return [
    "info" => [
        "site_url" => "https://example.org/mesamatrix/",
    ],
];
```

## Deploy using Docker Compose

Mesamatrix runs in two containers, defined in [`compose.yaml`](/compose.yaml):

* `app` runs `mesamatrixctl`: it updates the data and builds the website. Its
  private directory is stored in the `data` volume.
* `web` is an [nginx](https://nginx.org/) server that serves the website (see
  [`docker/nginx.conf`](/docker/nginx.conf)), on port 5000. It doesn't run PHP.

The website is stored in the `site` volume, shared by both containers: `app`
generates it, `web` serves it.

Here are the steps to deploy Mesamatrix using a Docker Compose:

1. Run the containers
2. Initialize Mesamatrix

### Run the containers

The following command builds the images using the [`Dockerfile`](/Dockerfile)
and runs the containers in the background (`-d`). They always restart in case
of failure or reboot. The `app` container builds the website when it starts,
so that it's up to date after an upgrade:

```sh
docker compose up -d --build
```

### Initialize Mesamatrix

Now that Mesamatrix is running in the background, run this command line to
initialize the application:

```sh
docker compose exec app sh -c "./mesamatrixctl setup -vv && ./mesamatrixctl parse -vv"
```

### Automatic updates

Once Mesamatrix is initialized, the `app` container updates it every 15 minutes
(see [`docker/crontab`](/docker/crontab)): it runs
[`scripts/cron.sh`](/scripts/cron.sh), which fetches the latest Mesa commits,
parses them and rebuilds the website. Nothing to set up on your server: its
warnings and errors go to the container logs:

```sh
docker compose logs app
```

## Deploy without Docker

1. Install Mesamatrix as described in
   [CONTRIBUTING.md](/CONTRIBUTING.md#install-locally) (use
   `composer install --no-dev` on a server).
2. Run [`scripts/cron.sh`](/scripts/cron.sh) regularly, with a cron job, to
   update the data and the website.
3. Configure your web server to serve the `site/` directory. It only needs to
   serve static files, but it should redirect the old `.php` URLs that other
   websites and feed readers still use (e.g. `/rss.php` to `/rss.xml`).
   [`docker/nginx.conf`](/docker/nginx.conf) is an example for nginx, with all
   the redirects.
