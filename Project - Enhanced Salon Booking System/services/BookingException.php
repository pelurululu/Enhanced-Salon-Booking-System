<?php

/**
 * An error whose message is safe to show to the customer.
 *
 * Technical errors (database, network) use other exception types. Those are
 * written to the log and the customer only sees a general message.
 */
class BookingException extends Exception
{
}
