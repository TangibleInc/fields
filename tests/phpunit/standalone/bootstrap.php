<?php
/**
 * Fields on its own, as a plugin that doesn't load tangible/framework has it:
 *
 *   vendor/bin/phpunit -c phpunit.standalone.xml
 */

$tests_dir = getenv('WP_TESTS_DIR') ?: ( getenv('WORDPRESS_DEVELOP_DIR') ?: __DIR__ . '/../../../wordpress-develop' ) . '/tests/phpunit';

require_once $tests_dir . '/includes/functions.php';

tests_add_filter('muplugins_loaded', function() {
	require __DIR__ . '/../../../index.php';
});

require $tests_dir . '/includes/bootstrap.php';
