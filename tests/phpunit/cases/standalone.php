<?php

/** With the framework loaded: our own versions give the same answers as its. */
class StandaloneMatchesFramework_TestCase extends WP_UnitTestCase {

  public function _dates() {
    $cases = [];
    foreach( [ 'Europe/Rome', '+05:30', 'UTC' ] as $timezone )
      foreach( [ '2024-01-31', '2024-02-29 13:45', '2024-03-31 01:30' ] as $value )
        foreach( [ 'minute', 'hour', 'day', 'week', 'month', 'year' ] as $unit )
          $cases []= [ $value, $timezone, $unit ];
    return $cases;
  }

  /** @dataProvider _dates */
  public function test_dates($value, $timezone, $unit) {
    require_once dirname( __DIR__, 3 ) . '/standalone-date.php';
    foreach( [ 'add', 'sub' ] as $method ) {
      $theirs = tangible\date( $value, $timezone );
      $ours   = new Tangible\Fields\Date( $value, new DateTimeZone($timezone) );
      $this->assertSame( $theirs->timestamp, $ours->timestamp );
      $theirs->$method( $unit, 5 );
      $ours->$method( $unit, 5 );
      $this->assertSame( $theirs->timestamp, $ours->timestamp, "$method 5 $unit" );
      // Not 'T': the framework's prints it as the letter, ours as the timezone
      foreach( [ 'Y-m-d H:i:s', 'l j F Y, g:i a', 'D, d M y P' ] as $format ) {
        $this->assertSame(
          tangible\date()->fromTimestamp($ours->timestamp)->setTimezone($timezone)->format($format),
          wp_date( $format, $ours->timestamp, new DateTimeZone($timezone) )
        );
      }
    }
  }
}
