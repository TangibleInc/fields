<?php

use Tangible\Fields\Tests as helpers;

// @todo: We need tests for the tab layout
class FormatField_TestCase extends WP_UnitTestCase {

  public function test_format_value() {
    $args = tangible_fields()->format_value([
      'key' => 'value',
    ], 'old_name', 'new_name');

    $this->assertEquals([
      'key' => 'value',
    ], $args);

    $args = tangible_fields()->format_value([
      'key' => 'value',
      'old_name' => 'copy',
    ], 'old_name', 'new_name');

    $this->assertEquals([
      'key' => 'value',
      'new_name' => 'copy',
    ], $args);

    $args = tangible_fields()->format_value([
      'new_name' => 'disappears',
    ], 'new_name', 'new_name');

    $this->assertEmpty($args);
  }

  public function test_format_args_empty() {
    $args = tangible_fields()->format_args('test', []);
    $this->assertEquals(['element'], array_keys($args));
    $this->assertStringStartsWith('tangible-field-test-', $args['element']);
  }

  public function test_format_args_noname() {
    $args = tangible_fields()->format_args('', []);
    $this->assertStringStartsWith('tangible-field--', $args['element']);
  }

  public function test_format_args_instructions_overwrite_description() {
    $args = tangible_fields()->format_args('test', [
      'description' => 'This should not appear in the description',
      'instructions' => $expected = 'These instructions should appear in the description',
    ]);
    $this->assertEquals($expected, $args['description']);
  }

  public function test_format_args_empty_string_when_false() {
    $args = tangible_fields()->format_args('test', [
      'value' => false,
    ]);
    $this->assertEquals('', $args['value']);
  }

  /**
   * @dataProvider _test_format_args_types_data
   */
  public function test_format_args_types(string $type, string $expected) {
    $args = tangible_fields()->format_args('test', [
      'type' => $type,
    ]);

    $this->assertEquals($expected, $args['type'] ?? null);
  }

  public function _test_format_args_types_data() {
    return [
      'unknown'           => ['unknown', 'unknown'],
      'button_group'      => ['alignment_matrix', 'alignment-matrix'],
      'button_group'      => ['button_group', 'button-group'],
      'color_picker'      => ['color_picker', 'color-picker'],
      'conditional_panel' => ['conditional_panel', 'conditional-panel'],
      'date_picker'       => ['date_picker', 'date-picker'],
      'number'            => ['number', 'number'],
      'simple_dimension'  => ['simple_dimension', 'simple-dimension'],
      'wysiwyg'           => ['wysiwyg', 'wysiwyg'],
      'gallery'           => ['gallery', 'gallery'],
      'combo_box'         => ['combo_box', 'combo-box'],
      'text_suggestion'   => ['text_suggestion', 'text-suggestion'],
      'file'              => ['file', 'file'],
      'repeater'          => ['repeater', 'repeater'],
      'field_group'       => ['field_group', 'field-group'],
      'switch'            => ['switch', 'switch'],
      'time_picker'       => ['time_picker', 'time-picker'],
    ];
  }

  /**
   * @dataProvider _test_format_args_type_attributes_data
   */
  public function test_format_args_type_attributes(string $type, array $expected) {
    $args = tangible_fields()->format_args('test',
      [ 'type' => $type ]
      + $expected
    );

    foreach ($expected as $name => $attribute) {
      $this->assertEquals($attribute, $args[$attribute], "$name should have been rewritten as $attribute");
      $this->assertArrayNotHasKey($name, $args, "$name should have been rewritten as $attribute");
    }
  }

