<?php

defined('ABSPATH') or die();

$fields->fetch_value = function (
  string $name,
  array $args = []
) use ($fields) {
  if ( ! $field = $fields->get_field( $name ) ) {
    return new WP_Error( 'tf-unknown-field', sprintf( __( 'Unknown field %1$s' ), $name ) );
  }

  if ( empty( $field['fetch_callback'] ) ) {
    return new WP_Error( 'tf-unknown-callback', sprintf( __( 'Unknown fetch callback for %1$s' ), $name ) );
  }

  if ( ! ($field['permission_callback_fetch'] ?? '__return_false')($name) ) {
    if ( ! ($field['permission_callback'] ?? '__return_false')($name) ) {
      return new WP_Error( 'tf-no-permission', sprintf( __( 'Access denied to fetch value for %1$s' ), $name ) );
    }
  }

  return $field['fetch_callback']($name, $args);
};

$fields->store_value = function (
  string $name,
  $value,
  array $args = []
) use ($fields) {
  if ( ! $field = $fields->get_field( $name ) ) {
    return new WP_Error( 'tf-unknown-field', sprintf( __( 'Unknown field %1$s' ), $name ) );
  }

  if ( empty( $field['store_callback'] ) ) {
    return new WP_Error( 'tf-unknown-callback', sprintf( __( 'Unknown store callback for %1$s' ), $name ) );
  }

  if ( ! ($field['permission_callback_store'] ?? '__return_false')($name) ) {
    if ( ! ($field['permission_callback'] ?? '__return_false')($name) ) {
      return new WP_Error( 'tf-no-permission', sprintf( __( 'Access denied to store value for %1$s' ), $name ) );
    }
  }

  if ( ! empty( $field['validation_callbacks'] ) ) {
    foreach ( $field['validation_callbacks'] as $callback ) {
      if ( is_wp_error( $error = $callback( $name, $value ) ) ) {
        return $error; // Validation failed.
      }
    }
  }

  if ( is_string($value) ) {
    $value = $fields->strip_unauthorized_dynamic_values($value, 'store');
  }
  
  if ( ! $field['store_callback']($name, $value, $args) ) {
    return new WP_Error( 'tf-error', sprintf( __( 'Could not save value for %1$s' ), $name ) );
  }

  return true;
};

/**
 * AJAX handling.
 *
 * Fields' own scripts never call these endpoints: they exist for plugins that
 * want to read or write a single field value from the browser. Reading and
 * writing from PHP goes through fetch_value() and store_value() above, gated by
 * `permission_callback_fetch` / `permission_callback_store`.
 *
 * AJAX access is a separate decision, so that a value PHP must read for anyone
 * (cron, a visitor's page) is not published over HTTP along with it. A request
 * is answered only when all of these hold:
 *
 *  - the user is logged in (there are no `wp_ajax_nopriv_` handlers),
 *  - the request carries a valid nonce for the `tangible_fields` action,
 *    as `_wpnonce` (see wp_create_nonce()),
 *  - the field opts in with `permission_callback_ajax_fetch` or
 *    `permission_callback_ajax_store`, which return true for this user,
 *  - the usual fetch/store permission passes as well.
 *
 * A field registered with `'type' => 'password'` never has its value returned,
 * whatever its permissions. The type must be set at registration: a request
 * never renders the field, so a type passed only to render_field() is unknown
 * here.
 *
 * {"success": true, "error": null}
 */
$fields->ajax_nonce_action = 'tangible_fields';

/**
 * Check the request itself: logged in, valid nonce. Runs before the field is
 * looked up, so a caller without a nonce can't probe which fields exist or
 * which ones are secrets.
 *
 * @internal
 * @return true|WP_Error
 */
$fields->_ajax_verify_request = function () use ($fields) {
  if ( ! is_user_logged_in() ) {
    return new WP_Error( 'tf-no-permission', __( 'You must be logged in' ) );
  }

  if ( ! check_ajax_referer( $fields->ajax_nonce_action, '_wpnonce', false ) ) {
    return new WP_Error( 'tf-invalid-nonce', __( 'Invalid or expired nonce' ) );
  }

  return true;
};

/**
 * Check the field's AJAX permission for $action (fetch or store).
 *
 * @internal
 */
$fields->_ajax_permission = function (
  string $name,
  array $field,
  string $action
) : bool {
  return (bool) ($field["permission_callback_ajax_$action"] ?? '__return_false')($name);
};

