<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Api;

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Helper;
use Opis\JsonSchema\Resolvers\SchemaResolver;
use Opis\JsonSchema\SchemaLoader;
use Opis\JsonSchema\Validator;
use stdClass;
use Symfony\Component\Yaml\Yaml;

/**
 * Reader of the OpenAPI file of the merchant API: the operations with their security requirements, and the
 * check of a request or a response against the schema of its operation. It is the one implementation of
 * these rules for the kernel and for the tests of each package.
 *
 * @api The callers are in other packages: the kernel and the tests of the runtime image.
 */
final class MerchantApi
{
    /** The contract files have no "$id". The validator loads them below this URI, so that references resolve. */
    private const string BASE_URI = 'https://contracts.oxid-nova.invalid/';
    private const string FILE_V1 = 'openapi/merchant-api.v1.yaml';
    private const string PROBLEM_SCHEMA = 'schemas/common/error.json';
    private const array METHODS = ['get', 'put', 'post', 'delete', 'patch'];

    /** @var array<string, Operation>|null */
    private ?array $operations = null;
    /** @var array<string, string> operation ID => JSON pointer of the operation in the document */
    private array $pointers = [];
    private ?Validator $validator = null;

    private function __construct(private readonly stdClass $document, private readonly string $file)
    {
    }

    public static function version1(): self
    {
        $document = Yaml::parseFile(dirname(__DIR__, 2) . '/' . self::FILE_V1, Yaml::PARSE_OBJECT_FOR_MAP);
        if (!$document instanceof stdClass) {
            throw new ContractMismatch(self::FILE_V1 . ' does not hold a map.');
        }

        return new self($document, self::FILE_V1);
    }

    /**
     * @return array<string, Operation> operation ID => operation
     */
    public function operations(): array
    {
        if ($this->operations !== null) {
            return $this->operations;
        }
        $operations = [];
        foreach (get_object_vars($this->node('/paths')) as $path => $item) {
            $methods = $item instanceof stdClass ? get_object_vars($item) : [];
            foreach (array_intersect_key($methods, array_flip(self::METHODS)) as $method => $definition) {
                $operations += $this->operationAt($path, $method, $definition, $operations);
            }
        }

        return $this->operations = $operations;
    }

    public function operation(string $operationId): Operation
    {
        return $this->operations()[$operationId]
            ?? throw new ContractMismatch(sprintf('The contract has no operation "%s".', $operationId));
    }

    /**
     * @return list<string> each scope that an access token can hold
     */
    public function scopes(): array
    {
        $scopes = $this->node('/components/securitySchemes/oauth/flows/clientCredentials/scopes');

        return array_map(strval(...), array_keys(get_object_vars($scopes)));
    }

    /**
     * @param mixed $body the decoded request body
     *
     * @return list<SchemaError> empty when the body agrees with the request schema of the operation
     */
    public function requestErrors(string $operationId, string $mediaType, mixed $body): array
    {
        $content = $this->operationPointer($operationId) . '/requestBody/content/';
        $schema = $content . self::escape($mediaType) . '/schema';
        if (!$this->has($schema)) {
            throw new ContractMismatch(sprintf('Operation "%s" has no %s request body.', $operationId, $mediaType));
        }

        return $this->errors($body, $this->file . '#' . $schema);
    }

    /**
     * Checks the path and query parameters of a request. A parameter comes as a text; the schema of the
     * contract gives its type. A parameter that the contract does not name is not checked.
     *
     * @param array<string, string> $path
     * @param array<string, string> $query
     *
     * @return list<SchemaError> one for each parameter that breaks the contract; the pointer is its name
     */
    public function parameterErrors(string $operationId, array $path, array $query): array
    {
        $given = ['path' => $path, 'query' => $query];
        $list = $this->operationPointer($operationId) . '/parameters';
        $errors = [];
        foreach (array_keys((array) $this->find($list)) as $index) {
            $pointer = $this->followReference($list . '/' . $index);
            $parameter = RequestParameter::fromContract($this->node($pointer));
            $text = $given[$parameter->place][$parameter->name] ?? null;
            $schema = $this->file . '#' . $pointer . '/schema';
            $found = $text === null ? [] : $this->errors($parameter->typed($text), $schema);
            $message = $text === null ? $parameter->errorWhenAbsent() : ($found[0]->message ?? null);
            $errors[] = $message === null ? null : new SchemaError($parameter->name, $message);
        }

        return array_values(array_filter($errors));
    }

