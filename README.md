# Mesamatrix

Mesamatrix is a PHP application that parses information from a text file in the
Mesa Git repository ([features.txt](https://gitlab.freedesktop.org/mesa/mesa/blob/main/docs/features.txt))
and formats it in HTML.

Official website: <https://mesamatrix.net/>

## Documentation

Want to contribute or deploy the project on your own server? See the [documentation](./docs/README.md).

## License

Mesamatrix is available under the AGPLv3, a copy of which is available in the
[`LICENSE`](./LICENSE) file.

### Third-party code libraries

* [Tailwind CSS](https://tailwindcss.com/) is available under the MIT License
  and compiled into a static stylesheet during the Docker build.
* [IBM Plex Sans and IBM Plex Mono](https://www.ibm.com/plex/) are served by
  Google Fonts under the SIL Open Font License 1.1.
* [Material Symbols Outlined](https://fonts.google.com/icons) is served by
  Google Fonts under the Apache License 2.0.

The PHP dependencies are installed by [Composer](https://getcomposer.org/), and
each of them comes with its own license in the `vendor/` directory.

### Media files

The Mesamatrix banner image was created by Robin McCorkell, and is licensed
under the Creative Commons Attribution-ShareAlike 4.0 International license.
Go tweak it, and send us your improvements!
