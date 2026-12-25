<?php

/**
 * The language editor: shows the texts of the program next to those of the network, checks and saves changes,
 * and exchanges the texts with spreadsheet programs.
 *
 * A text whose words depend on a number has several entries: N_PHOTOS[1] for one photo, N_PHOTOS[n] for all numbers
 * that have no entry of their own.
 */
class Index_LanguageHelper {

    /** Maximum number of characters allowed for the language name */
    const MAX_LANGUAGE_NAME_LENGTH = 100;

    /** Number of texts on a page. PHP usually accepts only 1000 fields. */
    const PAGE_SIZE = 50;

    /** Longest text that can be saved */
    const MAX_TEXT_LENGTH = 5000;

    /** Which texts are shown => name of the text for the choice */
    const FILTERS = array('all' => 'SHOW_ALL_TEXT', 'missing' => 'SHOW_MISSING_TEXT', 'changed' => 'SHOW_CHANGED_TEXT');

    /** HTML tags that a text may have even if the original does not. */
    const TAGS = array('<b>', '</b>', '<i>', '</i>', '<em>', '</em>', '<strong>', '</strong>', '<br>', '<br/>');

    /**
     * Returns the texts of a language.
     *
     * @param $locale string  the language
     * @return array  key => array(source: the original; own: the text of the program in this language, or null; text: the one that is used, or null)
     */
    public static function entries($locale) {
        $isCustom = XG_LanguageHelper::isCustomLocale($locale);
        $base = XG_LanguageHelper::baseLocale($locale);
        $english = self::flatten(XG_LanguageHelper::texts('en_US'));
        $own = $base === 'en_US' ? $english : self::flatten(XG_LanguageHelper::texts($base));
        $custom = self::flatten(XG_LanguageHelper::customTexts($locale));
        $entries = array();
        foreach ($english + array_intersect_key($own, self::formsOf($english, $own)) as $key => $text) {
            $entries[$key] = array('source' => $isCustom ? ($own[$key] ?? $text) : $text, 'own' => $isCustom ? null : ($own[$key] ?? null));
            $entries[$key]['text'] = $custom[$key] ?? $entries[$key]['own'];
        }
        return $entries;
    }

    /** Returns the entries for numbers that exist in one language only, such as 2 in N_DAYS[2]. */
    private static function formsOf($english, $own) {
        return array_filter($own, static function ($key) use ($english) { return substr($key, -1) === ']' && isset($english[strtok($key, '[') . '[n]']); }, ARRAY_FILTER_USE_KEY);
    }

    /** Turns name => array(number => text) into name[number] => text. */
    private static function flatten($texts) {
        $flat = array();
        foreach ($texts as $name => $text) {
            if (is_array($text)) {
                foreach ($text as $number => $form) { $flat["{$name}[$number]"] = $form; }
            } else {
                $flat[$name] = $text;
            }
        }
        return $flat;
    }

    /** Returns whether a text has no translation yet. A language need not have a word for one thing. */
    public static function isMissing($key, $entry) {
        return $entry['text'] === null && ! preg_match('/\[\d+\]$/', $key);
    }

    /** Returns whether the owner has changed a text of the program. */
    public static function isChanged($entry) {
        return $entry['text'] !== null && $entry['own'] !== null && $entry['text'] !== $entry['own'];
    }

    /**
     * Returns how much of the language has been translated.
     *
     * @return array  number of missing texts, percentage of the others (100 only if none is missing)
     */
    public static function progress($entries) {
        $missing = 0;
        foreach ($entries as $key => $entry) { if (self::isMissing($key, $entry)) { $missing++; } }
        return array($missing, $missing ? min(99, (int) floor(100 - 100 * $missing / count($entries))) : 100);
    }

    /**
     * Returns the entries that somebody looks for.
     *
     * @param $entries array  see entries()
     * @param $search string  words that must all occur in the original, in the text or in its name
     * @param $filter string  a key of FILTERS
     */
    public static function find($entries, $search, $filter) {
        $words = preg_split('/\s+/u', mb_strtolower(trim($search)), -1, PREG_SPLIT_NO_EMPTY);
        $found = array_filter($entries, static function ($entry, $key) use ($words, $filter) {
            if ($filter === 'missing' && ! self::isMissing($key, $entry) || $filter === 'changed' && ! self::isChanged($entry)) { return false; }
            $text = mb_strtolower($key . ' ' . $entry['source'] . ' ' . $entry['text']);
            foreach ($words as $word) { if (mb_strpos($text, $word) === false) { return false; } }
            return true;
        }, ARRAY_FILTER_USE_BOTH);
        if (! $words) { return $found; }
        // Texts that consist of nothing but these words come first, e.g., those of tabs and buttons
        $length = static function ($entry) { return mb_strlen($entry['source']); };
        uasort($found, static function ($a, $b) use ($length) { return $length($a) <=> $length($b); });
        return $found;
    }

