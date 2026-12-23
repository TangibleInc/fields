<?php
/**
 * What Fields takes from tangible/framework, and its own version of it for a
 * plugin that doesn't load the framework.
 *
 * The framework's is used whenever it is there, so nothing changes for the
 * plugins that load it. Both are looked up when they are needed, not when
 * this file loads: another plugin may load the framework later.
 */

defined('ABSPATH') or die();

/** The URL of a file in this module, wherever in wp-content the module is. */
$fields->asset_url = function(string $path) : string {

  if( function_exists('tangible\\framework\\module_url') ) {
    return tangible\framework\module_url( '/assets', __FILE__ ) . $path;
  }

  $file    = wp_normalize_path( __DIR__ . '/assets' . $path );
  $content = wp_normalize_path( WP_CONTENT_DIR );

  return strpos( $file, $content . '/' ) === 0
    ? content_url( substr( $file, strlen($content) ) )
    // A symlinked plugin: WordPress knows where it is linked from
    : plugins_url( 'assets' . $path, __FILE__ );
};

/**
 * A date to do calculations with: the framework's (Carbon), or our own, which
 * has the parts used here: `timestamp`, `add()` and `sub()`.
 */
$fields->create_date = function($value = 'now', string $timezone = '') {

  $timezone = $timezone ?: wp_timezone_string();

  if( function_exists('tangible\\date') ) {
    return $value === 'now'
      ? tangible\date()->now()
      : tangible\date( $value, $timezone );
  }

  require_once __DIR__ . '/standalone-date.php';

  return new Tangible\Fields\Date( (string) $value, new DateTimeZone($timezone) );
};

/** A timestamp as text, in the site's language. */
$fields->format_date = function(int $timestamp, $format, string $timezone) : string {

  if( function_exists('tangible\\date') ) {
    return tangible\date()
      ->fromTimestamp($timestamp)
      ->setTimezone($timezone)
      ->format($format);
  }

  return (string) wp_date( (string) $format, $timestamp, new DateTimeZone($timezone) );
};