  public function _test_format_args_type_attributes_data() {
    return [
      // type, [from => to, from => to...]
      'all_types' => ['all_types', [
        'label_visually_hidden' => 'labelVisuallyHidden'
      ]],
      'accordion' => ['accordion', [
        'use_switch' => 'useSwitch'
      ]],
      'color_picker' => ['color_picker', [
        'enable_opacity' => 'hasAlpha',
      ]],
      'conditional_panel' => ['conditional_panel', [
        'use_modal' => 'useModal',
      ]],
      'date_picker' => ['date_picker', [
        'future_only' => 'futureOnly',
        'date_range' => 'dateRange',
        'multi_month' => 'multiMonth',
        'date_presets' => 'datePresets'
      ]],
      'number' => ['number', [
        'min' => 'minValue',
        'max' => 'maxValue',
        'read_only' => 'readOnly'
      ]],
      'secret' => ['secret', [
        'value_is_set' => 'isSet',
        'locked_message' => 'lockedMessage',
        'read_only' => 'readOnly'
      ]],
      'combo_box' => ['combo_box', [
        'is_async' => 'isAsync',
        'async_args' => 'asyncArgs',
        'search_url' => 'searchUrl',
        'ajax_action' => 'ajaxAction',
        'map_results' => 'mapResults',
        'read_only' => 'readOnly',
        'debounce_time' => 'debounceTime'
      ]],
      'file' => ['file', [
        'mime_types' => 'mimeTypes',
        'max_upload' => 'maxUpload',
        'max_upload_text' => 'maxUploadText',
        'button_text' => 'buttonText',
        'upload_text' => 'uploadText',
      ]],
      'switch' => ['switch', [
        'value_on' => 'valueOn',
        'value_off' => 'valueOff',
      ]],
      'time_picker' => ['time_picker', [
				'hour_cycle' => 'hourCycle',
			]],
      'text' => ['text', [
        'read_only' => 'readOnly',
        'input_mask' => 'inputMask',
      ]],
      'repeater' => ['repeater', [
        'use_switch' => 'useSwitch',
        'use_bulk' => 'useBulk',
        'section_title' => 'sectionTitle',
        'header_fields' => 'headerFields',
        'new_item' => 'newItem'
      ]],
      'button_group' => ['button_group', [
        'read_only' => 'isDisabled'
      ]],
      'select' => ['select', [
        'read_only' => 'isDisabled'
      ]],
      'list' => ['list', [
        'is_async' => 'isAsync',
        'async_args' => 'asyncArgs',
        'search_url' => 'searchUrl',
        'ajax_action' => 'ajaxAction',
        'map_results' => 'mapResults',
        'use_visibility' => 'useVisibility',
        'direct_selection' => 'directSelection'
      ]],
      'wysiwyg' =>  ['wysiwyg', [
        'raw_view' => 'rawView'
      ]]
    ];
  }

  public function test_format_args_wysiwyg_ensure_wp_enqueue_editor() {
    $args = tangible_fields()->format_args('test', [
      'type' => 'wysiwyg',
    ]);

    $this->assertEquals(0, did_action('wp_enqueue_editor'), 'wp_enqueue_editor was called but editor type was not tinymce');

    $args = tangible_fields()->format_args('test', [
      'type'   => 'wysiwyg',
      'editor' => 'tinymce'
    ]);

    $this->assertGreaterThan(0, did_action('wp_enqueue_editor'), 'wp_enqueue_editor was not called');
  }

  public function test_format_args_number_ensure_min_value() {
    $args = tangible_fields()->format_args('test', [
      'type' => 'number',
      'min'  => '10',
    ]);
    $this->assertEquals('10', $args['value'], 'value is not equal to min_value');
  }

