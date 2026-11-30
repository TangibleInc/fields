<?php
class Store_TestCase extends TF_UnitTestCase {
  public function setUp(): void {
    parent::setUp();
    $_GET = [];
    $_POST = [];
    $_REQUEST = [];
    
    /**
     * Make sure value for the memory callback is null
     * @see fields/store.php
     */
    $fields = tangible_fields();
    $fields->registered_fields = [];
    $fields->register_field('test', array_merge(
      $fields->_store_callbacks['memory'](),
      $fields->_permission_callbacks([
        'store' => 'always_allow',
        'fetch' => 'always_allow',
      ])
    ));
    $fields->store_value('test', null);
    $fields->registered_fields = [];
  }

  public function tearDown(): void {
    wp_set_current_user(0);
    $_GET = [];
    $_POST = [];
    $_REQUEST = [];
    parent::tearDown();
  }

  /**
   * Log in as a new user with $role and put a valid AJAX nonce in the request.
   */
  private function ajax_as(string $role): void {
    wp_set_current_user(self::factory()->user->create(['role' => $role]));
    $_REQUEST['_wpnonce'] = wp_create_nonce(tangible_fields()->ajax_nonce_action);
  }

  /**
   * A memory-backed field holding $value, readable from PHP by anyone (the
   * "always_allow" a front-end or cron read needs), plus $permissions.
   */
  private function register_public_field(string $name, $value, array $permissions = [], array $args = []): void {
    tangible_fields()->register_field($name, array_merge(
      tangible_fields()->_store_callbacks['memory'](),
      tangible_fields()->_permission_callbacks($permissions + [
        'store' => 'always_allow',
        'fetch' => 'always_allow',
      ]),
      $args
    ));
    tangible_fields()->store_value($name, $value);
  }

  public function test_fields_store_store_callbacks_memory() {
    tangible_fields()->register_field('test', 
      [ 'permission_callback' => '__return_true' ] 
      + tangible_fields()->_store_callbacks['memory']()
    );

    $value = tangible_fields()->fetch_value('test');
    $this->assertNull($value);

    $this->assertTrue(tangible_fields()->store_value('test', 'store'));
    $value = tangible_fields()->fetch_value('test');
    $this->assertEquals('store', $value);

    $this->assertTrue(tangible_fields()->store_value('test', null)); // Cleanup.
  }

  public function test_fields_store_store_callbacks_options() {
    tangible_fields()->register_field('test', array_merge(
      tangible_fields()->_store_callbacks['options']('test_'),
      [ 'permission_callback' => '__return_true' ],
    ));

    $this->assertFalse(get_option('test_test'));

    $this->assertTrue(tangible_fields()->store_value('test', 'store'));
    $this->assertEquals('store', get_option('test_test'));
    $this->assertEquals('store', tangible_fields()->fetch_value('test'));

    $this->assertTrue(tangible_fields()->store_value('test', null)); // Cleanup.
    $this->assertFalse(get_option('test_test'));

    tangible_fields()->register_field('default', array_merge(
      tangible_fields()->_store_callbacks['options'](),
      [ 'permission_callback' => '__return_true' ],
    ));

    $this->assertTrue(tangible_fields()->store_value('default', 'store'));
    $this->assertEquals('store', get_option('tf_default'));

    tangible_fields()->store_value('default', null); // Cleanup.
    $this->assertFalse(get_option('tf_default'));
  }

  public function test_fields_store_store_callbacks_meta_post() {
    $id = wp_insert_post(['post_title' => 'A Tangible Post']);

    tangible_fields()->register_field('test', array_merge(
      tangible_fields()->_store_callbacks['meta']('post', $id, 'test_'),
      [ 'permission_callback' => '__return_true' ],
    ));

    $this->assertEmpty(get_post_meta($id, 'test_test', true));

    $this->assertTrue(tangible_fields()->store_value('test', 'store'));
    $this->assertEquals('store', get_post_meta($id, 'test_test', true));
    $this->assertEquals('store', tangible_fields()->fetch_value('test'));

    $this->assertTrue(tangible_fields()->store_value('test', null)); // Cleanup.
    $this->assertEmpty(get_post_meta($id, 'test_test'));
  }

