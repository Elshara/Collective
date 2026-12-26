<?php
namespace Collective;

/**
 * Finds out which format a file has. The words in Formats/ are asked one after the other whether they know it.
 *
 *     Import::recognise(file_called("BEGIN:VCALENDAR\nEND:VCALENDAR\n", 'x.ics'), ada())->name  →  'ics'
 *     Import::recognise(archive(['outbox.json' => '{}']), ada())->name  →  'mastodon'
 *     Import::recognise(file_called("BEGIN:VCARD\nEND:VCARD\n", 'x.vcf'), ada())  →  throws
 *     Import::recognise(file_called("\0\1\2", 'x.bin'), ada())  →  throws
 */
return static function (Archive $files, Person $person): Word {
    foreach (Import::formats() as $word) {
        if (! $word->knows($files)) { continue; }
        if ($word->roles && ! array_intersect((array) $word->roles, $person->rank())) { throw new Problem(t('Only administrators can import this: {title}', ['title' => t((string) $word->title)]), '', 403); }
        return $word;
    }
    throw new Problem(t('Nothing in this file could be read. The list below says what can be imported, and how you get it.'));
};