  public function test_format_args_gallery_ensure_wp_enqueue_media() {

    $field_args = [
      'type' => 'gallery',
    ];

    // Frontend before document head

    tangible_fields()->format_args('test', $field_args);
    $this->assertTrue(
      helpers\action_hook_has_callback('wp_enqueue_scripts', 'wp_enqueue_media'),
      'wp_enqueue_media was not enqueued in site frontend before head'
    );

    // Frontend during head

    helpers\mock_doing_action('wp_enqueue_scripts');

    tangible_fields()->format_args('test', $field_args);
    $this->assertTrue(
      helpers\action_hook_has_callback('wp_footer', 'wp_enqueue_media'),
      'wp_enqueue_media was not enqueued in site frontend during head'
    );
    helpers\unmock_doing_action('wp_enqueue_scripts');

    // Frontend after head

    helpers\mock_did_action('wp_enqueue_scripts');

    tangible_fields()->format_args('test', $field_args);
    $this->assertTrue(
      helpers\action_hook_has_callback('wp_footer', 'wp_enqueue_media'),
      'wp_enqueue_media was not enqueued in site frontend after head'
    );
      
    helpers\unmock_did_action('wp_enqueue_scripts');

    // Admin

    // Admin before document head

    helpers\mock_is_admin();

    tangible_fields()->format_args('test', $field_args);
    $this->assertTrue(
      helpers\action_hook_has_callback('admin_enqueue_scripts', 'wp_enqueue_media'),
      'wp_enqueue_media was not enqueued in admin before head'
    );

    // Admin during head

    helpers\mock_doing_action('admin_enqueue_scripts');

    tangible_fields()->format_args('test', $field_args);
    $this->assertTrue(
      helpers\action_hook_has_callback('admin_footer', 'wp_enqueue_media'),
      'wp_enqueue_media was not enqueued in admin during head'
    );

    helpers\unmock_doing_action('admin_enqueue_scripts');

    // Admin after head

    helpers\mock_did_action('admin_enqueue_scripts');

    tangible_fields()->format_args('test', $field_args);
    $this->assertTrue(
      helpers\action_hook_has_callback('admin_footer', 'wp_enqueue_media'),
      'wp_enqueue_media was not enqueued in admin after head'
    );

    helpers\unmock_did_action('admin_enqueue_scripts');

    helpers\unmock_is_admin();
  }

  public function test_format_args_file_ensure_wp_enqueue_media() {

    // Without media uploader
    $args = tangible_fields()->format_args('test', [
      'type'     => 'file',
      'wp_media' => false
    ]);

    $this->assertFalse(
      helpers\action_hook_has_callback('wp_enqueue_scripts', 'wp_enqueue_media'),
      'wp_enqueue_media was enqueued using wp_enqueue_scripts'
    );

    $this->assertFalse(
      helpers\action_hook_has_callback('admin_enqueue_scripts', 'wp_enqueue_media'),
      'wp_enqueue_media was enqueued using admin_enqueue_scripts'
    );

    // With media uploader

    $field_args = [
      'type' => 'file',
    ];

    // Frontend before document head

    tangible_fields()->format_args('test', $field_args);
    $this->assertTrue(
      helpers\action_hook_has_callback('wp_enqueue_scripts', 'wp_enqueue_media'),
      'wp_enqueue_media was not enqueued in site frontend before head'
    );

    // Frontend during head

    helpers\mock_doing_action('wp_enqueue_scripts');

    tangible_fields()->format_args('test', $field_args);
    $this->assertTrue(
      helpers\action_hook_has_callback('wp_footer', 'wp_enqueue_media'),
      'wp_enqueue_media was not enqueued in site frontend during head'
    );

    helpers\unmock_doing_action('wp_enqueue_scripts');
    
    // Frontend after head

    helpers\mock_did_action('wp_enqueue_scripts');

    tangible_fields()->format_args('test', $field_args);
    $this->assertTrue(
      helpers\action_hook_has_callback('wp_footer', 'wp_enqueue_media'),
      'wp_enqueue_media was not enqueued in site frontend after head'
    );

    helpers\unmock_did_action('wp_enqueue_scripts');

    // Admin

    // Admin before document head

    helpers\mock_is_admin();

    tangible_fields()->format_args('test', $field_args);
    $this->assertTrue(
      helpers\action_hook_has_callback('admin_enqueue_scripts', 'wp_enqueue_media'),
      'wp_enqueue_media was not enqueued in admin before head'
    );

    // Admin during head

    helpers\mock_doing_action('admin_enqueue_scripts');

    tangible_fields()->format_args('test', $field_args);
    $this->assertTrue(
      helpers\action_hook_has_callback('admin_footer', 'wp_enqueue_media'),
      'wp_enqueue_media was not enqueued in admin during head'
    );

    helpers\unmock_doing_action('admin_enqueue_scripts');

    // Admin after head

    helpers\mock_did_action('admin_enqueue_scripts');

    tangible_fields()->format_args('test', $field_args);
    $this->assertTrue(
      helpers\action_hook_has_callback('admin_footer', 'wp_enqueue_media'),
      'wp_enqueue_media was not enqueued in admin after head'
    );

    helpers\unmock_did_action('admin_enqueue_scripts');

    helpers\unmock_is_admin();

    // Login

    // Login before document head

    helpers\mock_is_login();

    tangible_fields()->format_args('test', $field_args);
    $this->assertTrue(
      helpers\action_hook_has_callback('login_enqueue_scripts', 'wp_enqueue_media'),
      'wp_enqueue_media was not enqueued in login before head'
    );

    // Login during head

    helpers\mock_doing_action('login_enqueue_scripts');

    tangible_fields()->format_args('test', $field_args);
    $this->assertTrue(
      helpers\action_hook_has_callback('login_footer', 'wp_enqueue_media'),
      'wp_enqueue_media was not enqueued in footer during head'
    );

    helpers\unmock_doing_action('login_enqueue_scripts');

    // Login after head

    helpers\mock_did_action('login_enqueue_scripts');

    tangible_fields()->format_args('test', $field_args);
    $this->assertTrue(
      helpers\action_hook_has_callback('login_footer', 'wp_enqueue_media'),
      'wp_enqueue_media was not enqueued in login after head'
    );

    helpers\unmock_did_action('login_enqueue_scripts');

    helpers\unmock_is_login();
  }

