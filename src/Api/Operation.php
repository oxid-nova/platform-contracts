<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Api;

use stdClass;

/**
 * One operation of the OpenAPI file, with what a caller must show to use it.
 *
 * @api The callers are in other packages: the kernel and the tests of the runtime image.
 */
final readonly class Operation
{
    /**
     * @param string $method HTTP method in upper case
     * @param string $path path as in the contract, without the version prefix: "/plugins/{pluginId}"
     * @param list<string> $scopes the scopes that the access token must hold
     */
    public function __construct(
        public string $id,
        public string $method,
        public string $path,
        public bool $needsClientCertificate,
        public bool $needsToken,
        public array $scopes,
    ) {
    }

    /**
     * @param mixed $security the "security" value that holds for the operation: a list with not more than one
     *                        requirement. The contract has no operation with alternatives.
     */
    public static function fromContract(string $id, string $method, string $path, mixed $security): self
    {
        if (!is_array($security) || count($security) > 1) {
            throw new ContractMismatch(sprintf('Operation "%s" has more than one security requirement.', $id));
        }
        $requirement = $security[0] ?? new stdClass();
        if (!$requirement instanceof stdClass) {
            throw new ContractMismatch(sprintf('The security requirement of operation "%s" is not a map.', $id));
        }
        $scopes = $requirement->oauth ?? [];

        return new self(
            $id,
            strtoupper($method),
            $path,
            isset($requirement->mTLS),
            isset($requirement->oauth),
            is_array($scopes) ? array_values(array_filter($scopes, is_string(...))) : [],
        );
    }
}
