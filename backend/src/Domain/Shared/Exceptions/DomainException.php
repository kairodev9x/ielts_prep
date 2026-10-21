<?php

declare(strict_types=1);

namespace Domain\Shared\Exceptions;

use RuntimeException;

/**
 * Base for business-rule violations. App maps these to HTTP 409/422 in one place.
 */
abstract class DomainException extends RuntimeException {}