  public function test_format_args_repeater_empty_value() {
    $args = tangible_fields()->format_args('test', [
      'type' => 'repeater',
    ]);
    $this->assertSame('', $args['value']);

    $args = tangible_fields()->format_args('test', [
      'type' => 'repeater',
      'value' => 'default',
    ]);
    $this->assertEquals('default', $args['value']);
  }

  public function _test_format_groups_args_data() {
    return [
      ['repeater'],
      ['accordion'],
      ['field_group'],
      ['conditional_panel']
    ];
  }

  /**
   * @dataProvider _test_format_groups_args_data
   */
  public function test_format_groups_args_label_alias(string $type) {
    $args = tangible_fields()->format_groups($type, [
      'type'  => $type,
      'title' => $expected = 'This title should overwrite the label and still exist',
    ]);

    $this->assertEquals($expected, $args['title']);
    $this->assertEquals($expected, $args['label']);
  }

  /**
   * @dataProvider _test_format_groups_args_data
   */
  public function test_format_groups_args_fields(string $type) {
    $args = tangible_fields()->format_groups($type, [
      'type' => $type,
    ]);

    $this->assertEmpty($args['fields']);

    $args = tangible_fields()->format_groups($type, [
      'type'       => $type,
      'sub_fields' => [
        [
          'name' => 'one',
          'type' => 'color_picker',
          'enable_opacity' => true
        ],
        [
          'name' => 'two',
          'type' => 'field_group',
          'title' => $_expected = 'This title should overwrite the label and still exist'
        ],
      ],
    ]);

    $this->assertArrayHasKey('fields', $args, 'sub_fields should be replaced by fields');
    $this->assertNotEmpty($args['fields']);

    $this->assertTrue($args['fields'][0]['hasAlpha']);
    $this->assertEquals('color-picker', $args['fields'][0]['type']);
    $this->assertEquals($_expected, $args['fields'][1]['label']);
  }

  /**
   * @dataProvider _test_format_groups_args_data
   */
  public function test_format_groups_args_elements(string $type) {
    $args = tangible_fields()->format_groups($type, [
      'type'   => $type,
      'fields' => [
        [
          'type' => 'button',
          'button_type' => 'action'
        ]
      ]
    ]);

    $this->assertNotEmpty($args['fields']);
    $this->assertEquals('action', $args['fields'][0]['buttonType']);
  }