add_action( 'wp_ajax_tangible_fields_store', [ $fields, '_ajax_store_callback' ] );
$fields->_ajax_store_callback = function (
) use ($fields) {
  if ( is_wp_error( $error = $fields->_ajax_verify_request() ) ) {
    return $fields->__send_ajax( [
      'success' => false,
      'error' => $error->get_error_message(),
    ] );
  }

  $name = sanitize_text_field( wp_unslash( $_GET['name'] ?? '' ) );

  if ( ! $field = $fields->get_field( $name ) ) {
    return $fields->__send_ajax( [
      'success' => false,
      'error' => sprintf( __( 'Unknown field %1$s' ), $name ),
    ] );
  }

  if ( ! $fields->_ajax_permission( $name, $field, 'store' ) ) {
    return $fields->__send_ajax( [
      'success' => false,
      'error' => sprintf( __( 'Access denied to store value for %1$s' ), $name ),
    ] );
  }

  $value = isset( $_REQUEST['value'] ) ? wp_unslash( $_REQUEST['value'] ) : null;

  if ( is_wp_error( $error = $fields->store_value( $name, $value ) ) ) {
    return $fields->__send_ajax( [
      'success' => false,
      'error' => $error->get_error_message(),
    ] );
  }

  return $fields->__send_ajax( [
    'success' => true,
    'error' => null,
  ] );
};

/**
 * {"success": true, "error": null, "value": 42}
 */
add_action( 'wp_ajax_tangible_fields_fetch', [ $fields, '_ajax_fetch_callback' ] );
$fields->_ajax_fetch_callback = function (
) use ($fields) {
  if ( is_wp_error( $error = $fields->_ajax_verify_request() ) ) {
    return $fields->__send_ajax( [
      'success' => false,
      'error' => $error->get_error_message(),
    ] );
  }

  $name = sanitize_text_field( wp_unslash( $_GET['name'] ?? '' ) );

  if ( ! $field = $fields->get_field( $name ) ) {
    return $fields->__send_ajax( [
      'success' => false,
      'error' => sprintf( __( 'Unknown field %1$s' ), $name ),
    ] );
  }

  /**
   * A password field's stored value must never reach the browser.
   * @see ./index.php render_field()
   */
  if ( ( $field['type'] ?? '' ) === 'password' ) {
    return $fields->__send_ajax( [
      'success' => false,
      'error' => sprintf( __( 'Access denied to fetch value for %1$s' ), $name ),
    ] );
  }

  if ( ! $fields->_ajax_permission( $name, $field, 'fetch' ) ) {
    return $fields->__send_ajax( [
      'success' => false,
      'error' => sprintf( __( 'Access denied to fetch value for %1$s' ), $name ),
    ] );
  }

  if ( is_wp_error( $error = $value = $fields->fetch_value( $name ) ) ) {
    return $fields->__send_ajax( [
      'success' => false,
      'error' => $error->get_error_message(),
    ] );
  }

  return $fields->__send_ajax( [
    'success' => true,
    'error' => null,
    'value' => $value,
  ] );
};

/**
 * Internal AJAX exit or return during tests.
 *
 * @internal
 */
$fields->__send_ajax = function ( $data, $return = null ) {
  if ( is_null( $return ) ) {
    $return = defined( 'DOING_TANGIBLE_TESTS' ) && DOING_TANGIBLE_TESTS;
  }

  if ( $return ) {
    return $data;
  }

  wp_send_json( $data );
};

/**
 * A collection of reusable store/fetch callbacks.
 *
 * @usage tangible_fields()->register_field('name', [
 *  'type' => 'text',
 *  ...tangible_fields()->_store_callbacks['memory']()
 * ]);
 *
 * Available callbacks and their parameters:
 *
 *  - memory: an ephemeral (request lifetime) store
 *    mostly used for testing. Parameters: none.
 *  - options: use the wp_options table. Parameters:
 *    - $prefix - the option name prefix
 *  - meta: use wp_TYPE_meta table. Parameters:
 *    - $object_type - one of post, term, user, comment
 *    - $object_id - object ID or callback
 *    - $prefix - the meta key prefix
 */
