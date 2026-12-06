# Mesamatrix documentation

* [How to contribute](#how-to-contribute)
* [How to use `mesamatrixctl`](#how-to-use-mesamatrixctl)
  * [`setup` command](#setup-command)
  * [`fetch` command](#fetch-command)
  * [`parse` command](#parse-command)
* [Deploy using Docker Compose](#deploy-using-docker-compose)
  * [Run the containers](#run-the-containers)
  * [Initialize Mesamatrix](#initialize-mesamatrix)
  * [Automatic updates](#automatic-updates)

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

Parses the latest commits and generates the XML used by the website.

Options:

* `-f`/`--force`: Force to parse all the commits again
* `-r`/`--regenerate-xml`: Regenerate the XML based on the already parsed commits

## Deploy using Docker Compose

Mesamatrix runs in two containers, defined in [`compose.yaml`](/compose.yaml):

* `app` runs `mesamatrixctl`, which updates the data;
* `webapp` serves the website, on port 5000.

They share the data (the private directory) through the `data` volume.

Here are the steps to deploy Mesamatrix using a Docker Compose:

1. Run the containers
2. Initialize Mesamatrix

### Run the containers

The following command builds the images using the [`Dockerfile`](/Dockerfile)
and runs the containers in the background (`-d`). They always restart in case
of failure or reboot:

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
[`scripts/cron.sh`](/scripts/cron.sh), which fetches the latest Mesa commits and
parses them. Nothing to set up on your server: its warnings and errors go to the
container logs:

```sh
docker compose logs app
```