  public function test_fields_store_store_callbacks_meta_user() {
    $users = get_users();
    $id = current($users)->ID;

    $the_user_id = function() use (&$id) {
      return $id;
    };

    tangible_fields()->register_field('test', array_merge(
      tangible_fields()->_store_callbacks['meta']('user', $the_user_id),
      [ 'permission_callback' => '__return_true' ],
    ));

    $this->assertEmpty(get_user_meta($id, 'tf_test', true));

    $this->assertTrue(tangible_fields()->store_value('test', 'store'));
    $this->assertEquals('store', get_user_meta($id, 'tf_test', true));
    $this->assertEquals('store', tangible_fields()->fetch_value('test'));

    $this->assertTrue(tangible_fields()->store_value('test', null)); // Cleanup.
    $this->assertEmpty(get_user_meta($id, 'tf_test'));

    $id = 0;
    $this->assertWPErrorCode('tf-error', tangible_fields()->store_value('test', 'store'));
  }

  public function test_fields_store_permission_custom_permissions() {
    $allowed = false;

    tangible_fields()->register_field('test', array_merge(
      tangible_fields()->_store_callbacks['memory'](),
      [
        'permission_callback_store' => function() use (&$allowed) {
          return $allowed;
        },
        'permission_callback_fetch' => function() use (&$allowed) {
          return $allowed;
        },
      ]
    ));

    $this->assertWPErrorCode('tf-no-permission', tangible_fields()->store_value('test', 'store'));
    $this->assertWPErrorCode('tf-no-permission', tangible_fields()->fetch_value('test'));

    $allowed = true;
    $this->assertTrue(tangible_fields()->store_value('test', 'store'));
    $this->assertEquals('store', tangible_fields()->fetch_value('test'));

    $allowed = false;
    $this->assertWPErrorCode('tf-no-permission', tangible_fields()->fetch_value('test'));

    $allowed = true;
    tangible_fields()->store_value('test', null); // Cleanup.
  }

  public function test_fields_store_permission_custom_permission() {
    $allowed = false;

    tangible_fields()->register_field('test', array_merge(
      tangible_fields()->_store_callbacks['memory'](),
      [
        'permission_callback' => function() use (&$allowed) {
          return $allowed;
        },
      ]
    ));

    $this->assertWPErrorCode('tf-no-permission', tangible_fields()->store_value('test', 'store'));
    $this->assertWPErrorCode('tf-no-permission', tangible_fields()->fetch_value('test'));

    $allowed = true;
    $this->assertTrue(tangible_fields()->store_value('test', 'store'));
    $this->assertEquals('store', tangible_fields()->fetch_value('test'));

    $allowed = false;
    $this->assertWPErrorCode('tf-no-permission', tangible_fields()->fetch_value('test'));

    $allowed = true;
    tangible_fields()->store_value('test', null); // Cleanup.
  }

  public function test_fields_store_permission_undefined() {
    tangible_fields()->register_field('test', tangible_fields()->_store_callbacks['memory']());

    $this->assertWPErrorCode('tf-no-permission', tangible_fields()->store_value('test', 'store'));
    $this->assertWPErrorCode('tf-no-permission', tangible_fields()->fetch_value('test'));
  }

  public function test_fields_store_permission_callback_empty() {
    tangible_fields()->register_field('test', array_merge(
      tangible_fields()->_store_callbacks['memory'](),
      tangible_fields()->_permission_callbacks([])
    ));

    $this->assertWPErrorCode('tf-no-permission', tangible_fields()->store_value('test', 'store'));
    $this->assertWPErrorCode('tf-no-permission', tangible_fields()->fetch_value('test'));
  }

  public function test_fields_store_permission_callback_unknown() {
    $errored = [];
    set_error_handler(function($errno, $errstr, ...$args) use (&$errored) {
      $errored[] = [$errno, $errstr];
    });

    tangible_fields()->register_field('test', array_merge(
      tangible_fields()->_store_callbacks['memory'](),
      tangible_fields()->_permission_callbacks([
        'store' => 'unknown',
        'fetch' => 'unknown'
      ])
    ));

    restore_error_handler();

    $this->assertNotNull($errored, 'unknown permission callback did not trigger a warning');
    $this->assertCount(2, $errored);
    $this->assertEquals($errored[0], $errored[1], 'the two warnings are not the same');
    [$errno, $errstr] = $errored[0];

    $this->assertEquals(E_USER_WARNING, $errno, 'unknown permission callback did not trigger an E_USER_WARNING');

    $this->assertWPErrorCode('tf-no-permission', tangible_fields()->store_value('test', 'store'));
    $this->assertWPErrorCode('tf-no-permission', tangible_fields()->fetch_value('test'));
  }

