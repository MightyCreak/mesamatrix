# Mesamatrix documentation

* [How to contribute](#how-to-contribute)
* [How to use `mesamatrixctl`](#how-to-use-mesamatrixctl)
  * [`setup` command](#setup-command)
  * [`fetch` command](#fetch-command)
  * [`parse` command](#parse-command)
  * [`build` command](#build-command)
* [Deploy using Docker Compose](#deploy-using-docker-compose)
  * [Run the image](#run-the-image)
  * [Initialize Mesamatrix](#initialize-mesamatrix)
  * [Setup cron](#setup-cron)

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

Generates the website as static files in `public/`: the HTML pages
(`index.html`, `about.html`, `donate.html` and `bot.html`) and the RSS feed
(`rss.xml`). Only the files whose content changed are rewritten.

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

The web server only needs to serve the static files in `public/`. The only PHP
files left there redirect old URLs that other websites and feed readers still
use: `rss.php` (to `rss.xml`) and `bot.php` (to `bot.html`).

## Deploy using Docker Compose

Here are the steps to deploy Mesamatrix using a Docker Compose:

1. Run the image
2. Initialize Mesamatrix
3. Setup Cron

### Run the image

The following command will build the image using the [`Dockerfile`](/Dockerfile)
and run it in the background (`-d`) using [`compose.yaml`](/compose.yaml).

The `compose.yaml` file exposes the internal port 80 to the port 5000 (`ports:`),
create a `data` volume and mount it to the `private` directory (`volumes:`),
and ensure it will always restart in case of failure or reboot (`restart:`).
The container builds the website when it starts:

```sh
docker compose up -d --build
```

### Initialize Mesamatrix

Now that Mesamatrix is running in the background, run this command line to
initialize the application:

```sh
docker compose exec webapp sh -c "./mesamatrixctl setup -vv && ./mesamatrixctl parse -vv"
```

### Setup cron

And now that Mesamatrix is initialized, you probably want it to automatically
fetch the `mesa` repository and parse its commits in order to update the data in
your Mesamatrix website.

There is a script that you can run within the container, like so:

```sh
docker compose exec webapp scripts/cron.sh
```

Now what's left to do is to set up a cron job that will run this script
regularly. On your server, run `crontab -e` and add these lines at the end
of the file:

```cron
# Update Mesamatrix
*/15  *  * * *  docker compose exec webapp scripts/cron.sh > /dev/null
```
