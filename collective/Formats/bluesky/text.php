<?php
namespace Collective;

/**
 * Makes HTML of a post at Bluesky: links and names are kept beside the text, with their places counted in bytes.
 *
 *     $facet = fn ($from, $to, $what) => ['index' => ['byteStart' => $from, 'byteEnd' => $to], 'features' => [$what]];
 *     Formats::get('bluesky')->text(['text' => "Grün & x.example\n@ben", 'facets' => [$facet(8, 17, ['$type' => 'app.bsky.richtext.facet#link', 'uri' => 'https://x.example/']), $facet(18, 22, ['$type' => 'app.bsky.richtext.facet#mention', 'did' => 'did:plc:b'])]])  →  '<p>Grün &amp; <a href="https://x.example/">x.example</a><br><a href="https://bsky.app/profile/did:plc:b">@ben</a></p>'
 */
return function (array $post): string {
    $text = (string) ($post['text'] ?? '');
    $facets = (array) ($post['facets'] ?? []);
    usort($facets, static fn ($a, $b) => ($a['index']['byteStart'] ?? 0) <=> ($b['index']['byteStart'] ?? 0));
    $html = '';
    $at = 0;
    $safe = static fn (string $part): string => nl2br(htmlspecialchars($part, ENT_NOQUOTES | ENT_SUBSTITUTE), false);
    foreach ($facets as $facet) {
        [$from, $to] = [(int) ($facet['index']['byteStart'] ?? 0), (int) ($facet['index']['byteEnd'] ?? 0)];
        if ($from < $at || $to > strlen($text) || $to <= $from) { continue; }
        $address = '';
        foreach ((array) ($facet['features'] ?? []) as $what) { $address = (string) ($what['uri'] ?? (isset($what['did']) ? "https://bsky.app/profile/$what[did]" : '')) ?: $address; }
        $html .= $safe(substr($text, $at, $from - $at)) . ($address === '' ? $safe(substr($text, $from, $to - $from)) : '<a href="' . htmlspecialchars($address) . '">' . $safe(substr($text, $from, $to - $from)) . '</a>');
        $at = $to;
    }
    $html = preg_replace("/<br>\n?/", '<br>', $html . $safe(substr($text, $at)));
    return $html === '' ? '' : '<p>' . str_replace('<br><br>', '</p><p>', $html) . '</p>';
};