  public function test_fields_store_permission_callbacks_always_allow() {
    tangible_fields()->register_field('test', array_merge(
      tangible_fields()->_store_callbacks['memory'](),
      tangible_fields()->_permission_callbacks([
        'store' => 'always_allow',
        'fetch' => 'always_allow',
      ])
    ));

    $this->assertTrue(tangible_fields()->store_value('test', 'store'));
    $this->assertEquals('store', tangible_fields()->fetch_value('test'));

    tangible_fields()->store_value('test', null); // Cleanup.
  }

  public function test_fields_store_permission_callbacks_user_can() {
    $password = '';
    $current_password = function() use (&$password) {
      return $password;
    };

    tangible_fields()->register_field('test', array_merge(
      tangible_fields()->_store_callbacks['memory'](),
      tangible_fields()->_permission_callbacks([
        'store' => ['user_can', 'letmein', 'hunter2', $current_password],
        'fetch' => 'always_allow',
      ])
    ));

    add_filter('map_meta_cap', $map_meta_cap_filter = function($caps, $cap, $user_id, $args) {
      list ($expected, $actual) = $args;
      return $expected === $actual ? ['exist'] : ['do_not_allow'];
    }, 10, 4);

    $this->assertWPErrorCode('tf-no-permission', tangible_fields()->store_value('test', 'store'));
    $this->assertNull(tangible_fields()->fetch_value('test'));

    $password = 'hunter2';

    $this->assertTrue(tangible_fields()->store_value('test', 'store'));
    $this->assertEquals('store', tangible_fields()->fetch_value('test'));

    tangible_fields()->store_value('test', null); // Cleanup.
    remove_filter('map_meta_cap', $map_meta_cap_filter, 10);
  }

  public function test_fields_store_validation_callbacks_required() {
    tangible_fields()->register_field('test', array_merge(
      tangible_fields()->_store_callbacks['memory'](),
      tangible_fields()->_permission_callbacks([
        'store' => 'always_allow',
        'fetch' => 'always_allow',
      ]),
      [
        'validation_callbacks' => [
          tangible_fields()->_validation_callback('required'),
        ]
      ]
    ));

    $this->assertWPErrorCode('tf-validation', tangible_fields()->store_value('test', ''));
    $this->assertTrue(tangible_fields()->store_value('test', 'store'));

    tangible_fields()->store_value('test', null); // Cleanup.
  }

  public function test_fields_store_validation_callbacks_required_custom_message() {
    tangible_fields()->register_field('test', array_merge(
      tangible_fields()->_store_callbacks['memory'](),
      tangible_fields()->_permission_callbacks([
        'store' => 'always_allow',
        'fetch' => 'always_allow',
      ]),
      [
        'validation_callbacks' => [
          tangible_fields()->_validation_callback('required', 'You MUST fill this in!'),
        ],
      ]
    ));

    $this->assertWPErrorCode('tf-validation', $error = tangible_fields()->store_value('test', ''));
    $this->assertEquals('You MUST fill this in!', $error->get_error_message());
  }

  public function test_fields_store_ajax_should_not_exit_in_testmode() {
    $result = tangible_fields()->__send_ajax([
      'test' => 'me',
    ]);
    $this->assertEquals(['test' => 'me'], $result);
  }

  public function test_fields_store_ajax_registered() {
    $this->assertEquals(10, has_action('wp_ajax_tangible_fields_store', [tangible_fields(), '_ajax_store_callback']), 'AJAX is not registered');
    $this->assertEquals(10, has_action('wp_ajax_tangible_fields_fetch', [tangible_fields(), '_ajax_fetch_callback']), 'AJAX is not registered');
  }

  public function test_fields_store_ajax_not_registered_for_logged_out_users() {
    $this->assertFalse(has_action('wp_ajax_nopriv_tangible_fields_store'), 'Logged-out store must not be registered');
    $this->assertFalse(has_action('wp_ajax_nopriv_tangible_fields_fetch'), 'Logged-out fetch must not be registered');
  }