$fields->_store_callbacks = [
  'memory' => function () {
    static $_value;
    return [
      'store_callback' => function ($name, $value) use (&$_value) {
        $_value = $value;
        return true;
      },
      'fetch_callback' => function ($name) use (&$_value) {
        return $_value;
      }
    ];
  },
  'options' => function ($prefix = 'tf_') {
    return [
      'store_callback' => function ($name, $value) use ($prefix) {
        if ( $value === get_option( "{$prefix}{$name}" ) ) {
          return true;
        }
        if ( is_null( $value ) ) {
          return delete_option( "{$prefix}{$name}" );
        }
        return update_option( "{$prefix}{$name}", $value );
      },
      'fetch_callback' => function ($name) use ($prefix) {
        return get_option( "{$prefix}{$name}" );
      },
    ];
  },
  'meta' => function ($object_type, $object_id, $prefix = 'tf_') {
    return [
      'store_callback' => function ($name, $value) use ($object_type, $object_id, $prefix) {
        if ( is_callable( $object_id ) ) {
          $object_id = $object_id();
        }
        if ( is_null( $value ) ) {
          return delete_metadata( $object_type, $object_id, "{$prefix}{$name}", null, true );
        }
        return (bool)update_metadata( $object_type, $object_id, "{$prefix}{$name}", $value );
      },
      'fetch_callback' => function ($name) use ($object_type, $object_id, $prefix) {
        if ( is_callable( $object_id ) ) {
          $object_id = $object_id();
        }
        return get_metadata( $object_type, $object_id, "{$prefix}{$name}", true );
      },
    ];
  }
];

/**
 * A collection of reusable permissions callbacks.
 *
 * @usage tangible_fields()->register_field('name', [
 *  'type' => 'text',
 *  ...tangible_fields()->_permission_callbacks([
 *    'store' => ['user_can', 'manage_options'],
 *    'fetch' => ['always_allow'],
 *    'ajax_fetch' => ['user_can', 'manage_options'], // Optional, see AJAX handling above
 *  ]),
 * ]);
 *
 * Keys:
 *
 *  - fetch: who may read the value through fetch_value() in PHP
 *  - store: who may write the value through store_value() in PHP
 *  - ajax_fetch, ajax_store: who may do the same over AJAX. Not set means
 *    nobody: the AJAX endpoints refuse the field. Logged-out visitors are
 *    always refused, so `always_allow` here means "any logged-in user".
 *
 * Available callbacks and their parameters:
 *
 *  - always_allow: akin to `__return_true`
 *  - user_can: uses the `current_user_can` WordPress function
 *    to verify current user permissions. Parameters:
 *    - $permission - the permission name
 *    - $args - arguments to pass to the function
 *      (if callable will be called and spread instead)
 */
$fields->_permission_callbacks = function ($callbacks) {
  $_return = [
    // Don't allow by default.
    'permission_callback_store' => '__return_false',
    'permission_callback_fetch' => '__return_false',
    'permission_callback_ajax_store' => '__return_false',
    'permission_callback_ajax_fetch' => '__return_false',
  ];

  foreach (['store', 'fetch', 'ajax_store', 'ajax_fetch'] as $action) {
    if ( empty( $callbacks[$action] ) ) {
      continue;
    }
    if ( ! is_array( $callbacks[$action] ) ) {
      $callback = $callbacks[$action];
      $args = [];
    } else {
      $callback = array_shift( $callbacks[$action] );
      $args = $callbacks[$action];
    }

    switch ( $callback ):
      case 'always_allow':
        $_return["permission_callback_$action"] = '__return_true';
        break;
      case 'user_can':
        $_return["permission_callback_$action"] = function() use ($args) {
          $args = array_map( function( $arg ) {
            return is_callable( $arg ) ? $arg() : $arg;
          }, $args );
          return current_user_can(...$args);
        };
        break;
      default:
        $backtrace = debug_backtrace();
        $caller = array_shift( $backtrace );
        $caller = array_shift( $backtrace );
        trigger_error("Unknown {$callback} permission callback, called from <b>{$caller['file']}</b> in <b>{$caller['line']}</b>.", E_USER_WARNING);
    endswitch;
  }

  return $_return;
};

/**
 * A collection of reusable validation callbacks.
 *
 * @usage tangible_fields()->register_field('name', [
 *  'type' => 'text',
 *  'validation_callbacks' => [
 *    tangible_fields()->_validation_callback('required'),
 *    tangible_fields()->_validation_callback('is_numeric', __('The name field must be a number')),
 *    tangible_fields()->_validation_callback('compares', '!= 42', __('Name can't be 42')),
 *    'custom_validation_callback',
 *  ],
 * ]);
 *
 * Available callbacks:
 *
 *  - required - whether the field is required or not. Parameters: none.
 */
$fields->_validation_callback = function ($callback, $message = '') {
  switch ($callback):
    case 'required':
      return function ($name, $value) use ($message) {
        if ( empty( $value ) ) {
          return new WP_Error( 'tf-validation', $message ?? sprintf( __( '%1$s is required', 'tangible-fields', $name ) ) );
        }
        return true;
      };
  endswitch;
};
