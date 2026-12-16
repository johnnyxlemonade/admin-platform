# Lemonade Admin Platform

[![Tests](https://img.shields.io/github/actions/workflow/status/johnnyxlemonade/admin-platform/phpunit.yml?branch=main&label=Tests&logo=githubactions&logoColor=white&labelColor=0f766e)](https://github.com/johnnyxlemonade/admin-platform/actions/workflows/phpunit.yml)
[![PHP 8.3–8.6](https://img.shields.io/badge/PHP-8.3%20%7C%208.4%20%7C%208.5%20%7C%208.6-777BB4?logo=php&logoColor=white)](#requirements)
[![PHPStan](https://img.shields.io/github/actions/workflow/status/johnnyxlemonade/admin-platform/phpstan.yml?branch=main&label=PHPStan&logo=php&logoColor=white&labelColor=5b4baf)](https://github.com/johnnyxlemonade/admin-platform/actions/workflows/phpstan.yml)
[![License](https://img.shields.io/badge/license-Apache--2.0-green.svg)](LICENSE)

Admin Platform provides the administration runtime and shared UI for Lemonade
applications. The host configures branding and the Admin base path.

## Features

- Authentication, role-based permissions and audit history.
- Composer module discovery, navigation and dashboard widgets.
- DataGrid, AdminEditor and shared media uploads.
- Built-in modules for users, roles, languages, translations, media, modules,
  notifications and audit.

Shared generic files and image originals keep one validated relative `storage_path` in the database.
Image uploads use the Framework's final published original directly; Admin does not copy it into a
second asset/version-derived location.

## Requirements

- PHP 8.3 or newer, tested on PHP 8.3–8.6.
- PHP extensions `fileinfo`, `mbstring`, `openssl` and `PDO`.
- Lemonade Framework, CMS Core and Admin Image `^2.0`.

## Installation

```bash
composer require johnnyxlemonade/admin-platform:^2.0
```

Register `Lemonade\Admin\AdminPackageServiceProvider` in the host. Configure the
Admin base path and assets, then run migrations and sync permissions. Build the
Admin assets from the installed package and publish them into the host's public
root.

```bash
npm --prefix vendor/johnnyxlemonade/admin-platform ci
npm --prefix vendor/johnnyxlemonade/admin-platform run build
php vendor/bin/lemonade admin:assets:publish
```

### Installation recovery

Keep `storage/writable/installation/completed` on persistent storage shared by
web and CLI processes. Back up and restore that storage with its database.
When the marker is missing and an active root exists, Admin restores it on
the first request. Operators can also restore it from CLI.

```bash
php vendor/bin/lemonade admin:installation adopt
```

If a completed installation loses its last active root, use an unused email and
supply the replacement password through standard input from a protected source.

```bash
php vendor/bin/lemonade admin:installation recover-root operator@example.org < /run/secrets/recovery-password
```

## Usage

Packages declare their manifest in `extra.lemonade.modules`. The Admin runtime
discovers installed packages and their contributions. For a public language
switcher, `LanguageRegistry::enabledLocaleCodes()` returns enabled codes in
configured order.

## Documentation

- [Modules](docs/modules.md), [migrations](docs/migrations.md) and [Admin assets](docs/admin-assets.md)
- [AdminEditor](docs/admin-editor.md), [DataGrid](docs/datagrid.md) and [request flow](docs/admin-request-flow.md)
- [Identity](docs/identity.md), [permissions](docs/permissions.md) and [user profile](docs/user-profile.md)

## Development

```bash
composer install
composer qa
npm ci
npm run build
```

## License

[Apache License 2.0](LICENSE)
