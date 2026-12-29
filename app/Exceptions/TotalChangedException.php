<?php

namespace App\Exceptions;

/** A price or delivery fee changed after the customer opened checkout: show the new total before ordering. */
class TotalChangedException extends CheckoutException
{
}
