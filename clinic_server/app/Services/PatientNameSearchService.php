<?php

namespace App\Services;

use Overtrue\Pinyin\Pinyin;

class PatientNameSearchService
{
    public static function normalize(string $value): string
    {
        return preg_replace('/[\s\x{2019}\x{0027}-]+/u', '', mb_strtolower(trim($value))) ?? '';
    }

    /** @return array{name_pinyin: string, name_initials: string} */
    public static function keys(string $name): array
    {
        return [
            'name_pinyin' => self::normalize(Pinyin::name($name, 'none')->join('')),
            'name_initials' => self::normalize(Pinyin::nameAbbr($name)->join('')),
        ];
    }
}
