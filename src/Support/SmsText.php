<?php

namespace Foziluff\SmsRason\Support;

/**
 * What the gateway takes as an SMS text: 1–1530 characters in at most 10 parts, no control characters but
 * tab, `\n` and `\r`. GSM-7 texts fit 160 characters (153 a part when split; `€^{}[]~|\` count twice),
 * anything else (Cyrillic, emoji) is UCS-2: 70 (67 a part, an emoji takes two). Mirrors the gateway's own
 * count, so a text it would refuse never costs a request.
 */
final class SmsText
{
    public const int MAX_LENGTH = 1530;

    public const int MAX_SEGMENTS = 10;

    public const string ALLOWED_PATTERN = '/^[^\x00-\x08\x0B\x0C\x0E-\x1F\x7F]*$/uD';

    private const string GSM_BASIC = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";

    private const string GSM_EXTENSION = "^{}\\[~]|€\f";

    private const int GSM_SINGLE = 160;

    private const int GSM_PART = 153;

    private const int UCS2_SINGLE = 70;

    private const int UCS2_PART = 67;

    /** The number of parts the text goes in (an empty text is one, as the gateway counts it). */
    public static function segments(string $text): int
    {
        $characters = mb_str_split($text);
        $basic = array_flip(mb_str_split(self::GSM_BASIC));
        $extension = array_flip(mb_str_split(self::GSM_EXTENSION));

        $septets = [];
        foreach ($characters as $character) {
            if (isset($basic[$character])) {
                $septets[] = 1;
            } elseif (isset($extension[$character])) {
                $septets[] = 2;
            } else {
                $septets = null;
                break;
            }
        }
        if ($septets !== null) {
            return self::count($septets, self::GSM_SINGLE, self::GSM_PART);
        }

        return self::count(array_map(fn (string $character) => mb_ord($character) > 0xFFFF ? 2 : 1, $characters), self::UCS2_SINGLE, self::UCS2_PART);
    }

    /** Whether the gateway takes the text. */
    public static function fits(string $text): bool
    {
        $length = mb_strlen($text);

        return $length >= 1 && $length <= self::MAX_LENGTH
            && preg_match(self::ALLOWED_PATTERN, $text) === 1
            && self::segments($text) <= self::MAX_SEGMENTS;
    }

    /**
     * A character never splits between two parts, so a two-unit one at a part's end opens the next part.
     *
     * @param  list<int>  $sizes
     */
    private static function count(array $sizes, int $single, int $part): int
    {
        if (array_sum($sizes) <= $single) {
            return 1;
        }

        $segments = 1;
        $used = 0;
        foreach ($sizes as $size) {
            if ($used + $size > $part) {
                $segments++;
                $used = 0;
            }
            $used += $size;
        }

        return $segments;
    }
}