  public function test_fields_store_ajax_store_errors() {
    $this->ajax_as('administrator');
    $response = tangible_fields()->_ajax_store_callback();

    $this->assertEquals([
      'success' => false,
      'error' => 'Unknown field ',
    ], $response);

    $_GET['name'] = 'test';
    $response = tangible_fields()->_ajax_store_callback();

    $this->assertEquals([
      'success' => false,
      'error' => 'Unknown field test',
    ], $response);

    tangible_fields()->register_field('test', [
      'type' => 'text',
      'permission_callback_ajax_store' => '__return_true',
    ]);

    $this->ajax_as('administrator');
    $response = tangible_fields()->_ajax_store_callback();

    $this->assertEquals([
      'success' => false,
      'error' => 'Unknown store callback for test',
    ], $response);

    unset($_GET['name']);
  }

  public function test_fields_store_ajax_store() {
    $this->ajax_as('administrator');

    tangible_fields()->register_field('test', array_merge(
      tangible_fields()->_store_callbacks['memory'](),
      tangible_fields()->_permission_callbacks([
        'store' => 'always_allow',
        'fetch' => 'always_allow',
        'ajax_store' => ['user_can', 'manage_options'],
      ]),
      [
        'validation_callbacks' => [
          tangible_fields()->_validation_callback('required', 'You MUST fill this in!'),
        ],
      ]
    ));

    $_GET['name'] = 'test';
    $response = tangible_fields()->_ajax_store_callback();

    $this->assertEquals([
      'success' => false,
      'error' => 'You MUST fill this in!',
    ], $response);

    $_REQUEST['value'] = 42;
    $response = tangible_fields()->_ajax_store_callback();

    $this->assertEquals([
      'success' => true,
      'error' => null
    ], $response);

    $this->assertEquals(42, tangible_fields()->fetch_value('test'));

    unset($_REQUEST['value']);

    tangible_fields()->registered_fields = [];
    tangible_fields()->register_field('test', array_merge(
      tangible_fields()->_store_callbacks['memory'](),
      tangible_fields()->_permission_callbacks([
        'store' => 'always_allow',
        'fetch' => 'always_allow',
        'ajax_store' => ['user_can', 'manage_options'],
      ])
    ));

    $response = tangible_fields()->_ajax_store_callback();
    $this->assertNull(tangible_fields()->fetch_value('test'));

    unset($_GET['name']);
  }

  public function test_fields_store_ajax_fetch_errors() {
    $this->ajax_as('administrator');
    $response = tangible_fields()->_ajax_fetch_callback();

    $this->assertEquals([
      'success' => false,
      'error' => 'Unknown field ',
    ], $response);

    $_GET['name'] = 'test';

    $response = tangible_fields()->_ajax_fetch_callback();

    $this->assertEquals([
      'success' => false,
      'error' => 'Unknown field test',
    ], $response);

    tangible_fields()->register_field('test', [
      'type' => 'text',
      'permission_callback_ajax_fetch' => '__return_true',
    ]);

    $this->ajax_as('administrator');
    $response = tangible_fields()->_ajax_fetch_callback();

    $this->assertEquals([
      'success' => false,
      'error' => 'Unknown fetch callback for test',
    ], $response);

    unset($_GET['name']);
  }

  public function test_fields_store_ajax_name_is_sanitized() {
    $this->ajax_as('administrator');
    $_GET['name'] = '<img src=x onerror=alert(1)>test';

    foreach ( ['_ajax_fetch_callback', '_ajax_store_callback'] as $callback ) {
      $response = tangible_fields()->$callback();

      $this->assertEquals([
        'success' => false,
        'error' => 'Unknown field test',
      ], $response);
    }

    unset($_GET['name']);
  }

  public function test_fields_store_ajax_fetch() {
    $this->ajax_as('administrator');

    tangible_fields()->register_field('test', array_merge(
      tangible_fields()->_store_callbacks['memory'](),
      tangible_fields()->_permission_callbacks([
        'store' => 'always_allow',
        'fetch' => 'always_allow',
        'ajax_fetch' => ['user_can', 'manage_options'],
      ])
    ));

    $_GET['name'] = 'test';

    $response = tangible_fields()->_ajax_fetch_callback();

    $this->assertEquals([
      'success' => true,
      'error' => null,
      'value' => null,
    ], $response);

    unset($_GET['name']);
  }

