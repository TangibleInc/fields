<?php

class Standalone_TestCase extends WP_UnitTestCase {

  public function set_up() {
    parent::set_up();
    update_option('timezone_string', 'Europe/Rome');
    $GLOBALS['wp_styles']  = new WP_Styles();
    $GLOBALS['wp_scripts'] = new WP_Scripts();
    tangible_fields()->is_enqueued = false;
    tangible_fields()->set_context('default');
  }

  private function render_date(array $settings) : string {
    return tangible_fields()->render_value( '[[date::' . implode('::', array_map(
      function($name) use($settings) { return $name . '=' . $settings[ $name ]; },
      array_keys($settings)
    )) . ']]' );
  }

  public function test_it_loads_without_the_framework() {
    $this->assertFalse( class_exists('tangible\\framework') );
    $this->assertFalse( function_exists('tangible\\date') );
    $this->assertIsObject( tangible_fields() );
  }

  public function test_scripts_and_styles_point_at_this_module() {
    tangible_fields()->enqueue();
    foreach( [
      wp_scripts()->query('tangible-fields')->src        => '/assets/build/index.min.js',
      wp_styles()->query('tangible-fields-default')->src => '/assets/build/default/index.min.css',
      wp_styles()->query('tangible-fields-tui')->src     => '/assets/build/all.unlayered.min.css',
    ] as $url => $path ) {
      $this->assertStringStartsWith( 'http', $url );
      $this->assertStringEndsWith( $path, $url );
    }
  }

  public function test_a_field_renders_and_is_enqueued() {
    $html = tangible_fields()->render_field('standalone', [ 'type' => 'text', 'value' => 'Hello' ]);
    $this->assertStringContainsString( 'tangible-field-standalone', $html );
    $this->assertArrayHasKey( 'standalone', tangible_fields()->enqueued['fields'] );
  }

  public function test_a_date_value_renders_in_the_sites_timezone_or_utc() {
    $settings = [ 'date_type' => 'custom', 'custom_date_picker' => '2024-06-25', 'delay' => 'none', 'date_format' => 'custom', 'custom_date_format' => 'Y-m-d H:i' ];
    $this->assertSame( '2024-06-25 00:00', $this->render_date( $settings + [ 'date_timezone' => 'default' ] ) );
    $this->assertSame( '2024-06-24 22:00', $this->render_date( $settings + [ 'date_timezone' => 'utc' ] ) );
  }

  public function _delays() {
    return [
      [ 'after', 'minute', 5, '2024-01-31 00:05' ],
      [ 'after', 'week', 1, '2024-02-07 00:00' ],
      [ 'after', 'month', 1, '2024-03-02 00:00' ], // As Carbon: 31 February overflows
      [ 'after', 'year', 2, '2026-01-31 00:00' ],
      [ 'before', 'day', 31, '2023-12-31 00:00' ],
      [ 'before', 'hour', 1, '2024-01-30 23:00' ],
    ];
  }

  /** @dataProvider _delays */
  public function test_a_delay_is_added_or_taken_away($delay, $type, $number, $expected) {
    $this->assertSame( $expected, $this->render_date([
      'date_type' => 'custom', 'custom_date_picker' => '2024-01-31', 'delay' => $delay, 'delay_type' => $type, 'delay_number' => $number,
      'date_format' => 'custom', 'custom_date_format' => 'Y-m-d H:i', 'date_timezone' => 'default',
    ]) );
  }

  public function test_the_date_filter_still_gets_a_date_it_can_change() {
    $filter = function($date) { return $date->add('day', 1); };
    add_filter( 'tangible_fields_dynamic_value_general_date', $filter );
    $result = $this->render_date([ 'date_type' => 'custom', 'custom_date_picker' => '2024-06-25', 'delay' => 'none', 'date_format' => 'custom', 'custom_date_format' => 'Y-m-d', 'date_timezone' => 'default' ]);
    remove_filter( 'tangible_fields_dynamic_value_general_date', $filter );
    $this->assertSame( '2024-06-26', $result );
  }
}
