<?php
final class QueueRules
{
    public static function label(string $prefix, int $number): string
    {
        return sprintf('%s-%03d', $prefix, $number);
    }

    public static function minutes(int $ahead, int $perPerson): int
    {
        return $ahead * $perPerson;
    }

    public static function soon(int $ahead): bool
    {
        return $ahead <= 1;
    }
}
