<?php

namespace App\Support;

class Bytes
{
    /** 1536 → "1,5 KB" */
    public static function human(int|float|null $bytes): string
    {
        $bytes = (float) $bytes;
        $unidades = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($unidades) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return number_format($bytes, $i === 0 ? 0 : 1, ',', '.').' '.$unidades[$i];
    }
}
