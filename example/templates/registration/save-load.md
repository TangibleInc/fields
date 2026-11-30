#### Summary

- [Save/load configuration](#save-load)
- [Fetch and store callbacks](#store-and-fetch)
  - [Register callbacks](#register-store-and-fetch)
  - [Helpers](#store-and-fetch-helpers)
- [Permissions callbacks](#permissions)
  - [What permissions control](#permissions-scope)
  - [Register callbacks](#register-permissions)
  - [Helpers](#permissions-helpers)
- [Secrets](#secrets)
- [Validation callbacks](#validation)
- [Full registration example](#full-registration-example)

#### Save/load configuration {#save-load}

Using the save/load feature will allow you to easily access and update field value by using the following functions:
```php
$value = $fields->fetch_value('field-name');
```
```php
$fields->store_value('field-name', $updated_value);
```

In order to use `$fields->fetch_value()` and `$fields->store_value()`, the following callbacks needs to be set during the field registration:
- [Store and fetch callbacks](#store-and-fetch)
- [Permissions callbacks](#permissions)
- [Validation callbacks](#validation)

#### Store and fetch callbacks {#store-and-fetch}

##### Register callbacks {#register-store-and-fetch}

To determine how data are stored, we need to set 2 parameters:
- `store_callback` - Function used to update field value. It takes the `$field_name` and the `$field_value` as parameters. It returns `true` if the value is successfully updated and `false` otherwise.
- `fetch_callback` - Function that takes the `$field_name` as a parameter.

Here is an example of callbacks that will store a field value as a cookie:
```php
$fields->register_field('field-name', [
  // ....
  'store_callback' => function($name, $value) {
    return setcookie(`tf-{$name}`, $value);
  },
  'fetch_callback' => function() {
    return $_COOKIE[`tf-{$name}`] ?? '';
  },
  // ....
]);
```

##### Helpers {#store-and-fetch-helpers}

Some helpers are available for common cases:
- Field stored in the `wp_options` table 
- Field stored in the `wp_{object}meta` table (works for `post`, `comment`, `term` and `user` metas) 
- Field stored in the php `memory` 

Here is an example of how to use each of them:
```php

/**
 * Stored in `wp_options` table:
 * - $prefix: optional - if no set 'tf-' will be used
 */
$fields->register_field('field-name', [
  // ....
  ...$fields->_store_callbacks['options']('prefix_'),
  // ....
]);

/**
 * Stored in `wp_{object}meta` table:
 * - $object_type: `post`, `comment`, `term` or `user`
 * - $object_id
 * - $prefix: optional - if no set 'tf-' will be used
 */ 
$fields->register_field('field-name', [
  // ....
  ...$fields->_store_callbacks['meta']('post', $post_id, 'prefix_'),
  // ....
]);

/**
 * Stored in php memory:
 */ 
$fields->register_field('field-name', [
  // ....
  ...$fields->_store_callbacks['memory'](),
  // ....
]);
```

#### Permissions callbacks {#permissions}

##### What permissions control {#permissions-scope}

| Permission | Helper key | Controls | If not set |
| --- | --- | --- | --- |
| `permission_callback_fetch` | `fetch` | `$fields->fetch_value()`, which `render_field()` also uses to load the value | Denied |
| `permission_callback_store` | `store` | `$fields->store_value()` | Denied |
| `permission_callback` | — | Fallback for both of the above | Denied |

These are PHP-side checks. They decide which PHP code paths may read or write a value for the current user. They don't expose anything over HTTP: Fields has no endpoint that reads or writes a field value. The `tangible_fields_fetch` / `tangible_fields_store` AJAX actions were removed in 2026.11.30.

The checks run with whoever is the current user, which is nobody in cron, on a logged-out visitor's page or in WP-CLI. A value that must be read there needs a `fetch` permission that allows it, such as `always_allow`. A value a page reads is then only as private as that page: `render_field()` sends it to the browser, except for a [`secret`](#secrets).

_Note: If the permission callbacks are not defined, fields will always assume that the current user is not allowed to update or read the field value._

##### Register callbacks {#register-permissions}

Each callback takes `$field_name` and returns `true` if the current user is allowed, `false` otherwise.

Here is an example of how to define permissions:
```php

/**
 * Different permissions for read and write
 */
$fields->register_field('field-name', [
  // ....
  'permission_callback_store' => function($field_name) {
    return current_user_can('manage_options');
  },
  'permission_callback_fetch' => function($field_name) {
    return true; // Read from PHP anywhere, including the front end
  },
  // ....
]);

/**
 * Same permissions for read and write
 */
$fields->register_field('field-name', [
  // ....
  'permission_callback' => function($field_name) {
    return current_user_can('manage_options');
  },
  // ....
]);
```

##### Helpers {#permissions-helpers}

Some helpers are available for common cases:

- `always_allow`: always allows.
- `user_can`: allows if the user has one or more [WordPress capabilities](https://wordpress.org/documentation/article/roles-and-capabilities/#capabilities).

Here is an example of how to use both:
```php

/**
 * Permissions according to capabilities - Only if user has manage_options capability
 */
$fields->register_field('field-name', [
  // ....
  ...$fields->_permission_callbacks([
    'store' => ['user_can', 'manage_options'],
    'fetch' => ['user_can', 'manage_options'],
  ]),
  // ....
]);

/**
 * Readable from PHP on any page (cron, front end), editable by admins
 */
$fields->register_field('field-name', [
  // ....
  ...$fields->_permission_callbacks([
    'store' => ['user_can', 'manage_options'],
    'fetch' => ['always_allow'],
  ]),
  // ....
]);
```

#### Secrets {#secrets}

For API keys, tokens and other values that must never reach the browser, use the `secret` field type.

- It renders TUI's `SecretInput`. `render_field()` never fetches its value: the browser only learns whether one is set, through `value_is_set`. A `value` passed to it anyway is dropped, with a warning. Plain `text` with a masked input still puts the value in the page source.
- While a value is stored and nothing has been typed, the input has no `name`, so it's left out of the submission. Save handlers must treat a missing key as "keep the stored value". See the Fields → Secret example page.
- It is top-level only. Parents that save their subfields as one value (a repeater, a group, tab or accordion that is not `uncontrolled`, dynamic value settings) drop it, with a warning.
- `password` is a deprecated alias. It is the name the type shipped with in 2026.11.30. It still works, formatted as `secret`, with a deprecation notice.

Reading a secret in PHP:

```php
$fields->register_field('api_key', [
  'type' => 'secret',
  ...$fields->_store_callbacks['options']('my_plugin_'),
  ...$fields->_permission_callbacks([
    'store' => ['user_can', 'manage_options'],
    'fetch' => ['user_can', 'manage_options'],
  ]),
]);

// Admin screen: say whether a key is set, never send it.
// fetch_value() returns a WP_Error when access is denied, which casts to true.
$stored = $fields->fetch_value('api_key');
echo $fields->render_field('api_key', [
  'label'        => 'API key',
  'value_is_set' => ! is_wp_error($stored) && ! empty($stored),
]);

// Where the current user passes `fetch`
$key = $fields->fetch_value('api_key');

// Cron, front end, REST callbacks (no admin logged in): call the
// field's fetch callback, which skips the permission check
$key = $fields->get_field('api_key')['fetch_callback']('api_key');
```

A capability on `fetch` plus `fetch_callback` for userless contexts keeps the permission meaningful. Use `always_allow` only if any code path on the site may read the value.

Use the value server-side only. Don't echo it, localise it into a script, or return it from your own REST or AJAX handlers.

**Older bundled copies.** Fields is bundled by several plugins and only one copy loads: the newest version, or on a version tie, whichever loads last. A copy older than 2026.11.30 still has the public AJAX endpoints, so a field with `always_allow` on `fetch` is readable by anyone. A copy that doesn't know `secret` renders it as an unknown type and fetches its value into the page. Ship 2026.11.30 or later in every plugin that bundles Fields.

#### Validation callbacks {#validation}

Validation callbacks are called before a value is saved.

A field can have multiple validation callbacks, and each one must return true in order to save the value.

Here is an example with a number field that must both be an integer and be less than 5:
```php
$fields->register_field('field-name', [
  // ....
  'validation_callbacks' = [
    function($name, $value) {
      return is_int($value);
    },
    function($name, $value) {
      return $value < 5;
    }
  ]
  // ....
]);
```

#### Full registration example {#full-registration-example}

```php
/**
* @see https://github.com/tangibleinc/tangible-fields-module/tree/main/store.php
*/
$fields->register_field('field-name', [
  ...$args,
  'store_callback' => function($name, $value) {
    return setcookie(`tf-{$name}`, $value);
  },
  'fetch_callback' => function() {
    return $_COOKIE[`tf-{$name}`] ?? '';
  },
  // Permissions
  'permission_callback_store' => function($field_name) {
    return is_user_logged_in();
  },
  'permission_callback_fetch' => function($field_name) {
    return true;
  },
  // Validation
  'validation_callbacks' = [
    function($name, $value) {
      return is_int($value);
    },
    function($name, $value) {
      return $value < 5;
    }
  ]
]);
```

