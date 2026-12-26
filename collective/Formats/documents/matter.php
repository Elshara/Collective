<?php
namespace Collective;

/**
 * Separates the facts at the top of a text (between lines of --- or +++) from the text itself.
 *
 *     $matter = Formats::get('documents')->part('matter');
 *     $matter("---\ntitle: Roses\nTags: [a, b]\n---\n\n# Red\n")  →  [['title' => 'Roses', 'tags' => ['a', 'b']], "\n# Red\n"]
 *     $matter("+++\ntitle = \"Roses\"\ntags = ['a', \"b\"]\ndraft = true\ndate = 2019-05-01T10:00:00Z\n[params]\nx = 1\n+++\nText")  →  [['title' => 'Roses', 'tags' => ['a', 'b'], 'draft' => true, 'date' => '2019-05-01T10:00:00Z', 'params' => ['x' => 1]], 'Text']
 *     $matter("Text\n---\nMore")  →  [[], "Text\n---\nMore"]
 */
return function (string $text): array {
    $text = preg_replace('/^\xEF\xBB\xBF/', '', str_replace("\r\n", "\n", $text));
    if (preg_match('/^---[ \t]*\n(.*?)(?:^|\n)(?:---|\.\.\.)[ \t]*(?:\n(.*))?$/s', $text, $match)) {
        $facts = Yaml::read($match[1]);
        return is_array($facts) && ! array_is_list($facts) ? [array_change_key_case($facts), $match[2] ?? ''] : ($facts === null ? [[], $match[2] ?? ''] : [[], $text]);
    }
    if (! preg_match('/^\+\+\+[ \t]*\n(.*?)\n\+\+\+[ \t]*(?:\n(.*))?$/s', $text, $match)) { return [[], $text]; }
    $facts = [];
    $in = &$facts;
    foreach (explode("\n", preg_replace('/,\s*\n\s*|\[\s*\n\s*/', ' ', $match[1])) as $line) {
        if (preg_match('/^\s*\[+([^\]]+)\]+\s*$/', $line, $part)) { $in = &$facts[strtolower(trim($part[1]))]; $in = []; continue; }
        if (! preg_match('/^\s*("[^"]+"|[\w.-]+)\s*=\s*(.+?)\s*$/', $line, $part)) { continue; }
        $in[strtolower(trim($part[1], '"'))] = Yaml::read($part[2]);
    }
    return [$facts, $match[2] ?? ''];
};
