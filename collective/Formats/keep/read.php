<?php
namespace Collective;

/**
 * Reads notes from Google Keep.
 *
 *     $file = archive(['Takeout/Keep/Roses.json' => '{"title":"Roses","listContent":[{"text":"Red","isChecked":true},{"text":"White","isChecked":false}],"labels":[{"name":"garden"}],"createdTimestampUsec":1556704800000000,"attachments":[{"filePath":"a.jpg","mimetype":"image/jpeg"}],"annotations":[{"url":"https://x.example/","title":"X"}]}', 'Takeout/Keep/Old.json' => '{"textContent":"No","isTrashed":true}', 'Takeout/Keep/Labels.txt' => 'garden']);
 *     $list = iterator_to_array(Formats::get('keep')->read($file), false);
 *     [count($list), $list[0]['title'], $list[0]['tags'], $list[0]['published'], $list[0]['files'][0]['source']]  →  [1, 'Roses', ['garden'], 1556704800, 'Takeout/Keep/a.jpg']
 *     $list[0]['text']  →  '<ul><li>☑ Red</li><li>☐ White</li></ul><p><a href="https://x.example/">X</a></p>'
 */
return function (Archive $files): \Generator {
    foreach ($files->names('~(^|/)Keep/[^/]+\.json$~') as $name) {
        $note = json_decode($files->text($name), true);
        if (! is_array($note) || ! empty($note['isTrashed'])) { continue; }
        $text = Text::paragraphs((string) ($note['textContent'] ?? ''));
        if (! empty($note['listContent'])) { $text .= '<ul>' . implode('', array_map(static fn ($one) => '<li>' . (empty($one['isChecked']) ? '☐ ' : '☑ ') . htmlspecialchars((string) ($one['text'] ?? '')) . '</li>', (array) $note['listContent'])) . '</ul>'; }
        foreach ((array) ($note['annotations'] ?? []) as $one) { if (! empty($one['url'])) { $text .= '<p><a href="' . htmlspecialchars((string) $one['url']) . '">' . htmlspecialchars((string) ($one['title'] ?? '') ?: (string) $one['url']) . '</a></p>'; } }
        yield ['id' => $name, 'kind' => 'note', 'title' => (string) ($note['title'] ?? ''), 'text' => $text, 'tags' => array_column((array) ($note['labels'] ?? []), 'name'), 'published' => intdiv((int) ($note['createdTimestampUsec'] ?? $note['userEditedTimestampUsec'] ?? 0), 1000000) ?: null, 'audience' => 'me',
            'files' => array_map(static fn ($one) => ['source' => dirname($name) . '/' . ($one['filePath'] ?? '')], (array) ($note['attachments'] ?? []))];
    }
};
