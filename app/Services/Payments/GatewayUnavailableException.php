<?php

namespace App\Services\Payments;

use RuntimeException;

/** The payment gateway could not be reached (network or TLS failure), so nothing could be confirmed or started. */
class GatewayUnavailableException extends RuntimeException
{
}
