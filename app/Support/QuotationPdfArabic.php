<?php

namespace App\Support;

/**
 * Arabic shaping for legacy Dompdf quotation PDFs only.
 * Does not change stored data or any other invoice generator.
 */
final class QuotationPdfArabic
{
    private static $forms = [
        'ء' => ['ﺀ'],
        'آ' => ['ﺁ', 'ﺂ'],
        'أ' => ['ﺃ', 'ﺄ'],
        'ؤ' => ['ﺅ', 'ﺆ'],
        'إ' => ['ﺇ', 'ﺈ'],
        'ئ' => ['ﺉ', 'ﺊ', 'ﺋ', 'ﺌ'],
        'ا' => ['ﺍ', 'ﺎ'],
        'ب' => ['ﺏ', 'ﺐ', 'ﺑ', 'ﺒ'],
        'ة' => ['ﺓ', 'ﺔ'],
        'ت' => ['ﺕ', 'ﺖ', 'ﺗ', 'ﺘ'],
        'ث' => ['ﺙ', 'ﺚ', 'ﺛ', 'ﺜ'],
        'ج' => ['ﺝ', 'ﺞ', 'ﺟ', 'ﺠ'],
        'ح' => ['ﺡ', 'ﺢ', 'ﺣ', 'ﺤ'],
        'خ' => ['ﺥ', 'ﺦ', 'ﺧ', 'ﺨ'],
        'د' => ['ﺩ', 'ﺪ'],
        'ذ' => ['ﺫ', 'ﺬ'],
        'ر' => ['ﺭ', 'ﺮ'],
        'ز' => ['ﺯ', 'ﺰ'],
        'س' => ['ﺱ', 'ﺲ', 'ﺳ', 'ﺴ'],
        'ش' => ['ﺵ', 'ﺶ', 'ﺷ', 'ﺸ'],
        'ص' => ['ﺹ', 'ﺺ', 'ﺻ', 'ﺼ'],
        'ض' => ['ﺽ', 'ﺾ', 'ﺿ', 'ﻀ'],
        'ط' => ['ﻁ', 'ﻂ', 'ﻃ', 'ﻄ'],
        'ظ' => ['ﻅ', 'ﻆ', 'ﻇ', 'ﻈ'],
        'ع' => ['ﻉ', 'ﻊ', 'ﻋ', 'ﻌ'],
        'غ' => ['ﻍ', 'ﻎ', 'ﻏ', 'ﻐ'],
        'ف' => ['ﻑ', 'ﻒ', 'ﻓ', 'ﻔ'],
        'ق' => ['ﻕ', 'ﻖ', 'ﻗ', 'ﻘ'],
        'ك' => ['ﻙ', 'ﻚ', 'ﻛ', 'ﻜ'],
        'ل' => ['ﻝ', 'ﻞ', 'ﻟ', 'ﻠ'],
        'م' => ['ﻡ', 'ﻢ', 'ﻣ', 'ﻤ'],
        'ن' => ['ﻥ', 'ﻦ', 'ﻧ', 'ﻨ'],
        'ه' => ['ﻩ', 'ﻪ', 'ﻫ', 'ﻬ'],
        'و' => ['ﻭ', 'ﻮ'],
        'ى' => ['ﻯ', 'ﻰ'],
        'ي' => ['ﻱ', 'ﻲ', 'ﻳ', 'ﻴ'],
        'لآ' => ['ﻵ', 'ﻶ'],
        'لأ' => ['ﻷ', 'ﻸ'],
        'لإ' => ['ﻹ', 'ﻺ'],
        'لا' => ['ﻻ', 'ﻼ'],
    ];

    public static function visual($value)
    {
        $text = (string) ($value ?? '');
        if ($text === '') {
            return $text;
        }

        $result = preg_replace_callback(
            '/[\x{0621}-\x{063A}\x{0641}-\x{064A}]+(?:[ \t]+[\x{0621}-\x{063A}\x{0641}-\x{064A}]+)*/u',
            function ($match) {
                return self::shape($match[0]);
            },
            $text
        );
        return $result === null ? $text : $result;
    }

    private static function shape($run)
    {
        $letters = preg_split('//u', $run, -1, PREG_SPLIT_NO_EMPTY);
        $tokens = [];
        $count = count($letters);
        for ($i = 0; $i < $count; $i++) {
            if ($letters[$i] === 'ل' && $i + 1 < $count
                && isset(self::$forms['ل' . $letters[$i + 1]])) {
                $tokens[] = 'ل' . $letters[++$i];
            } else {
                $tokens[] = $letters[$i];
            }
        }

        $shaped = [];
        $last = count($tokens) - 1;
        foreach ($tokens as $i => $letter) {
            if (!isset(self::$forms[$letter])) {
                $shaped[] = $letter;
                continue;
            }

            $forms = self::$forms[$letter];
            $before = $i > 0 && isset(self::$forms[$tokens[$i - 1]])
                ? self::$forms[$tokens[$i - 1]] : [];
            $after = $i < $last && isset(self::$forms[$tokens[$i + 1]])
                ? self::$forms[$tokens[$i + 1]] : [];

            $joinBefore = count($forms) >= 2 && count($before) >= 4;
            $joinAfter = count($forms) >= 4 && count($after) >= 2;

            if ($joinBefore && $joinAfter) {
                $shaped[] = $forms[3];
            } elseif ($joinBefore) {
                $shaped[] = $forms[1];
            } elseif ($joinAfter) {
                $shaped[] = $forms[2];
            } else {
                $shaped[] = $forms[0];
            }
        }

        return implode('', array_reverse($shaped));
    }
}