    /**
     * @param mixed $body the decoded response body
     *
     * @return list<SchemaError> empty when the body agrees with the schema of the status, or of "default"
     */
    public function responseErrors(string $operationId, int $status, mixed $body): array
    {
        $responses = $this->operationPointer($operationId) . '/responses/';
        $response = $this->has($responses . $status) ? $responses . $status : $responses . 'default';
        if (!$this->has($response)) {
            throw new ContractMismatch(sprintf('Operation "%s" declares no response %d.', $operationId, $status));
        }
        $response = $this->followReference($response);
        foreach (array_keys(get_object_vars($this->node($response . '/content'))) as $mediaType) {
            $schema = $response . '/content/' . self::escape($mediaType) . '/schema';

            return $this->errors($body, $this->file . '#' . $schema);
        }

        throw new ContractMismatch(sprintf('Response %d of operation "%s" has no body.', $status, $operationId));
    }

    /**
     * @param mixed $body the decoded body of an error response
     *
     * @return list<SchemaError> empty when the body is a problem details object of the contract
     */
    public function problemErrors(mixed $body): array
    {
        return $this->errors($body, self::PROBLEM_SCHEMA);
    }

    /**
     * @param array<string, Operation> $known the operations that are read up to now
     *
     * @return array<string, Operation> the operation at the path and method; empty when the path has no such method
     */
    private function operationAt(string $path, string $method, mixed $definition, array $known): array
    {
        if (!$definition instanceof stdClass) {
            return [];
        }
        $id = $definition->operationId ?? null;
        if (!is_string($id) || isset($known[$id])) {
            throw new ContractMismatch(sprintf('%s %s has no operationId of its own.', strtoupper($method), $path));
        }
        $security = $definition->security ?? $this->document->security ?? [];
        $this->pointers[$id] = '/paths/' . self::escape($path) . '/' . $method;

        return [$id => Operation::fromContract($id, $method, $path, $security)];
    }

    private function operationPointer(string $operationId): string
    {
        $this->operation($operationId);

        return $this->pointers[$operationId];
    }

    /**
     * @return list<SchemaError>
     */
    private function errors(mixed $body, string $schema): array
    {
        // A path with a parameter holds braces, which a URI must not hold as they are.
        $uri = self::BASE_URI . str_replace(['{', '}'], ['%7B', '%7D'], $schema);
        $error = $this->validator()->validate(Helper::toJSON($body), $uri)->error();
        if ($error === null) {
            return [];
        }
        $errors = [];
        foreach ((new ErrorFormatter())->format($error) as $pointer => $messages) {
            foreach ((array) $messages as $message) {
                $errors[] = new SchemaError((string) $pointer, is_string($message) ? $message : 'invalid');
            }
        }

        return $errors;
    }

    private function validator(): Validator
    {
        if ($this->validator !== null) {
            return $this->validator;
        }
        $resolver = new SchemaResolver();
        $resolver->registerPrefix(self::BASE_URI, dirname(__DIR__, 2));
        $resolver->registerRaw((string) json_encode($this->document), self::BASE_URI . $this->file);
        $this->validator = new Validator(new SchemaLoader(null, $resolver));
        $this->validator->setMaxErrors(20);
        // Without this option the library writes the "default" values of a schema into the checked data.
        $this->validator->parser()->setOption('allowDefaults', false);

        return $this->validator;
    }

    /**
     * @return string the pointer itself, or the pointer that its "$ref" inside the document names
     */
    private function followReference(string $pointer): string
    {
        $reference = $this->node($pointer)->{'$ref'} ?? null;

        return is_string($reference) && str_starts_with($reference, '#/') ? substr($reference, 1) : $pointer;
    }

    private function has(string $pointer): bool
    {
        return $this->find($pointer) instanceof stdClass;
    }

    private function node(string $pointer): stdClass
    {
        $node = $this->find($pointer);

        return $node instanceof stdClass ? $node : throw new ContractMismatch('The contract has no map at ' . $pointer);
    }

    private function find(string $pointer): mixed
    {
        $node = $this->document;
        foreach (array_slice(explode('/', $pointer), 1) as $segment) {
            $key = str_replace(['~1', '~0'], ['/', '~'], $segment);
            $node = match (true) {
                $node instanceof stdClass => $node->{$key} ?? null,
                is_array($node) => $node[$key] ?? null,
                default => null,
            };
        }

        return $node;
    }

    private static function escape(string $segment): string
    {
        return str_replace(['~', '/'], ['~0', '~1'], $segment);
    }
}
