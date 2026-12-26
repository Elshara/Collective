<?php
namespace Collective;

/**
 * Returns whether this is a list of notes from Misskey.
 *
 *     Formats::get('misskey')->knows(file_called('[{"id":"a","text":"Hi","createdAt":"2023-05-01T10:00:00Z","fileIds":[],"replyId":null,"renoteId":null,"visibility":"public"}]', 'notes.json'))  →  true
 */
return function (Archive $files): bool {
    if (count($files->names()) !== 1) { return false; }
    foreach ($files->parts($files->names()[0]) as $part) { return str_starts_with(ltrim($part), '[') && ! array_diff(['"createdAt"', '"renoteId"', '"visibility"'], array_filter(['"createdAt"', '"renoteId"', '"visibility"'], static fn ($word) => str_contains($part, $word))); }
    return false;
};