  /**
   * A stored secret must never reach the browser. format_args() strips a value
   * passed to a secret field rather than honouring it — the field type exists
   * to prevent exactly that leak.
   */
  public function test_format_args_secret_strips_value() {

    // The strip warns, and PHPUnit is configured to fail on warnings — take the
    // handler for the duration so the warning can be asserted instead.
    $warning = '';
    set_error_handler(function($errno, $message) use (&$warning) {
      $warning = $message;
      return true;
    }, E_USER_WARNING);

    $args = tangible_fields()->format_args('api_key', [
      'type'         => 'secret',
      'value'        => 'super-secret-key',
      'value_is_set' => true
    ]);

    restore_error_handler();

    $this->assertStringContainsString('api_key', $warning, 'no warning about the dropped value');
    $this->assertArrayNotHasKey('value', $args, 'secret field kept a value it was given');
    $this->assertTrue($args['isSet'], 'value_is_set should have been rewritten as isSet');
    $this->assertStringNotContainsString(
      'super-secret-key',
      json_encode($args),
      'the secret survived somewhere in the formatted args'
    );
  }

  /**
   * "password" shipped in 2026.11.30 and was renamed "secret". It keeps
   * working, formatted as "secret", with a deprecation notice.
   */
  public function test_format_args_password_is_a_deprecated_alias_of_secret() {

    $notices = [];
    set_error_handler(function($errno, $message) use (&$notices) {
      $notices[] = [ $errno, $message ];
      return true;
    }, E_USER_DEPRECATED | E_USER_WARNING);

    $args = tangible_fields()->format_args('api_key', [
      'type'         => 'password',
      'value'        => 'super-secret-key',
      'value_is_set' => true
    ]);

    restore_error_handler();

    $this->assertEquals('secret', $args['type']);
    $this->assertTrue($args['isSet'], 'value_is_set should have been rewritten as isSet');
    $this->assertArrayNotHasKey('value', $args, 'password alias kept a value it was given');
    $this->assertEquals(E_USER_DEPRECATED, $notices[0][0]);
    $this->assertStringContainsString('renamed "secret"', $notices[0][1]);
    $this->assertEquals(E_USER_WARNING, $notices[1][0], 'the dropped value should still warn');
  }

  /**
   * A secret field relies on being left out of the submission when untouched.
   * A parent that stores its subfields as one JSON value cannot leave one key
   * out, so saving it would erase the secret — the subfield is dropped instead.
   */
  public function nested_secret_parents() {
    $secret = [ 'name' => 'api_key', 'type' => 'secret' ];
    $text     = [ 'name' => 'label', 'type' => 'text' ];
    return [
      'repeater'    => [ 'repeater', [ 'fields' => [ $text, $secret ] ] ],
      'field_group' => [ 'field_group', [ 'fields' => [ $text, $secret ] ] ],
      'accordion'   => [ 'accordion', [ 'fields' => [ $text, $secret ] ] ],
      'conditional_panel' => [ 'conditional_panel', [ 'fields' => [ $text, $secret ] ] ],
      'acf alias'   => [ 'field_group', [ 'sub_fields' => [ $text, $secret ] ] ],
      'deprecated password type' => [ 'repeater', [ 'fields' => [ $text, [ 'type' => 'password' ] + $secret ] ] ],
    ];
  }

  /**
   * @dataProvider nested_secret_parents
   */
  public function test_format_groups_drops_nested_secret($type, $args) {

    $warning = '';
    set_error_handler(function($errno, $message) use (&$warning) {
      $warning = $message;
      return true;
    }, E_USER_WARNING);

    $args = tangible_fields()->format_args('parent', [ 'type' => $type ] + $args);

    restore_error_handler();

    $this->assertStringContainsString('api_key', $warning, 'no warning about the dropped subfield');
    $this->assertEquals([ 'label' ], array_column($args['fields'], 'name'));
  }

