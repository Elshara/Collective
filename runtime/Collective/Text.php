<?php
/**
 * Small operations on text.
 */
final class Collective_Text {

    /** Letters that PHP cannot convert to plain ones by itself. Enough for Latin, Greek and Cyrillic scripts when the intl extension is missing. */
    const PLAIN_LETTERS = array(
        'ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss', 'æ' => 'ae', 'œ' => 'oe', 'ø' => 'o', 'å' => 'a', 'þ' => 'th', 'ð' => 'd', 'đ' => 'd', 'ł' => 'l', 'ı' => 'i', 'ŋ' => 'ng',
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ā' => 'a', 'ă' => 'a', 'ą' => 'a', 'ç' => 'c', 'ć' => 'c', 'č' => 'c', 'ĉ' => 'c', 'ċ' => 'c', 'ď' => 'd',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ē' => 'e', 'ė' => 'e', 'ę' => 'e', 'ě' => 'e', 'ĝ' => 'g', 'ğ' => 'g', 'ġ' => 'g', 'ģ' => 'g', 'ĥ' => 'h', 'ħ' => 'h',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ĩ' => 'i', 'ī' => 'i', 'į' => 'i', 'ĵ' => 'j', 'ķ' => 'k', 'ĺ' => 'l', 'ļ' => 'l', 'ľ' => 'l', 'ñ' => 'n', 'ń' => 'n', 'ņ' => 'n', 'ň' => 'n',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ō' => 'o', 'ő' => 'o', 'ŕ' => 'r', 'ŗ' => 'r', 'ř' => 'r', 'ś' => 's', 'ŝ' => 's', 'ş' => 's', 'š' => 's', 'ș' => 's', 'ţ' => 't', 'ť' => 't', 'ț' => 't',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ũ' => 'u', 'ū' => 'u', 'ŭ' => 'u', 'ů' => 'u', 'ű' => 'u', 'ų' => 'u', 'ŵ' => 'w', 'ý' => 'y', 'ÿ' => 'y', 'ŷ' => 'y', 'ź' => 'z', 'ż' => 'z', 'ž' => 'z',
        'α' => 'a', 'β' => 'v', 'γ' => 'g', 'δ' => 'd', 'ε' => 'e', 'ζ' => 'z', 'η' => 'i', 'θ' => 'th', 'ι' => 'i', 'κ' => 'k', 'λ' => 'l', 'μ' => 'm', 'ν' => 'n', 'ξ' => 'x', 'ο' => 'o', 'π' => 'p', 'ρ' => 'r',
        'σ' => 's', 'ς' => 's', 'τ' => 't', 'υ' => 'y', 'φ' => 'f', 'χ' => 'ch', 'ψ' => 'ps', 'ω' => 'o', 'ά' => 'a', 'έ' => 'e', 'ή' => 'i', 'ί' => 'i', 'ό' => 'o', 'ύ' => 'y', 'ώ' => 'o',
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'yo', 'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p',
        'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'kh', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'shch', 'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
        'і' => 'i', 'ї' => 'yi', 'є' => 'ye', 'ґ' => 'g', '’' => '', '‘' => '', "'" => '');

    /** Spells the text with the letters A to Z, keeping digits and punctuation. Letters that have no such spelling are dropped. */
    public static function toPlainLetters(string $text): string {
        if (! preg_match('/[^\x00-\x7f]/', $text)) { return $text; }
        $text = strtr($text, self::PLAIN_LETTERS);
        $text = preg_replace_callback('/\p{Lu}/u', static function ($match) {
            $lower = mb_strtolower($match[0]);
            return isset(self::PLAIN_LETTERS[$lower]) ? ucfirst(self::PLAIN_LETTERS[$lower]) : $match[0];
        }, $text) ?? $text;
        if (preg_match('/[^\x00-\x7f]/', $text) && class_exists('Transliterator')) {
            $transliterator = Transliterator::create('Any-Latin; Latin-ASCII');
            $converted = $transliterator ? $transliterator->transliterate($text) : false;
            if ($converted !== false) { $text = $converted; }
        }
        return preg_replace('/[^\x00-\x7f]+/', '', $text);
    }

    /** Turns a title into a part of an address: "Häuser & Gärten!" becomes hauser-garten. */
    public static function slug(string $text, int $length = 70): string {
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(self::toPlainLetters($text))), '-');
        if (strlen($slug) <= $length) { return $slug; }
        $slug = substr($slug, 0, $length + 1);
        $cut = strrpos($slug, '-');
        return rtrim(substr($slug, 0, $cut > $length / 2 ? $cut : $length), '-');
    }

    /** Returns the readable text of a piece of HTML, on one line. */
    public static function fromHtml(string $html): string {
        $html = preg_replace('@<(script|style)\b[^>]*>.*?</\1>@is', ' ', $html) ?? $html;
        $html = preg_replace('@<(br|/p|/div|/li|/h\d|/tr|/td)\b[^>]*>@i', ' ', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/[\s\x{a0}]+/u', ' ', $text) ?? $text);
    }

    /** Shortens text to at most the given number of characters, ending at a word. */
    public static function excerpt(string $text, int $length): string {
        if (mb_strlen($text) <= $length) { return $text; }
        $text = mb_substr($text, 0, $length);
        $space = mb_strrpos($text, ' ');
        if ($space !== false && $space > $length * 0.6) { $text = mb_substr($text, 0, $space); }
        return rtrim($text, " \t,.;:–-") . '…';
    }

    /** Replaces bytes that are not valid UTF-8, which the database and JSON would refuse. */
    public static function clean(?string $text): string {
        $text = (string) $text;
        return preg_match('//u', $text) ? $text : mb_convert_encoding($text, 'UTF-8', mb_detect_encoding($text, array('UTF-8', 'Windows-1252'), true) ?: 'Windows-1252');
    }
}
