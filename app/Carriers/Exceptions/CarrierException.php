<?php

namespace App\Carriers\Exceptions;

use RuntimeException;

/**
 * The message is shown to the user as it is, so it never carries internal details.
 */
abstract class CarrierException extends RuntimeException {}
