<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Internal;

/**
 * @internal
 */
final readonly class PayloadCast
{
    /**
     * @param array<int|string, mixed> $value
     * @return array<string, mixed>
     */
    public static function asStringKeyedArray(array $value): array
    {
        /** @var array<string, mixed> $value */
        return $value;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function arrayOrNull(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        /** @var array<string, mixed> $value */
        return $value;
    }

    public static function stringOrNull(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    public static function intOrNull(mixed $value): ?int
    {
        return is_int($value) ? $value : null;
    }

    public static function floatOrNull(mixed $value): ?float
    {
        return is_float($value) || is_int($value) ? (float) $value : null;
    }

    public static function boolOrNull(mixed $value): ?bool
    {
        return is_bool($value) ? $value : null;
    }

    /**
     * @return list<string>|null
     */
    public static function stringList(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $list = [];
        foreach ($value as $item) {
            if (is_string($item)) {
                $list[] = $item;
            }
        }

        return $list === [] ? null : $list;
    }

    /**
     * @return list<int>|null
     */
    public static function intList(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $list = [];
        foreach ($value as $item) {
            if (is_int($item)) {
                $list[] = $item;
            }
        }

        return $list === [] ? null : $list;
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    public static function arrayList(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $list = [];
        foreach ($value as $item) {
            if (is_array($item)) {
                /** @var array<string, mixed> $item */
                $list[] = $item;
            }
        }

        return $list === [] ? null : $list;
    }
}
