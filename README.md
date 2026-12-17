<p align=center>
  <a href="https://github.com/jan-made/sentry/actions"><img src="https://badgen.net/github/checks/jan-made/sentry/master?cache=300"></a>
  <a href="https://codecov.io/gh/jan-made/sentry"><img src="https://badgen.net/codecov/c/github/jan-made/sentry"></a>
  <a href="https://packagist.org/packages/jan-made/sentry"><img src="https://badgen.net/packagist/dm/jan-made/sentry"></a>
  <a href="https://packagist.org/packages/jan-made/sentry"><img src="https://badgen.net/packagist/v/jan-made/sentry"></a>
</p>
<p align=center>
  <a href="https://packagist.org/packages/jan-made/sentry"><img src="https://badgen.net/packagist/php/jan-made/sentry"></a>
  <a href="https://github.com/jan-made/sentry"><img src="https://badgen.net/github/license/jan-made/sentry"></a>
  <a href="https://bit.ly/ctteg"><img src="https://badgen.net/badge/support/gitter/cyan"></a>
  <a href="https://bit.ly/cttfo"><img src="https://badgen.net/badge/support/forum/yellow"></a>
  <a href="https://contributte.org/partners.html"><img src="https://badgen.net/badge/sponsor/donations/F96854"></a>
</p>

## Usage

To install the latest version of `jan-made/sentry` use [Composer](https://getcomposer.com).

```
composer require jan-made/sentry
```

The `0.5` line supports Sentry PHP SDK `^4.39` and `^5.0`. Composer installs one major version per application.
On SDK 5, use the `Sentry\ClientInterface` service in place of `Sentry\State\HubInterface`,
which the SDK removed. The extension's `sentryHub` and `sentrySdk` services are only registered on SDK 4.

Set `environment` alongside `dsn` in the Nette extension configuration:

```neon
extensions:
    sentry: Trejjam\Sentry\DI\SentryExtension

sentry:
    dsn: %sentry.dsn%
    environment: production
```

Omit `environment` to let the SDK read `SENTRY_ENVIRONMENT`.

## Documentation

For details on how to use this package, check out our [documentation](.docs).

## Versions

| State  | Version    | Branch   | Nette | PHP            |
|--------|------------|----------|-------|----------------|
| dev    | `^0.6@dev` | `master` | 3.2+  | 8.4.x, 8.5.x   |
| stable | `^0.5`     | `master` | 3.2+  | 8.4.x, 8.5.x   |
| stable | `^0.4`     | `master` | 3.2+  | 8.4.x, 8.5.x   |
| stable | `^0.3`     | `master` | 3.2+  | 8.2.x to 8.5.x |
| stable | `^0.1`     | `master` | 3.0+  | `^7.4`, `^8.0` |

## Development

See [how to contribute](https://contributte.org/contributing.html) to this package.

This package is currently maintaining by these authors.

-----

Consider to [support](https://contributte.org/partners.html) **contributte** development team.
Also thank you for using this package.
