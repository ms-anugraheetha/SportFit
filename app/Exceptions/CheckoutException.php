<?php

namespace App\Exceptions;

use RuntimeException;

/** A problem the customer can understand (empty cart, item sold out...). The message is shown to them. */
class CheckoutException extends RuntimeException
{
}