    /**
     * Saves texts. Empty ones, and those that are the same as in the program, are no longer kept as changes.
     *
     * @param $locale string  the language
     * @param $texts array  key => text; the others stay as they are
     * @return array  key => what is wrong with the text. The other texts have been saved.
     */
    public static function save($locale, $texts) {
        $entries = self::entries($locale);
        $custom = self::flatten(XG_LanguageHelper::customTexts($locale));
        $before = $custom;
        $errors = array();
        foreach ($texts as $key => $text) {
            if (! isset($entries[$key])) { continue; }
            $text = self::normalize($text);
            // Browsers change line breaks, and spaces at the ends cannot be seen
            if ($text === '' || $text === self::normalize((string) $entries[$key]['own'])) { unset($custom[$key]); continue; }
            $error = self::problem($entries[$key]['source'], $text);
            if ($error === null) { $custom[$key] = $text; } else { $errors[$key] = $error; }
        }
        if ($custom !== $before) { XG_LanguageHelper::saveCustomTexts($locale, self::unflatten($custom, $entries)); }
        return $errors;
    }

    /** The opposite of flatten(). Texts that depend on a number are complete, even if only one of them has been changed. */
    private static function unflatten($flat, $entries) {
        $texts = array();
        foreach ($flat as $key => $text) {
            if (! preg_match('/^(\w+)\[(\w+)\]$/', $key, $match)) { $texts[$key] = $text; continue; }
            $texts[$match[1]][$match[2]] = $text;
        }
        foreach ($texts as $name => $forms) {
            if (! is_array($forms)) { continue; }
            foreach ($entries as $key => $entry) {
                if ($entry['text'] !== null && strncmp($key, $name . '[', strlen($name) + 1) === 0) { $texts[$name] += array(substr($key, strlen($name) + 1, -1) => $entry['text']); }
            }
        }
        return $texts;
    }

    /** Removes what editors add, and doubles percent signs that do not belong to a placeholder. */
    private static function normalize($text) {
        $text = trim(str_replace(array("\r\n", "\r"), "\n", Collective_Text::clean($text)));
        return preg_replace_callback('/%%|%(?:\d+\$)?[sd]|%/', static function ($match) { return $match[0] === '%' ? '%%' : $match[0]; }, $text);
    }

    /**
     * Returns what is wrong with a translation: it can only have the placeholders and the links of the original,
     * because the program fills them in.
     *
     * @param $source string  the original
     * @param $text string  the translation
     * @return string  plain text, or null if everything is fine
     */
    public static function problem($source, $text) {
        if (mb_strlen($text) > self::MAX_TEXT_LENGTH) { return xg_text('TEXT_TOO_LONG', mb_strlen($text), self::MAX_TEXT_LENGTH); }
        if (self::placeholders($text) > self::placeholders($source)) {
            return self::placeholders($source) ? xg_text('TOO_MANY_PLACEHOLDERS', '%s') : xg_text('NO_PLACEHOLDERS_ALLOWED', '%s');
        }
        $allowed = array_merge(self::TAGS, self::tags($source));
        foreach (self::tags($text) as $tag) {
            if (! in_array($tag, $allowed, true)) { return xg_text('HTML_NOT_IN_ORIGINAL', trim($tag, '<>')); }
        }
        return null;
    }

    /** Returns how many values a text needs. */
    private static function placeholders($text) {
        preg_match_all('/%%|%(?:(\d+)\$)?[sd]/', $text, $matches, PREG_SET_ORDER);
        $highest = $count = 0;
        foreach ($matches as $match) {
            if ($match[0] === '%%') { continue; }
            if (isset($match[1])) { $highest = max($highest, (int) $match[1]); } else { $count++; }
        }
        return max($highest, $count);
    }

    /** Returns the HTML tags of a text, without the numbers of their placeholders. A "<" that is not followed by a tag is no HTML. */
    private static function tags($text) {
        preg_match_all('/<[a-z\/!?][^>]*>?/i', $text, $matches);
        return array_map(static function ($tag) { return preg_replace(array('/%\d+\$/', '/\s+/', '/ ?\/>$/'), array('%', ' ', '/>'), strtolower($tag)); }, $matches[0]);
    }

    // Spreadsheets -----------------------------------------------------------------------------------

    /** Returns all texts of a language as a table: name, original, text. */
    public static function table($locale) {
        yield array('name', 'original', 'text');
        foreach (self::entries($locale) as $key => $entry) { yield array($key, $entry['source'], (string) $entry['text']); }
    }

    /**
     * Saves the texts of a table that was made by table() and then filled in.
     *
     * @param $locale string  the language
     * @param $data string  the contents of the file
     * @return array  number of texts in the table (0 if it is something else), key => what is wrong with a text that has not been saved
     */
    public static function import($locale, $data) {
        $texts = array();
        $columns = null;
        foreach (Collective_Table::read($data) as $row) {
            if ($columns === null) {
                $columns = array_flip(array_map('strtolower', array_map('trim', $row)));
                if (! isset($columns['name'], $columns['text'])) { return array(0, array()); }
                continue;
            }
            if (trim($row[$columns['text']] ?? '') !== '') { $texts[trim($row[$columns['name']])] = $row[$columns['text']]; }
        }
        $texts = array_intersect_key($texts, self::entries($locale));
        return array(count($texts), self::save($locale, $texts));
    }
}
