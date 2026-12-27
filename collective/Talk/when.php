<?php
namespace Collective;

/**
 * Finds a time in a text, as people write it. Returns the words that say it, and the time as beginning and end; or null.
 *
 *     Talk::when('Picnic by the lake on 2030-05-01 14:00 – 18:00')['words']  →  'on 2030-05-01 14:00 – 18:00'
 *     $when = Talk::when('Picnic next Saturday at 2 pm, bring cake', 1893456000);
 *     [$when['words'], Time::date($when['time']['from'], 'Y-m-d H:i')]  →  ['next Saturday at 2 pm', '2030-01-05 14:00']
 *     Time::date(Talk::when('Call Ben tomorrow', 1893456000)['time']['from'], 'Y-m-d')  →  '2030-01-02'
 *     [Talk::when('The first roses are out'), Talk::when('I may march on'), Talk::when('We are 5 to 7 people')]  →  [null, null, null]
 */
return function (string $words, ?int $now = null): ?array {
    $day = 'mon(?:day)?|tue(?:sday)?|wed(?:nesday)?|thu(?:rsday)?|fri(?:day)?|sat(?:urday)?|sun(?:day)?';
    $month = 'jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|june?|july?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?';
    $clock = '(?:[01]?\d|2[0-3])[:.][0-5]\d|(?:1[0-2]|[1-9]) ?[ap]m|noon|midnight';
    $date = "\\d{4}-\\d\\d-\\d\\d|(?:(?:next|this|on) )?(?:$day)\\b|today|tonight|tomorrow|(?:the )?\\d{1,2}(?:st|nd|rd|th)?(?: of)? (?:$month)\\b(?:,? \\d{4})?|(?:$month) \\d{1,2}(?:st|nd|rd|th)?\\b(?:,? \\d{4})?|in \\d+ (?:days?|weeks?|months?)";
    if (! preg_match("/(?<![\\p{L}\\p{N}])(?:on |this )?(?<date>$date)(?:,? (?:at |from )?(?<from>$clock)(?: ?(?:–|-|to|until) ?(?<to>$clock))?)?(?![\\p{L}\\p{N}])/iu", $words, $match)) { return null; }
    $plain = static fn (string $text) => trim(preg_replace(['/\b(?:on|the|of|this)\b/i', '/(\d)(?:st|nd|rd|th)\b/i', '/tonight/i', '/(\d)\.(\d\d)/', '/ ([ap]m)/i', '/\bin (\d+)/i', '/,/'], ['', '$1', 'today', '$1:$2', '$1', '+$1', ' '], $text));
    $first = $plain($match['date']) . ' ' . $plain($match['from'] ?? (stripos($match['date'], 'tonight') !== false ? '20:00' : ''));
    // "Saturday" is the next one, and a day that has gone this year is meant for the next
    $from = Time::read(trim($first), $now);
    if ($from !== null && $from < ($now ?? time()) - 86400 && ! preg_match('/\d{4}/', $match['date'])) { $from = Time::read(trim($first) . ' +1 year', $now) ?? $from; }
    if ($from === null) { return null; }
    if (empty($match['from']) && stripos($match['date'], 'tonight') === false) { $from = Time::read(Time::date($from, 'Y-m-d') . ' 00:00'); $time = ['from' => $from, 'to' => $from + 86399, 'whole' => true]; }
    else {
        $time = ['from' => $from];
        $to = empty($match['to']) ? null : Time::read(Time::date($from, 'Y-m-d') . ' ' . $plain($match['to']));
        if ($to !== null) { $time['to'] = $to < $from ? $to + 86400 : $to; }
    }
    return ['words' => $match[0], 'time' => $time];
};
