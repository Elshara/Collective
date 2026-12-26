<?php
namespace Collective;

/**
 * Returns whether these are messages from Telegram.
 *
 *     $knows = Formats::get('telegram')->part('knows');
 *     [$knows(archive(['ChatExport/result.json' => '{"name": "Roses", "type": "public_channel", "id": 5, "messages": []}', 'x' => ''])), $knows(file_called('{"name": "x"}', 'result.json'))]  →  [true, false]
 */
return function (Archive $files): bool {
    foreach ($files->names('~(^|/)result\.json$~') as $name) { foreach ($files->parts($name) as $part) { return (bool) preg_match('/"(messages|chats|about)"\s*:/', substr($part, 0, 4000)) && (bool) preg_match('/"type"\s*:|"chats"\s*:/', substr($part, 0, 4000)); } }
    return false;
};
