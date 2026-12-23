# ObfuscateIdBundle
[![Latest Stable Version](http://poser.pugx.org/zepekegno/obfuscate-id-bundle/v)](https://packagist.org/packages/zepekegno/obfuscate-id-bundle) [![Total Downloads](http://poser.pugx.org/zepekegno/obfuscate-id-bundle/downloads)](https://packagist.org/packages/zepekegno/obfuscate-id-bundle) [![License](http://poser.pugx.org/zepekegno/obfuscate-id-bundle/license)](https://packagist.org/packages/zepekegno/obfuscate-id-bundle) [![PHP Version Require](http://poser.pugx.org/zepekegno/obfuscate-id-bundle/require/php)](https://packagist.org/packages/zepekegno/obfuscate-id-bundle)
## Introduction

ObfuscateIdBundle is a Symfony bundle that hides database identifiers in URLs and templates by replacing them with opaque, tamper-proof tokens.

Highlights of version 2.0:

- **Authenticated tokens** (AES-256-CTR + HMAC-SHA256): deterministic, 48 hexadecimal characters, any altered token is rejected
- **Opt-in deobfuscation** of controller arguments via the `#[ObfuscateId]` attribute (`int`, `string` or Doctrine entity), with a 404 on invalid tokens
- **Twig filters** `obfuscate` and `deobfuscate`
- **Safe key handling**: `secret_key` option, falling back to `kernel.secret`

Upgrading from 1.x? See [UPGRADE-2.0.md](UPGRADE-2.0.md).

## Requirements

- PHP 8.2+ with `ext-openssl`
- Symfony 6.4, 7.4 or 8.x (Symfony 8 requires PHP 8.4+)
- Doctrine ORM and DoctrineBundle
- Twig (optional, for the filters)

## Installation

Install the bundle via Composer:

```sh
composer require zepekegno/obfuscate-id-bundle
```

Then, activate it in `bundles.php` if not automatically enabled:

```php
return [
    Zepekegno\ObfuscateIdBundle\ObfuscateIdBundle::class => ['all' => true],
];
```

## Configuration

Add the following configuration in `config/packages/obfuscate_id.yaml`:

```yaml
obfuscate_id:
    secret_key: '%env(OBFUSCATE_ID_SECRET)%'
```

Define the environment variables in `.env`:

```ini
OBFUSCATE_ID_SECRET="your_secret_key"
```

If `secret_key` is not defined, the bundle falls back to your application's `kernel.secret` (`APP_SECRET`), so the key is stable across restarts and deployments.

Tokens are authenticated (AES-256-CTR + HMAC-SHA256, keys derived with HKDF): they are deterministic, 48 hexadecimal characters long, and any altered token is rejected. Only non-negative integer IDs are supported. No IV file is needed any more. If the service is used without any secret, a generated key is stored in `var/obfuscate/` (directory `0700`, file `0600`); keep it across deployments.

> The former option name `obfuscate_secret_key` is deprecated: use `secret_key`.

## Usage

### 1. **Obfuscation in Controllers**

Deobfuscation is **opt-in**: only arguments marked with `#[ObfuscateId]` are resolved. Other arguments are never touched.

```php
use Symfony\Component\Routing\Attribute\Route;
use Zepekegno\ObfuscateIdBundle\ValueResolver\Attribute\ObfuscateId;

#[Route('/user/{id}', name: 'user_show')]
public function show(#[ObfuscateId] int $id): Response
{
    // $id is the real identifier
}

#[Route('/user/{id}', name: 'user_edit')]
public function edit(#[ObfuscateId] User $user): Response
{
    // $user is loaded by its "id" field
}
```

Options: `identifierField` (entity field used for the lookup, default `id`), `routeParam` (route parameter holding the token, default: the argument name if it is a route parameter, otherwise `id`) and `entity` (entity class when the type-hint differs).

Supported argument types: `int`, `string` and Doctrine entities. An invalid token, or an entity that does not exist, gives a **404** (or `null` if the argument is nullable).

### 2. **Using Obfuscation in Twig**

Use the `obfuscate` filter to mask an identifier in a template:

```twig
<a href="{{ path('user_show', { id: user.id|obfuscate }) }}">View User</a>
```

The `deobfuscate` filter does the reverse and returns `null` when the token is invalid.

## Security notes

- Obfuscation hides identifiers, it does not replace access control: always check permissions on the resolved object.
- Tokens are deterministic: the same ID always gives the same token (stable URLs), which also means equal tokens reveal equal IDs.
- Keep `secret_key` (or `APP_SECRET`) stable and private. Changing it invalidates every token already published.

## Development

```sh
composer update
vendor/bin/phpunit
vendor/bin/phpstan analyse
```

`composer.lock` is intentionally not versioned (this is a library, and CI tests several PHP/Symfony combinations), so use `composer update` rather than `composer install`.

## Contributing

1. Fork the repository
2. Clone your fork
3. Create your feature branch: `git checkout -b feature/YourFeature`
4. Commit your changes: `git commit -am 'Add new feature'`
5. Push to the branch: `git push origin feature/YourFeature`
6. Create a new Pull Request

### Guidelines

- Ensure test coverage for your changes.
- Follow PSR coding standards.
- Prefer small, focused pull requests.

```
## Support
If you encounter any issues, open an issue on [GitHub](https://github.com/zepekegno224/ObfuscateIdBundle/issues).
For feature requests, please provide a detailed description of the use case and expected behavior.
