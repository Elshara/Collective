<?php
namespace Collective;

/**
 * Reads the files of an import and writes the records into its folder, one in each line. On the way it counts what there is,
 * and remembers some examples. Returns whether everything has been read before the time is over.
 *
 *     $import = make('import', ['format' => 'opml'])->bring([[file_called('<opml version="2.0"><body><outline text="Roses" xmlUrl="https://x.example/feed"/><outline text="Ivy" xmlUrl="https://y.example/feed"/></body></opml>', 'a.opml')->path, 'a.opml']]);
 *     $import->unpack(microtime(true) + 5)  →  true
 *     [$import->found, $import->total, $import->examples['bookmark'][1]['title'], count(file($import->folder() . '/records'))]  →  [['bookmark' => 2], 2, 'Ivy', 2]
 *     $two = make('import', ['format' => 'documents'])->bring([[archive(['a.md' => 'A', 'b.md' => 'B', 'c.md' => 'C'])->path, 'x.zip']]);
 *     [$two->unpack(0), $two->total, $two->unpack(0), $two->total, $two->unpack(microtime(true) + 5), $two->total]  →  [false, 1, false, 2, true, 3]
 */
return function (Import $import, float $end): bool {
    $folder = $import->folder();
    $had = (int) $import->total;
    [$found, $examples, $people, $spots, $from, $to] = [(array) $import->found, (array) $import->examples, (array) $import->people, (array) $import->spots, (int) $import->from, (int) $import->to];
    $out = fopen("$folder/records", $had ? 'ab' : 'wb');
    $isWhole = true;
    $n = 0;
    foreach (Formats::get((string) $import->format)->read($import->open(), (array) $import->options + ['address' => (string) $import->web]) as $record) {
        if ($n++ < $had) { continue; } // written already, in an earlier slice
        $record = array_filter($record, static fn ($value) => $value !== null && $value !== '' && $value !== []);
        // Messages stay private: they are counted, but never taken over
        if (in_array($record['kind'] ?? '', ['message', 'chat'], true)) { $record['kind'] = 'letter'; }
        // Files that came inside of the text wait in the folder
        foreach ($record['files'] ?? [] as $f => $file) {
            if (! isset($file['data'])) { continue; }
            file_put_contents("$folder/" . ($name = 'part-' . md5($file['data'])), $file['data']);
            unset($file['data']);
            $record['files'][$f] = ['part' => $name] + $file;
        }
        if (fwrite($out, json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) . "\n") === false) { throw new Problem(t('There is not enough space on the server.')); }
        $kind = (string) ($record['kind'] ?? 'post');
        $found[$kind] = ($found[$kind] ?? 0) + 1;
        if ($kind !== 'link' && count($examples[$kind] ?? []) < 3) {
            $title = (string) ($record['title'] ?? '');
            if ($title === '') { $title = Text::excerpt(Markup::html(substr((string) ($record['text'] ?? ''), 0, 5000), ($record['format'] ?? 'html') === 'guess' ? 'plain' : (string) ($record['format'] ?? 'html')), 120); }
            $examples[$kind][] = array_filter(['title' => mb_substr($title !== '' ? $title : (string) ($record['values']['web'] ?? $record['url'] ?? $record['files'][0]['name'] ?? ''), 0, 200), 'published' => $record['published'] ?? null]);
        }
        $person = $record['person'] ?? null;
        $who = Import::who($person);
        if ($who !== '' && (isset($people[$who]) || count($people) < 100)) {
            $people[$who] ??= array_filter(['title' => (string) ($person['title'] ?? $person['name'] ?? $who), 'email' => (string) ($person['email'] ?? ''), 'isMe' => ! empty($person['isMe'])]) + ['count' => 0];
            $people[$who]['count']++;
        }
        $spot = trim((string) (is_array($record['place'] ?? null) ? $record['place']['title'] ?? $record['place']['name'] ?? '' : $record['place'] ?? ''));
        if ($spot !== '' && (isset($spots[$spot]) || count($spots) < 100)) { $spots[$spot] = ($spots[$spot] ?? 0) + 1; }
        if ($when = (int) ($record['published'] ?? 0)) { $from = $from ? min($from, $when) : $when; $to = max($to, $when); }
        if (! $import->site && preg_match('~^https?://(?:www\.)?([^/:]+)~i', (string) ($record['url'] ?? ''), $match)) { $import->site = strtolower($match[1]); }
        if (microtime(true) > $end) { $isWhole = false; break; }
    }
    fclose($out);
    arsort($found);
    uasort($people, static fn ($a, $b) => $b['count'] <=> $a['count']);
    [$import->found, $import->examples, $import->people, $import->spots, $import->from, $import->to, $import->total] = [$found, $examples, $people, $spots, $from, $to, max($had, $n)];
    return $isWhole;
};
