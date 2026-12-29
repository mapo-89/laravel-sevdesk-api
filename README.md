# Laravel Sevdesk API

[![Version](https://img.shields.io/packagist/v/mapo-89/laravel-sevdesk-api.svg?label=version&color=03a9f4)](https://packagist.org/packages/mapo-89/laravel-sevdesk-api)
[![License: MIT](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE.md)
[![PHP in CI](https://img.shields.io/badge/PHP%20in%20CI-8.3%E2%80%938.6-777BB4.svg?logo=php&logoColor=white)](.github/workflows/testing.yml)
[![Laravel](https://img.shields.io/badge/Laravel-12%20%7C%2013-FF2D20.svg?logo=laravel&logoColor=white)](https://laravel.com/)
[![Total Downloads](https://img.shields.io/packagist/dt/mapo-89/laravel-sevdesk-api.svg)](https://packagist.org/packages/mapo-89/laravel-sevdesk-api)
[![GitHub Actions](https://github.com/mapo-89/laravel-sevdesk-api/actions/workflows/testing.yml/badge.svg?branch=main)](https://github.com/mapo-89/laravel-sevdesk-api/actions/workflows/testing.yml)
[![GitHub issues](https://img.shields.io/github/issues/mapo-89/laravel-sevdesk-api.svg)](https://github.com/mapo-89/laravel-sevdesk-api/issues)
[![GitHub stars](https://img.shields.io/github/stars/mapo-89/laravel-sevdesk-api.svg?style=flat)](https://github.com/mapo-89/laravel-sevdesk-api/stargazers)
[![Last commit](https://img.shields.io/github/last-commit/mapo-89/laravel-sevdesk-api.svg)](https://github.com/mapo-89/laravel-sevdesk-api/commits/main)

<a href="https://buymeacoffee.com/mapo"><img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" alt="Buy Me a Coffee" height="60"></a>

Laravel integration for the Sevdesk REST API, with support for contacts, invoices,
orders, and credit notes.

## Requirements

- PHP 8.3 or later in the PHP 8 series
- Laravel 12 or 13
- A Sevdesk account and an API token

CI tests Laravel 12 on PHP 8.3–8.5 and Laravel 13 on PHP 8.3–8.6.
Support and CI coverage for Laravel 9 and 10 have ended.

## Installation

```bash
composer require mapo-89/laravel-sevdesk-api
```

If you are migrating from the original package, replace its Composer requirement
with the package above. Update imports and manually registered service providers
to the `Mapo89\LaravelSevdeskApi` namespace.

Laravel discovers the service provider and facade automatically. Set the API
token in your application's `.env` file.

```dotenv
SEVDESK_API_TOKEN=your_sevdesk_api_token
```

## Configuration

Optionally publish `config/sevdesk-api.php`.

```bash
php artisan vendor:publish --provider="Mapo89\LaravelSevdeskApi\SevdeskApiServiceProvider" --tag=config
```

| Option | Environment variable | Default | Purpose |
| --- | --- | --- | --- |
| `api_token` | `SEVDESK_API_TOKEN` | Empty | Authenticate API requests. |
| `sev_user_id` | `SEVDESK_SEV_USER` | Empty | Set the contact person for new invoices and orders. |
| `tax_rate` | `SEVDESK_TAX_RATE` | `19` | Set the document tax rate. |
| `tax_text` | `SEVDESK_TAX_TEXT` | `VAT 19%` | Set the document tax text for Sevdesk API version 1. |
| `tax_type` | `SEVDESK_TAX_TYPE` | `default` | Set the document tax type for Sevdesk API version 1. |
| `tax_rule` | `SEVDESK_TAX_RULE` | `1` | Set the document tax rule for Sevdesk API version 2. |
| `currency` | `SEVDESK_CURRENCY` | `EUR` | Set the document currency. |
| `invoice_type` | `SEVDESK_INVOICE_TYPE` | `RE` | Set the invoice type. |

Run `php artisan sevdesk:user` to look up the user ID for `SEVDESK_SEV_USER`.
Run `php artisan sevdesk:version` to check your account's Sevdesk API version.
For Sevdesk API 2.0, configure `SEVDESK_TAX_RULE` to match your account's tax treatment.

## Usage

```php
use Mapo89\LaravelSevdeskApi\Constants\OrderType;
use Mapo89\LaravelSevdeskApi\Facades\SevdeskApi;

$sevdesk = SevdeskApi::make();

$customers = $sevdesk->contact()->allCustomers();
$draftInvoices = $sevdesk->invoice()->allDraft();
$nextInvoicePage = $sevdesk->invoice()->all(offset: 50, limit: 50);
$proposals = $sevdesk->order()->all(OrderType::PROPOSAL);
$draftCreditNotes = $sevdesk->creditNote()->allDraft();
```

### Retrieve documents and positions

Replace the example IDs with the IDs of an existing invoice and order. The
position methods return Laravel collections and accept `offset`, `limit`, and an
optional comma-separated `embed` list.

```php
$invoice = $sevdesk->invoice()->get(123);
$invoicePositions = $sevdesk->invoice()->getPositions(123, offset: 0, limit: 25, embed: 'part,unity');

$order = $sevdesk->order()->get(456);
$orderPositions = $sevdesk->order()->getPositions(456, offset: 0, limit: 25);
```

### Create a draft invoice

Set `SEVDESK_SEV_USER` to a valid Sevdesk user ID and replace `123` with
the customer's contact ID. The example uses the `$sevdesk` instance above.

```php
$contactId = 123;
$invoice = $sevdesk->invoice()->create($contactId, [
    ['name' => 'Consulting', 'price' => 100, 'quantity' => 2],
]);
```

See the [Sevdesk REST API documentation](https://hilfe.sevdesk.de/knowledge/sevdesk-rest-full-api)
for endpoint and field details.

## Development

```bash
composer install
composer test
```

Tests use simulated API responses and run without Sevdesk credentials. CI checks
stable minimum and current stable dependency resolutions for Laravel 12 with
Testbench 10 and PHPUnit 11, and for Laravel 13 with Testbench 11 and PHPUnit 12.

See [CONTRIBUTING](CONTRIBUTING.md) and the [release guide](.release/README.md)
for development and release preparation. Changes are listed in [CHANGELOG](CHANGELOG.md).

## Security

Report security issues to [info@postler.de](mailto:info@postler.de).

## Credits and license

- Martin Appelmann, original author
- Manuel Postler, maintainer
- [All contributors](https://github.com/mapo-89/laravel-sevdesk-api/graphs/contributors)

The package was generated with the [Laravel Package Boilerplate](https://laravelpackageboilerplate.com).

Licensed under the [MIT License](LICENSE.md).
