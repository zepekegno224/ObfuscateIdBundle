# Upgrading from 1.x to 2.0

## 1. Tokens change

The token format is different and **old URLs stop working**. Plan for it: redirects, regenerated links, or a short maintenance window. Cached pages and bookmarks containing 1.x tokens will return 404.

## 2. Configuration

```yaml
obfuscate_id:
    secret_key: '%env(OBFUSCATE_ID_SECRET)%'   # was: obfuscate_secret_key
```

Without `secret_key`, `kernel.secret` is used. The old option name still works but is deprecated.

If you relied on the generated key stored in `vendor/.../var`, set `secret_key` explicitly: that directory is no longer used.

## 3. Controllers

Deobfuscation is now opt-in. Add the attribute to every argument that receives a token:

```php
// Before (1.x, implicit)
public function show(User $user): Response

// After (2.0)
public function show(#[ObfuscateId] User $user): Response
public function delete(#[ObfuscateId] int $id): Response
```

Invalid tokens and missing entities now give a 404.

## 4. Doctrine listener removed

`#[Obfuscate]` and the `postLoad` listener no longer exist. Remove the attribute from your entities and obfuscate explicitly where you expose IDs:

```twig
{{ path('user_show', { id: user.id|obfuscate }) }}
```

or in PHP, inject `Zepekegno\ObfuscateIdBundle\Contract\ObfuscateIdInterface`.

## 5. API changes

- `ObfuscateIdInterface::obfuscate()` rejects negative IDs.
- `deobfuscate()` / the `deobfuscate` Twig filter return `null` on invalid tokens.
- Removed: `ObfuscateIdListener`, `Obfuscate`, `ObfuscateIdValueInterFace`.