  /**
   * The SearchSync case: a value PHP reads for anyone ("fetch" => always_allow)
   * must not be readable over AJAX unless the field opts in.
   */
  public function test_fields_store_ajax_fetch_public_read_is_not_ajax_readable() {
    $this->register_public_field('test', 'api-key');
    $_GET['name'] = 'test';

    // Logged out.
    $this->assertEquals(['success' => false, 'error' => 'You must be logged in'], tangible_fields()->_ajax_fetch_callback());

    // Even an administrator: the field did not opt in to AJAX.
    $this->ajax_as('administrator');
    $this->assertEquals(['success' => false, 'error' => 'Access denied to fetch value for test'], tangible_fields()->_ajax_fetch_callback());

    // PHP reads are unaffected, logged in or not.
    $this->assertEquals('api-key', tangible_fields()->fetch_value('test'));
    wp_set_current_user(0);
    $this->assertEquals('api-key', tangible_fields()->fetch_value('test'));
  }

  public function test_fields_store_ajax_fetch_logged_out_refused() {
    $this->register_public_field('test', 'secret', [ 'ajax_fetch' => 'always_allow' ]);
    $_GET['name'] = 'test';
    $_REQUEST['_wpnonce'] = wp_create_nonce(tangible_fields()->ajax_nonce_action);

    $this->assertEquals(['success' => false, 'error' => 'You must be logged in'], tangible_fields()->_ajax_fetch_callback());
  }

  public function test_fields_store_ajax_fetch_requires_nonce() {
    $this->register_public_field('test', 'secret', [ 'ajax_fetch' => ['user_can', 'manage_options'] ]);
    $_GET['name'] = 'test';
    $this->ajax_as('administrator');

    unset($_REQUEST['_wpnonce']);
    $response = tangible_fields()->_ajax_fetch_callback();
    $this->assertEquals(['success' => false, 'error' => 'Invalid or expired nonce'], $response);

    $_REQUEST['_wpnonce'] = 'not-a-nonce';
    $response = tangible_fields()->_ajax_fetch_callback();
    $this->assertEquals(['success' => false, 'error' => 'Invalid or expired nonce'], $response);
  }

  public function test_fields_store_ajax_fetch_subscriber_refused_admin_allowed() {
    $this->register_public_field('test', 'secret', [ 'ajax_fetch' => ['user_can', 'manage_options'] ]);
    $_GET['name'] = 'test';

    $this->ajax_as('subscriber');
    $this->assertEquals(['success' => false, 'error' => 'Access denied to fetch value for test'], tangible_fields()->_ajax_fetch_callback());

    $this->ajax_as('administrator');
    $response = tangible_fields()->_ajax_fetch_callback();
    $this->assertEquals(['success' => true, 'error' => null, 'value' => 'secret'], $response);
  }

  public function test_fields_store_ajax_fetch_also_requires_fetch_permission() {
    tangible_fields()->register_field('test', array_merge(
      tangible_fields()->_store_callbacks['memory'](),
      tangible_fields()->_permission_callbacks([
        'ajax_fetch' => 'always_allow',
      ])
    ));
    $_GET['name'] = 'test';
    $this->ajax_as('administrator');

    $response = tangible_fields()->_ajax_fetch_callback();
    $this->assertEquals(['success' => false, 'error' => 'Access denied to fetch value for test'], $response);
  }

  public function test_fields_store_ajax_store_logged_out_and_subscriber_refused_admin_allowed() {
    $this->register_public_field('test', 'before', [ 'ajax_store' => ['user_can', 'manage_options'] ]);
    $_GET['name'] = 'test';
    $_REQUEST['value'] = 'after';

    // Logged out, even with a nonce.
    $_REQUEST['_wpnonce'] = wp_create_nonce(tangible_fields()->ajax_nonce_action);
    $this->assertEquals(['success' => false, 'error' => 'You must be logged in'], tangible_fields()->_ajax_store_callback());
    $this->assertEquals('before', tangible_fields()->fetch_value('test'));

    $this->ajax_as('subscriber');
    $this->assertEquals(['success' => false, 'error' => 'Access denied to store value for test'], tangible_fields()->_ajax_store_callback());
    $this->assertEquals('before', tangible_fields()->fetch_value('test'));

    $this->ajax_as('administrator');
    unset($_REQUEST['_wpnonce']);
    $this->assertEquals(['success' => false, 'error' => 'Invalid or expired nonce'], tangible_fields()->_ajax_store_callback());
    $this->assertEquals('before', tangible_fields()->fetch_value('test'));

    $_REQUEST['_wpnonce'] = wp_create_nonce(tangible_fields()->ajax_nonce_action);
    $this->assertEquals(['success' => true, 'error' => null], tangible_fields()->_ajax_store_callback());
    $this->assertEquals('after', tangible_fields()->fetch_value('test'));
  }

