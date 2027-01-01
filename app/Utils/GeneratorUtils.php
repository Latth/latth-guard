<?php

namespace App\Utils;

class GeneratorUtils
{
    /**
     * Belirtilen uzunlukta rastgele rakamlardan oluşan bir kod üretir.
     * Örn: generateNumericCode(6) -> "049128"
     */
    public static function generateNumericCode(int $length = 6): string
    {
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            // random_int, rand() fonksiyonuna göre kriptografik olarak daha güvenlidir.
            $code .= random_int(0, 9);
        }

        return $code;
    }
}
