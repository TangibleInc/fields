<?php

defined('ABSPATH') or die();

/**
 * Whether a field type holds a stored secret. "password" is the name the type
 * shipped with in 2026.11.30; it was renamed "secret" and is kept as a
 * deprecated alias (see the "password" case in format_args()).
 */
$fields->is_secret_type = function( $type ) : bool {
  return in_array( $type, [ 'secret', 'password' ], true );
};

/**
 * For each control type, convert $args to props expected the react component
 * associated
 *
 * @see ./assets/src/types.js
 */
$fields->format_args = function(
  string $name,
  array $args,
  bool $element = true
) use($fields) : array {

  $type = $args['type'] ?? '';

  if( $element ) {
    $args['element'] = uniqid( 'tangible-field-' . $name .'-' );
  }

  // To be compatible with ACF, instructions can be used as an alias of description
  if( ! empty($args['instructions']) ) {
    $args['description'] = $args['instructions'];
  }

  switch($type) {

    // We use kebab-case for control types in js

    case 'alignment_matrix':
      $args['type'] = 'alignment-matrix';
      break;

    case 'border':
      $args = $fields->format_value($args, 'enable_opacity', 'hasAlpha');
      break;

    case 'button_group':
      $args['type'] = 'button-group';
      $args = $fields->format_value($args, 'read_only', 'isDisabled');
      break;

    case 'code':
        break;

    case 'color_picker':
      $args['type'] = 'color-picker';
      $args = $fields->format_value($args, 'enable_opacity', 'hasAlpha');
      break;

    case 'conditional_panel':
      $args['type'] = 'conditional-panel';
      $args = $fields->format_groups($type, $args);
      $args = $fields->format_value($args, 'use_modal', 'useModal');
      break;

    case 'date_picker':
      $args['type'] = 'date-picker';
      $args = $fields->format_value($args, 'future_only', 'futureOnly');
      $args = $fields->format_value($args, 'date_range', 'dateRange');
      $args = $fields->format_value($args, 'multi_month', 'multiMonth');
      $args = $fields->format_value($args, 'date_presets', 'datePresets');
      break;

    case 'number':
      $args['value'] = !empty( $args['value'] ) ? $args['value'] : $args['min'] ?? 0;
      $args = $fields->format_value($args, 'min', 'minValue');
      $args = $fields->format_value($args, 'max', 'maxValue');
      $args = $fields->format_value($args, 'read_only', 'readOnly');
      break;

    /**
     * Stored secrets (API keys, tokens). The value never reaches the browser —
     * the server sends `value_is_set` (a boolean) and nothing else. While a
     * value is stored and untouched, the input has no name, so the submission
     * has no key for it — save handlers must treat a missing key as "keep the
     * stored value". Top-level only: see drop_unstorable_subfields().
     *
     * A `value` passed here is stripped rather than honoured: the field type
     * exists to stop secrets being echoed into the page, and silently rendering
     * one would reintroduce that leak with nicer styling.
     */
    case 'password':
      trigger_error(
        "Field {$name} uses the \"password\" type, which was renamed \"secret\". "
        . '"password" still works but is deprecated: use "secret".',
        E_USER_DEPRECATED
      );
      $args['type'] = 'secret';
      // Falls through.

    case 'secret':
      if( isset($args['value']) ) {
        unset($args['value']);
        trigger_error(
          "Field {$name} is a secret field and was given a value, which has been dropped. "
          . 'Stored secrets must not reach the browser — pass '
          . '"value_is_set" => (bool) $stored instead.',
          E_USER_WARNING
        );
      }
      $args = $fields->format_value($args, 'value_is_set', 'isSet');
      $args = $fields->format_value($args, 'locked_message', 'lockedMessage');
      $args = $fields->format_value($args, 'read_only', 'readOnly');
      break;

    case 'simple_dimension':
      $args['type'] = 'simple-dimension';
      break;

    case 'wysiwyg':
      if( isset($args['editor']) && $args['editor'] === 'tinymce' ) wp_enqueue_editor();
      $args = $fields->format_value($args, 'raw_view', 'rawView');
      break;

    case 'gallery':
      $fields->enqueue_wp_media_uploader();
      break;

    case 'list':
      $args = $fields->format_value($args, 'direct_selection', 'directSelection');
      $args = $fields->format_value($args, 'use_visibility', 'useVisibility');
      // Fallthrough
    case 'combo_box':
    case 'text_suggestion':
      // We use kebab-case for control types in js
      if( $type === 'combo_box' ) $args['type'] = 'combo-box';
      if( $type === 'text_suggestion' ) $args['type'] = 'text-suggestion';
      $args = $fields->format_value($args, 'is_async', 'isAsync');
      $args = $fields->format_value($args, 'map_results', 'mapResults');
      $args = $fields->format_value($args, 'async_args', 'asyncArgs');
      $args = $fields->format_value($args, 'search_url', 'searchUrl');
      $args = $fields->format_value($args, 'ajax_action', 'ajaxAction');
      $args = $fields->format_value($args, 'read_only', 'readOnly');
      $args = $fields->format_value($args, 'debounce_time', 'debounceTime');
      break;

    case 'file':
      if( !isset( $args['wp_media'] ) || $args['wp_media'] ) {
        $fields->enqueue_wp_media_uploader();
      }
      $args = $fields->format_value($args, 'mime_types', 'mimeTypes');
      $args = $fields->format_value($args, 'max_upload', 'maxUpload');
      $args = $fields->format_value($args, 'max_upload_text', 'maxUploadText');
      $args = $fields->format_value($args, 'button_text', 'buttonText');
      $args = $fields->format_value($args, 'upload_text', 'uploadText');
      break;

    case 'repeater':
      if( empty($args['value']) ) $args['value'] = '';
      $args = $fields->format_groups($type, $args);
      $args = $fields->format_value($args, 'use_switch', 'useSwitch');
      $args = $fields->format_value($args, 'use_bulk', 'useBulk');
      $args = $fields->format_value($args, 'section_title', 'sectionTitle');
      $args = $fields->format_value($args, 'header_fields', 'headerFields');
      $args = $fields->format_value($args, 'new_item', 'newItem');
      $args = $fields->format_value($args, 'actions_position', 'actionsPosition');
      break;

    case 'field_group':
      $args['type'] = 'field-group';
      $args = $fields->format_groups($type, $args, ( $args['uncontrolled'] ?? false ) === true);
      break;

    case 'accordion':
      $args = $fields->format_groups($type, $args, ( $args['uncontrolled'] ?? false ) === true);
      $args = $fields->format_value($args, 'use_switch', 'useSwitch');
      break;

    case 'select':
      $args = $fields->format_value($args, 'read_only', 'isDisabled');
      break;

    case 'switch':
      $args = $fields->format_value($args, 'value_on', 'valueOn');
      $args = $fields->format_value($args, 'value_off', 'valueOff');
      break;

    case 'text':
      $args = $fields->format_value($args, 'read_only', 'readOnly');
      $args = $fields->format_value($args, 'input_mask', 'inputMask');
      break;

    case 'tab':
      foreach( ($args['tabs'] ?? []) as $name => $tab ) {
        $args['tabs'][ $name ] = $fields->format_groups($type, $tab, ( $args['uncontrolled'] ?? false ) === true);
      }
      break;

    case 'time_picker':
      $args['type'] = 'time-picker';
      $args['value'] = !empty( $args['value'] ) ? $args['value'] : $args['min'] ?? "00:00";
      $args = $fields->format_value($args, 'hour_cycle', 'hourCycle');
      $args = $fields->format_value($args, 'min', 'minValue');
      $args = $fields->format_value($args, 'max', 'maxValue');
      break;
  }

  if( isset($args['value']) && $args['value'] === false ) {
    $args['value'] = '';
  }

  if( ! empty($args['label_visually_hidden']) ) {
    $args = $fields->format_value($args, 'label_visually_hidden', 'labelVisuallyHidden');
  }

  if ( ! empty($args['dependent']) && is_array($args['dependent'])  ) {
    $args['dependent'] = $fields->format_value($args['dependent'], 'callback_data', 'callbackData');
  }

  return $args;
};

