<?php

namespace Tangible\Fields;

defined('ABSPATH') or die();

/**
 * The part of the framework's date object that Fields uses, for a site
 * without the framework. See standalone.php.
 */
class Date extends \DateTime {

  public function __get($name) {
    return $name === 'timestamp' ? $this->getTimestamp() : null;
  }

  /** add('day', 3), or a DateInterval as PHP's own takes. */
  #[\ReturnTypeWillChange]
  public function add($unit, $number = 1) {
    return $unit instanceof \DateInterval
      ? parent::add($unit)
      : $this->modify( sprintf('%+d %s', $number, $unit) );
  }

  #[\ReturnTypeWillChange]
  public function sub($unit, $number = 1) {
    return $unit instanceof \DateInterval
      ? parent::sub($unit)
      : $this->modify( sprintf('%+d %s', -$number, $unit) );
  }
}
