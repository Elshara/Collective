<?php
namespace Collective;

/**
 * Reads letters from Substack.
 *
 *     $files = archive(['posts.csv' => "post_id,post_date,is_published,email_sent_at,type,audience,title,subtitle,podcast_url\n5.roses,2019-05-01T10:00:00.000Z,true,,newsletter,only_paid,Roses,Red ones,\n6.later,,false,,newsletter,everyone,Later,,\n", 'posts/5.roses.html' => '<p>Text</p>', 'posts/6.later.html' => '']);
 *     [$one, $two] = iterator_to_array(Formats::get('substack')->read($files), false);
 *     [$one['title'], $one['summary'], $one['text'], $one['published'], $one['state'], $one['audience'], $two['state']]  →  ['Roses', 'Red ones', '<p>Text</p>', 1556704800, 'public', 'members', 'draft']
 */
return function (Archive $files): \Generator {
    foreach ($files->names('~(^|/)posts\.csv$~') as $name) {
        $folder = substr($name, 0, -strlen('.csv'));
        foreach (Sheet::keyed(new Archive($files->take($name), 'posts.csv')) as $one) {
            $id = $one['post_id'] ?? '';
            $path = "$folder/$id.html";
            $sound = (string) ($one['podcast_url'] ?? '');
            yield ['id' => $id, 'kind' => 'article', 'title' => $one['title'] ?? '', 'summary' => $one['subtitle'] ?? '', 'text' => $files->has('~^' . preg_quote($path, '~') . '$~') ? $files->text($path) : '', 'published' => strtotime($one['post_date'] ?? '') ?: null, 'state' => ($one['is_published'] ?? '') === 'true' ? 'public' : 'draft',
                'audience' => in_array($one['audience'] ?? '', ['only_paid', 'only_free', 'founding'], true) ? 'members' : null, 'person' => ['isMe' => true], 'files' => $sound === '' ? [] : [['source' => $sound]]];
        }
    }
};