/**
 * Common format for fields that implement subfields
 *
 * $stores_own_values is true when each subfield is saved under its own name
 * (an `uncontrolled` group, tab or accordion) rather than inside one JSON value
 * on the parent (a repeater, or any of those when controlled). Strictly `true`,
 * to match the React side's check.
 */
$fields->format_groups = function(
  string $type,
  array $args,
  bool $stores_own_values = false
) use($fields) : array {

  // Title can be an alias of label (to be compatible with ACF)
  if( ! empty($args['title']) ) $args['label'] = $args['title'];

  // Alias to be compatible with ACF
  $args = $fields->format_value($args, 'sub_fields', 'fields');

  if( ! $stores_own_values ) {
    $args['fields'] = $fields->drop_unstorable_subfields($args['fields'] ?? [], $type);
  }

  $args['fields'] = array_map(function($args) use($fields) {
    return $fields->is_element( $args['type'] ?? '' )
      ? $fields->format_element_args(
          $args['name'] ?? '',
          $args
        )
      : $fields->format_args(
          $args['name'] ?? '',
          $args,
          false
        );
  }, $args['fields'] ?? []);

  return $args;
};

/**
 * Drops subfields that cannot be saved inside a parent's value, at any depth
 *
 * A secret field relies on being left out of the submission when untouched,
 * so the stored secret is kept. Inside a parent's JSON value there is no key to
 * leave out: saving the parent would erase the secret. Below such a parent,
 * every nested parent's subfields end up in the same value — an `uncontrolled`
 * group inside a repeater included — so the walk does not stop at them.
 *
 * Mirrors ../assets/src/stored-in-parent.ts, which does the same in React for
 * fields rendered without going through PHP.
 */
