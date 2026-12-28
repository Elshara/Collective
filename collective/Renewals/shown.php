<?php
namespace Collective;

/** Each thing says for itself who can see it now, unless the owner has chosen something else for the whole network. A page of a person was open to everyone without anybody having said so: it is for members, until the person opens it. It stands in the history of the owner, and can be taken back. */
return ['title' => 'Visitors see what has been opened for them', 'order' => 3, 'do' => static function (Person $owner): void {
    if (Setting::isSet('privacy')) { return; }
    $people = Db::column("SELECT id FROM {idea} WHERE kind = 'person' AND state = 'public' AND audience = 'everyone'");
    if ($people) { Action::run('change', array_map('intval', $people), ['field' => 'audience', 'audience' => 'members'], $owner, 'update'); }
    foreach (array_chunk(Db::column("SELECT name FROM {idea} WHERE kind = 'tag'"), 500) as $names) { Tag::count($names); }
}];
