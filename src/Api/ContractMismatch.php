<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Api;

use LogicException;

/**
 * The caller asks for something that the contract file does not hold: an operation, a status of an
 * operation, a request body. It is an error of the code, not of the request.
 */
final class ContractMismatch extends LogicException
{
}
