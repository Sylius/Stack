# Sylius Stack

The Sylius stack is a set of tools for your Symfony projects.

📖 Documentation
----------------

Documentation is available at [stack.sylius.com](https://stack.sylius.com).

🛠️ Contributing
---------------

The repository ships a demo application to try the packages. It needs Docker and the
[Symfony CLI](https://symfony.com/download):

```bash
make up      # installs the dependencies, starts the database (created with the fixtures on the first run) and the server
make down    # stops the server and the database, the data is kept
make reset   # recreates the database and loads the fixtures again
make test    # runs the tests of the demo application and of the AdminUi, TwigExtra, TwigHooks and UiTranslations packages
```

`make test` expects the demo application to use BootstrapAdminUi (run `bin/switch-admin-ui bootstrap` after trying ShadcnAdminUi)
and its database to be running (`make up`).

The admin panel is available at `/admin` (login: `admin@example.com` / `admin`).

<details>
<summary>Without make</summary>

```bash
composer install
docker compose up -d
symfony console doctrine:schema:create
symfony console doctrine:fixtures:load -n
symfony serve -d

# tests
symfony run vendor/bin/phpunit
APP_LOCALE=fr symfony run vendor/bin/phpunit --testsuite=TranslationsTestSuite
```
</details>

### Switching the admin UI

The demo application can run with either [BootstrapAdminUi](src/BootstrapAdminUi) or [ShadcnAdminUi](src/ShadcnAdminUi):

```bash
bin/switch-admin-ui            # toggles between the two
bin/switch-admin-ui bootstrap
bin/switch-admin-ui shadcn
```

The script enables the matching bundle and theme configuration, updates the template namespaces of the demo
application, then clears the cache (and builds the Tailwind stylesheet for `shadcn`).

When working on the shadcn templates, keep the Tailwind watcher running:

```bash
symfony console tailwind:build --watch
```

### Switching the color themes and the sidebar

With ShadcnAdminUi, try the [color themes](docs/shadcn-admin-ui/theming.md#color-themes) and the sidebar variants on
the demo application:

```bash
bin/switch-admin-theme zinc blue            # a base color, then an accent
bin/switch-admin-theme --sidebar=floating   # sidebar, floating or inset
bin/switch-admin-theme --sidebar=inset rose
bin/switch-admin-theme none                 # back to the neutral theme
bin/switch-admin-theme                      # shows the current settings and the available themes
```

A setting left out keeps its current value. The script enables ShadcnAdminUi if needed; switching back to Bootstrap
resets both settings.

### Running the tests of the admin UI packages

Each package under `src/` is tested on its own, with its own `vendor/` directory (as on the CI). The `Makefile` installs
the dependencies of the package and builds its assets for you (run `make` to list every target):

```bash
make test-shadcn            # runs the ShadcnAdminUi test suite
make test-bootstrap         # runs the BootstrapAdminUi test suite
```

The ShadcnAdminUi test application can also be browsed, for instance to check the
[updated recipes](docs/shadcn-admin-ui/updating-recipes.md):

```bash
make test-app-shadcn        # http://127.0.0.1:8001/admin (login: admin / admin), recreates its SQLite database
make test-app-shadcn-stop   # stops its server
```

It needs the [Symfony CLI](https://symfony.com/download); change the port with `SHADCN_PORT=...`. To browse
BootstrapAdminUi, use the demo application with `bin/switch-admin-ui bootstrap` (see above).

🤝 Community
------------

Get Sylius support on [Slack](https://sylius.com/slack) or [Stack Overflow](https://stackoverflow.com/questions/tagged/sylius)
or get professional **SLA-backed support and Project Success Assistance** with Sylius Plus license! [Learn more.](https://sylius.com/plus/)

Stay updated by following our [Twitter](https://twitter.com/Sylius) and [Facebook](https://www.facebook.com/SyliusEcommerce/).

👮 Security issues
------------------

If you think that you have found a security issue in Sylius, please do not use the issue tracker and do not post it publicly.
Instead, all security issues must be sent to `security@sylius.com`.

📃 License
----------

Sylius Stack is completely free and released under the [MIT License](https://github.com/Sylius/Stack/blob/master/LICENSE).

✍️ Authors
---------

Sylius was originally created by the Sylius core team members.

See the full list of [contributors](https://github.com/Sylius/Stack/contributors).
