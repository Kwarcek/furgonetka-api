<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Http;

use BackedEnum;
use JsonSerializable;

final readonly class QueryString
{
    /**
     * @param array<string, mixed> $parameters
     */
    public static function build(array $parameters): string
    {
        $pairs = [];
        self::appendEntries($parameters, '', $pairs);

        return implode('&', $pairs);
    }

    /**
     * @param array<int|string, mixed> $values
     * @param list<string> $pairs
     */
    private static function appendEntries(array $values, string $prefix, array &$pairs): void
    {
        $isList = array_is_list($values);

        foreach ($values as $key => $value) {
            if ($value === null) {
                continue;
            }

            if ($value instanceof JsonSerializable) {
                $value = $value->jsonSerialize();
            }

            if ($prefix === '') {
                $rawKey = (string) $key;
                $currentKey = str_ends_with($rawKey, '[]') ? substr($rawKey, 0, -2) : $rawKey;
                $forceBracket = str_ends_with($rawKey, '[]');
            } elseif ($isList) {
                $currentKey = $prefix . '[]';
                $forceBracket = false;
            } else {
                $currentKey = $prefix . '[' . $key . ']';
                $forceBracket = false;
            }

            if (is_array($value)) {
                if ($forceBracket && array_is_list($value)) {
                    foreach ($value as $item) {
                        if ($item !== null) {
                            $encodedKey = rawurlencode($currentKey . '[]');
                            $pairs[] = $encodedKey . '=' . rawurlencode(self::scalarToString($item));
                        }
                    }
                } else {
                    self::appendEntries($value, $currentKey, $pairs);
                }

                continue;
            }

            $finalKey = $forceBracket ? $currentKey . '[]' : $currentKey;
            $pairs[] = rawurlencode($finalKey) . '=' . rawurlencode(self::scalarToString($value));
        }
    }

    private static function scalarToString(mixed $value): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_int($value) || is_float($value) || is_string($value)) {
            return (string) $value;
        }

        return '';
    }
}
