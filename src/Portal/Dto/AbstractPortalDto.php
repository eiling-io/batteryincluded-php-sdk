<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Base of the payloads of the portal api. A DTO wraps the json of the api instead of copying it into properties:
 * fields the SDK does not know yet survive reading a configuration and sending it back, and a missing field is `null`
 * instead of an error.
 */
abstract class AbstractPortalDto implements \JsonSerializable
{
    /**
     * Paths of json objects with free keys, `*` stands for every item of a list. PHP decodes an empty `{}` to an
     * empty array and would send it back as `[]`, which the api rejects.
     *
     * @var string[]
     */
    protected const MAPS = [];

    /**
     * @var array<int|string, mixed>
     */
    protected array $data = [];

    /**
     * Wraps the decoded json of the api.
     */
    public static function fromArray(array $data): static
    {
        // the constructors take the required fields of a new entry, the json of the api must not pass them
        $dto = (new \ReflectionClass(static::class))->newInstanceWithoutConstructor();
        $dto->data = $data;

        return $dto;
    }

    /**
     * @return static[]
     */
    public static function listFromArray(mixed $items): array
    {
        $dtos = [];
        foreach (is_array($items) ? $items : [] as $item) {
            if ($item instanceof static) {
                $dtos[] = $item;
            } elseif (is_array($item)) {
                $dtos[] = static::fromArray($item);
            }
        }

        return $dtos;
    }

    /**
     * The payload as plain array, nested DTOs included.
     */
    public function toArray(): array
    {
        return self::export($this->data);
    }

    /**
     * Copy without the given fields, e.g. the id the api puts into the url instead of the body.
     */
    public function without(string ...$keys): static
    {
        $dto = clone $this;
        foreach ($keys as $key) {
            unset($dto->data[$key]);
        }

        return $dto;
    }

    public function jsonSerialize(): array|object
    {
        $data = $this->toArray();
        foreach (static::MAPS as $path) {
            $data = self::markObject($data, explode('.', $path));
        }

        // a DTO is a json object, except for the lists some tests and callers wrap into it
        return $data === [] ? new \stdClass() : $data;
    }

    protected function read(string $path): mixed
    {
        $node = $this->data;
        foreach (explode('.', $path) as $segment) {
            if (!is_array($node) || !array_key_exists($segment, $node)) {
                return null;
            }
            $node = $node[$segment];
        }

        return $node;
    }

    /**
     * `null` removes the field, so it is not sent, unless the api knows `null` as value ($keepNull).
     */
    protected function write(string $path, mixed $value, bool $keepNull = false): static
    {
        $remove = $value === null && !$keepNull;
        $segments = explode('.', $path);
        $last = array_pop($segments);

        $node = &$this->data;
        foreach ($segments as $segment) {
            if (!isset($node[$segment]) || !is_array($node[$segment])) {
                if ($remove) {
                    return $this;
                }
                $node[$segment] = [];
            }
            $node = &$node[$segment];
        }

        if ($remove) {
            unset($node[$last]);
        } else {
            $node[$last] = $value;
        }

        return $this;
    }

    protected function readString(string $path): ?string
    {
        $value = $this->read($path);

        return is_scalar($value) ? (string) $value : null;
    }

    protected function readInt(string $path): ?int
    {
        $value = $this->read($path);

        return is_numeric($value) ? (int) $value : null;
    }

    protected function readNumber(string $path): int|float|null
    {
        $value = $this->read($path);
        if (is_int($value) || is_float($value)) {
            return $value;
        }

        return is_numeric($value) ? $value + 0 : null;
    }

    protected function readBool(string $path): ?bool
    {
        $value = $this->read($path);

        return is_bool($value) ? $value : null;
    }

    protected function readArray(string $path): array
    {
        $value = $this->read($path);

        return is_array($value) ? $value : [];
    }

    /**
     * @return string[]
     */
    protected function readStrings(string $path): array
    {
        $strings = [];
        foreach ($this->readArray($path) as $value) {
            if (is_scalar($value)) {
                $strings[] = (string) $value;
            }
        }

        return $strings;
    }

    /**
     * The items stay in the DTO as objects, so changing a returned item changes the payload.
     *
     * @template T of AbstractPortalDto
     *
     * @param class-string<T> $class
     *
     * @return T[]
     */
    protected function readDtos(string $key, string $class): array
    {
        $dtos = $class::listFromArray($this->data[$key] ?? []);
        $this->data[$key] = $dtos;

        return $dtos;
    }

    private static function export(array $data): array
    {
        foreach ($data as $key => $value) {
            if ($value instanceof self) {
                $data[$key] = $value->toArray();
            } elseif (is_array($value)) {
                $data[$key] = self::export($value);
            }
        }

        return $data;
    }

    /**
     * @param string[] $segments
     */
    private static function markObject(mixed $node, array $segments): mixed
    {
        if ($segments === []) {
            return $node === [] ? new \stdClass() : $node;
        }
        if (!is_array($node)) {
            return $node;
        }

        $segment = array_shift($segments);
        if ($segment === '*') {
            foreach ($node as $key => $value) {
                $node[$key] = self::markObject($value, $segments);
            }
        } elseif (array_key_exists($segment, $node)) {
            $node[$segment] = self::markObject($node[$segment], $segments);
        }

        return $node;
    }
}
