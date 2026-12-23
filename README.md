# wp-foundation

`tangible/wp-foundation` is the shared vocabulary of Tangible's WordPress packages. Today that is `Tangible\Foundation\Plugin`, a typed description of a plugin, and `Tangible\Foundation\Identity`, how a plugin identifies itself to tangible.one.

**Status: a first draft. There's no release yet, and the API can still change until the first tag.**

## What it's for

Tangible's packages (the onboarder, and later Connect, Licensing, Settings and the Hub) each need to know the same few things about the plugin that uses them. A plugin states them once and hands the same object to every package:

```php
use Tangible\Foundation\Plugin;

$plugin = new Plugin(
    slug: 'my-plugin',
    title: 'My Plugin',
    version: '1.2.3',
    file: __FILE__,
);

Tangible\Onboarder\Onboarder::register($plugin, [/* … */]);
```

## `Plugin`

Four facts, stated by the plugin, read-only once made:

| Property | What |
|---|---|
| `slug` | The stable identifier: lowercase letters, digits, hyphens and underscores, starting with a letter or digit. Packages keep their records under it, so it never changes once released |
| `title` | The name people see |
| `version` | The plugin's version, as its header states it |
| `file` | The main plugin file (`__FILE__` there) |

Everything else is derived from `file`:

| Method | What |
|---|---|
| `basename()` | How WordPress names the plugin: `my-plugin/my-plugin.php` |
| `path('assets/logo.svg')` | A path inside the plugin's folder. No argument: the folder, with a trailing slash |
| `url('assets/logo.svg')` | A URL inside the plugin's folder, through `plugins_url()`. No argument: the folder, with a trailing slash |

The constructor throws `InvalidArgumentException` for a slug that isn't an identifier, or for an empty title, version or file.

## `Identity`

An interface with one method. `credential()` returns what proves who the plugin is right now, or `null` when there is nothing yet.

Connect accepts an `Identity` without knowing which package made it:

| Plugin | Its identity | Implemented by |
|---|---|---|
| Free | the connection the whole site shares | Connect |
| Paid | its license key | Licensing (not built yet) |

A plugin has exactly one. The credential is a secret: never logged, printed or put in a URL.

## What doesn't belong here

Foundation holds what every package shares, and nothing that does something. Making a `Plugin` adds no hooks, stores nothing and prints nothing, and CI fails the build if `src/` gains a hook, stored data, output, a remote call or a translatable string.

Packages may require foundation. They never require each other.

## How a plugin gets it

A plugin doesn't require foundation directly: each Tangible package requires it. It installs as a `jetpack-library`, so with [`automattic/jetpack-autoloader`](https://github.com/Automattic/jetpack-autoloader) the newest tagged copy on a site serves every plugin there. Because of that, this package never breaks its public API under this name once tagged.

## Development

Needs PHP 8.2+, Composer and, for PHPUnit, a MySQL or MariaDB server. No Docker.

```sh
composer install

# PHPUnit, on the WordPress test suite. Needs an empty database, wp_foundation_test by
# default; every table in it is dropped on each run.
WP_TESTS_DB_HOST=127.0.0.1 WP_TESTS_DB_USER=root WP_TESTS_DB_PASSWORD= composer test

# Structural rules for what ships: no remote calls, an ABSPATH guard in every file,
# no hooks, stored data or output, no translatable strings.
composer check

# Code style and static analysis, set up as in TangibleInc/lms-monorepo:
# PHP-CS-Fixer (Symfony rules, 4 spaces) and Phan, both over src/.
composer cs-check   # composer cs-fix to apply
composer phan
```

GPL-2.0-or-later.