  /**
   * Login and nonce are checked before the field is looked up, so a caller
   * without a nonce can't tell which fields exist.
   */
  public function test_fields_store_ajax_does_not_reveal_fields_without_nonce() {
    $this->register_public_field('test', 'value');
    wp_set_current_user(self::factory()->user->create(['role' => 'subscriber']));

    foreach ( ['test', 'does-not-exist'] as $name ) {
      $_GET['name'] = $name;
      foreach ( ['_ajax_fetch_callback', '_ajax_store_callback'] as $callback ) {
        $this->assertEquals(
          ['success' => false, 'error' => 'Invalid or expired nonce'],
          tangible_fields()->$callback()
        );
      }
    }
  }

  public function test_fields_store_ajax_store_unslashes_value() {
    $this->register_public_field('test', '', [ 'ajax_store' => ['user_can', 'manage_options'] ]);
    $_GET['name'] = 'test';
    $_REQUEST['value'] = wp_slash('it\'s "quoted" \\ here');
    $this->ajax_as('administrator');

    $this->assertEquals(['success' => true, 'error' => null], tangible_fields()->_ajax_store_callback());
    $this->assertEquals('it\'s "quoted" \\ here', tangible_fields()->fetch_value('test'));
  }

  public function test_fields_store_ajax_store_not_opted_in_refused() {
    $this->register_public_field('test', 'before');
    $_GET['name'] = 'test';
    $_REQUEST['value'] = 'after';
    $this->ajax_as('administrator');

    $this->assertEquals(['success' => false, 'error' => 'Access denied to store value for test'], tangible_fields()->_ajax_store_callback());
    $this->assertEquals('before', tangible_fields()->fetch_value('test'));

    // PHP writes are unaffected.
    $this->assertTrue(tangible_fields()->store_value('test', 'after'));
    $this->assertEquals('after', tangible_fields()->fetch_value('test'));
  }

  public function test_fields_store_ajax_fetch_never_returns_password_value() {
    $this->register_public_field('test', 'secret', [ 'ajax_fetch' => 'always_allow' ], [ 'type' => 'password' ]);
    $_GET['name'] = 'test';
    $this->ajax_as('administrator');

    $this->assertEquals(['success' => false, 'error' => 'Access denied to fetch value for test'], tangible_fields()->_ajax_fetch_callback());

    // PHP can still read it.
    $this->assertEquals('secret', tangible_fields()->fetch_value('test'));
  }

  public function test_fields_fetch_and_store_with_args() {

    $fields = tangible_fields();
    $data = [
      1 => [ 'value-1' => 'initial-value-item-1' ],
      2 => [ 'value-1' => 'initial-value-item-2' ],
    ];

    $fields->register_field('value-1', [
      'store_callback' => function( string $name, $value, array $args = [] ) use( &$data ) : bool {
        if( empty( $args['id'] ) ) return false;
        $data[ $args['id'] ][ $name ] = $value;
        return true;
      },
      'fetch_callback' => function( string $name, array $args = [] ) use( &$data ) {
        if( empty( $args['id'] ) ) return false;
        return $data[ $args['id'] ][ $name ] ?? false;
      },
      'permission_callback_fetch' => '__return_true',
      'permission_callback_store' => '__return_true'
    ] );

    $this->assertEquals(
      'initial-value-item-1',
      $fields->fetch_value( 'value-1', [ 'id' => 1 ] )
    );

    $this->assertEquals(
      'initial-value-item-2',
      $fields->fetch_value( 'value-1', [ 'id' => 2 ] )
    );

    $this->assertEquals(
      false,
      $fields->fetch_value( 'value-1', [ 'id' => 3 ] )
    );

    $fields->store_value( 'value-1', 'updated-value-item-1', [ 'id' => 1 ] );
    $fields->store_value( 'value-1', 'updated-value-item-2', [ 'id' => 2 ] );

    $this->assertEquals(
      'updated-value-item-1',
      $fields->fetch_value( 'value-1', [ 'id' => 1 ] )
    );

    $this->assertEquals(
      'updated-value-item-2',
      $fields->fetch_value( 'value-1', [ 'id' => 2 ] )
    );
  }
}
