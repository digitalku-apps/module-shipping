<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping;

use RuntimeException;

/** Shipping failure with a message that is safe to show (never contains credentials). */
class ShippingException extends RuntimeException {}