$fields->drop_unstorable_subfields = function(
  array $subfields,
  string $parent
) use($fields) : array {

  $kept = [];

  foreach( $subfields as $field ) {

    if( ! is_array($field) ) {
      $kept[] = $field;
      continue;
    }

    if( $fields->is_secret_type( $field['type'] ?? '' ) ) {
      $name = $field['name'] ?? '';
      trigger_error(
        "Field {$name} is a secret field inside a {$parent}, which saves its subfields "
        . 'as one value, and has been dropped: saving it would erase the stored secret. '
        . 'Render it as a top-level field, or inside parents that are all "uncontrolled".',
        E_USER_WARNING
      );
      continue;
    }

    foreach( [ 'fields', 'sub_fields' ] as $key ) {
      if( is_array($field[ $key ] ?? null) ) {
        $field[ $key ] = $fields->drop_unstorable_subfields($field[ $key ], $parent);
      }
    }

    foreach( ( is_array($field['tabs'] ?? null) ? $field['tabs'] : [] ) as $tab_name => $tab ) {
      foreach( [ 'fields', 'sub_fields' ] as $key ) {
        if( is_array($tab[ $key ] ?? null) ) {
          $field['tabs'][ $tab_name ][ $key ] = $fields->drop_unstorable_subfields($tab[ $key ], $parent);
        }
      }
    }

    $kept[] = $field;
  }

  return $kept;
};

$fields->format_value = function(
  array $args,
  string $old_name,
  string $new_name
) use($fields) : array {

  if( ! isset($args[ $old_name ]) ) return $args;

  $args[$new_name] = $args[$old_name];

  unset($args[$old_name]);

  return $args;
};