  public function test_format_groups_drops_nested_secret_in_tab() {

    $warning = '';
    set_error_handler(function($errno, $message) use (&$warning) {
      $warning = $message;
      return true;
    }, E_USER_WARNING);

    $args = tangible_fields()->format_args('parent', [
      'type' => 'tab',
      'tabs' => [ 'one' => [ 'fields' => [
        [ 'name' => 'label', 'type' => 'text' ],
        [ 'name' => 'api_key', 'type' => 'secret' ]
      ] ] ]
    ]);

    restore_error_handler();

    $this->assertStringContainsString('api_key', $warning, 'no warning about the dropped subfield');
    $this->assertEquals([ 'label' ], array_column($args['tabs']['one']['fields'], 'name'));
  }

  /**
   * Below a JSON-storing parent, an uncontrolled group still saves into that
   * parent's value, so the walk goes all the way down.
   */
  public function test_format_groups_drops_secret_at_any_depth() {

    set_error_handler(fn() => true, E_USER_WARNING);

    $args = tangible_fields()->format_args('parent', [
      'type'   => 'repeater',
      'fields' => [ [
        'name'         => 'group',
        'type'         => 'field_group',
        'uncontrolled' => true,
        'fields'       => [
          [ 'name' => 'label', 'type' => 'text' ],
          [ 'name' => 'api_key', 'type' => 'secret' ]
        ]
      ] ]
    ]);

    restore_error_handler();

    $this->assertEquals([ 'label' ], array_column($args['fields'][0]['fields'], 'name'));
  }

  /**
   * Matches React, which only treats `uncontrolled: true` as uncontrolled.
   */
  public function test_format_groups_uncontrolled_must_be_true() {

    set_error_handler(fn() => true, E_USER_WARNING);

    $args = tangible_fields()->format_args('parent', [
      'type'         => 'field_group',
      'uncontrolled' => 'true',
      'fields'       => [ [ 'name' => 'api_key', 'type' => 'secret' ] ]
    ]);

    restore_error_handler();

    $this->assertEquals([], $args['fields']);
  }

  /**
   * Dynamic value settings are saved inside the dynamic value string, which is
   * echoed back into the page.
   */
  public function test_register_dynamic_value_drops_secret() {

    set_error_handler(fn() => true, E_USER_WARNING);

    tangible_fields()->register_dynamic_value([
      'name'   => 'test_secret_setting',
      'fields' => [
        [ 'name' => 'label', 'type' => 'text' ],
        [ 'name' => 'api_key', 'type' => 'secret' ]
      ]
    ]);

    restore_error_handler();

    $this->assertEquals(
      [ 'label' ],
      array_column(tangible_fields()->dynamic_values['test_secret_setting']['fields'], 'name')
    );
  }

  /**
   * Uncontrolled parents save each subfield under its own name, so a secret
   * field behaves there exactly as it does at the top level.
   */
  public function test_format_groups_keeps_secret_when_uncontrolled() {

    $group = tangible_fields()->format_args('parent', [
      'type'         => 'field_group',
      'uncontrolled' => true,
      'fields'       => [ [ 'name' => 'api_key', 'type' => 'secret' ] ]
    ]);

    $tab = tangible_fields()->format_args('parent', [
      'type'         => 'tab',
      'uncontrolled' => true,
      'tabs'         => [ 'one' => [ 'fields' => [ [ 'name' => 'api_key', 'type' => 'secret' ] ] ] ]
    ]);

    $this->assertEquals([ 'api_key' ], array_column($group['fields'], 'name'));
    $this->assertEquals([ 'api_key' ], array_column($tab['tabs']['one']['fields'], 'name'));
  }

  /**
   * Other field types are untouched by the strip above.
   */
  public function test_format_args_text_keeps_value() {
    $args = tangible_fields()->format_args('greeting', [
      'type'  => 'text',
      'value' => 'hello'
    ]);

    $this->assertEquals('hello', $args['value']);
  }

  public function test_format_args_dependent() {
    $args = tangible_fields()->format_args('text', [
      'dependent' => [
        'callback_data' => [ 'data_name' => 'data_value' ]
      ]
    ]);
    $this->assertNotEmpty($args['dependent']['callbackData']);
  }

}
