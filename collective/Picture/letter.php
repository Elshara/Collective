<?php
namespace Collective;

/**
 * Returns the lines of a letter or a digit as a path in a square of 100 × 100, or null for signs that are not known here.
 * They were drawn for this program, so that it needs no font.
 *
 *     Picture::letter('l')  →  'M30 15L30 85L74 85'
 *     Picture::letter('Ä') === Picture::letter('A')  →  true
 *     Picture::letter('Е') === Picture::letter('E')  →  true
 *     Picture::letter('花')  →  null
 */
return function (string $letter): ?string {
    static $paths = ['A' => 'M22 85L50 15L78 85M32 61L68 61', 'B' => 'M28 48L52 48C76 48 76 15 52 15L28 15L28 85L54 85C82 85 82 48 52 48', 'C' => 'M78 31C66 8 22 8 22 50C22 92 66 92 78 69', 'D' => 'M26 15L26 85L46 85C90 85 90 15 46 15L26 15',
        'E' => 'M74 15L28 15L28 85L74 85M28 49L66 49', 'F' => 'M74 15L28 15L28 85M28 50L66 50', 'G' => 'M76 29C62 8 20 10 20 50C20 91 62 93 77 74L77 53L54 53', 'H' => 'M24 15L24 85M76 15L76 85M24 50L76 50', 'I' => 'M50 15L50 85', 'J' => 'M66 15L66 61C66 92 26 92 26 66',
        'K' => 'M26 15L26 85M74 15L27 57M43 43L76 85', 'L' => 'M30 15L30 85L74 85', 'M' => 'M18 85L18 15L50 62L82 15L82 85', 'N' => 'M24 85L24 15L76 85L76 15', 'O' => 'M50 14C98 14 98 86 50 86C2 86 2 14 50 14', 'P' => 'M28 85L28 15L52 15C84 15 84 55 52 55L28 55',
        'Q' => 'M50 14C98 14 98 86 50 86C2 86 2 14 50 14M60 67L80 89', 'R' => 'M28 85L28 15L52 15C84 15 84 53 52 53L28 53M52 53L76 85', 'S' => 'M74 28C64 8 26 10 27 32C28 54 75 46 75 67C75 92 30 92 24 70', 'T' => 'M20 15L80 15M50 15L50 85', 'U' => 'M24 15L24 58C24 94 76 94 76 58L76 15',
        'V' => 'M20 15L50 85L80 15', 'W' => 'M12 15L31 85L50 28L69 85L88 15', 'X' => 'M24 15L76 85M76 15L24 85', 'Y' => 'M22 15L50 52L78 15M50 52L50 85', 'Z' => 'M24 15L76 15L24 85L76 85',
        '0' => 'M50 14C86 14 86 86 50 86C14 86 14 14 50 14', '1' => 'M34 30L54 15L54 85', '2' => 'M26 34C28 6 76 10 74 36C73 54 40 66 26 85L76 85', '3' => 'M27 26C42 6 75 14 73 32C72 48 56 49 46 49C60 49 76 52 76 67C76 90 38 94 25 74', '4' => 'M64 85L64 15L22 64L80 64',
        '5' => 'M72 15L34 15L30 47C48 36 76 42 76 63C76 90 38 94 25 74', '6' => 'M70 18C34 14 24 42 25 62C27 94 76 94 76 64C76 36 34 36 26 58', '7' => 'M24 15L76 15L42 85', '8' => 'M50 48C22 48 24 14 50 14C76 14 78 48 50 48C16 48 16 86 50 86C84 86 84 48 50 48', '9' => 'M30 82C66 86 76 58 75 38C73 6 24 6 24 36C24 64 66 64 74 42'];
    $letter = mb_strtoupper(mb_substr(trim($letter), 0, 1));
    // Letters of other scripts that look the same
    $letter = ['А' => 'A', 'В' => 'B', 'Е' => 'E', 'К' => 'K', 'М' => 'M', 'Н' => 'H', 'О' => 'O', 'Р' => 'P', 'С' => 'C', 'Т' => 'T', 'Х' => 'X', 'Α' => 'A', 'Β' => 'B', 'Ε' => 'E', 'Ζ' => 'Z', 'Η' => 'H', 'Ι' => 'I', 'Κ' => 'K', 'Μ' => 'M', 'Ν' => 'N', 'Ο' => 'O', 'Ρ' => 'P', 'Τ' => 'T', 'Υ' => 'Y', 'Χ' => 'X'][$letter] ?? $letter;
    if (! isset($paths[$letter]) && preg_match('/^\p{Latin}$/u', $letter)) { $letter = strtoupper(substr(\Collective_Text::toPlainLetters($letter), 0, 1)); }
    return $paths[$letter] ?? null;
};
