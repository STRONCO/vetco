<?php

namespace App\Core\Support;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

final class AuditDiff
{
    /**
     * Captura un snapshot normalizado de los campos rastreados de un modelo.
     *
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    public static function snapshot(Model $model, array $keys): array
    {
        $snapshot = [];
        foreach ($keys as $key) {
            $snapshot[$key] = self::normalize($model->getAttribute($key));
        }

        return $snapshot;
    }

    /**
     * Compara dos snapshots y devuelve únicamente los campos que cambiaron realmente.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @param  list<string>|null  $keys
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    public static function between(array $before, array $after, ?array $keys = null): array
    {
        $allKeys = $keys ?? array_values(array_unique(array_merge(array_keys($before), array_keys($after))));
        $oldDiff = [];
        $newDiff = [];

        foreach ($allKeys as $key) {
            $oldVal = self::normalize($before[$key] ?? null);
            $newVal = self::normalize($after[$key] ?? null);

            if (! self::areEqual($oldVal, $newVal)) {
                $oldDiff[$key] = $oldVal;
                $newDiff[$key] = $newVal;
            }
        }

        return [$oldDiff, $newDiff];
    }

    private static function normalize(mixed $value): mixed
    {
        if ($value instanceof CarbonInterface) {
            return $value->format('H:i:s') === '00:00:00'
                ? $value->toDateString()
                : $value->format('Y-m-d H:i');
        }

        if (is_bool($value)) {
            return $value;
        }

        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $trimmed = trim($value);

            return $trimmed === '' ? null : $trimmed;
        }

        return $value;
    }

    private static function areEqual(mixed $a, mixed $b): bool
    {
        if ($a === $b) {
            return true;
        }

        if (is_bool($a) || is_bool($b)) {
            return (bool) $a === (bool) $b;
        }

        if (is_numeric($a) && is_numeric($b)) {
            return abs((float) $a - (float) $b) < 0.00001;
        }

        return (string) ($a ?? '') === (string) ($b ?? '');
    }
}
