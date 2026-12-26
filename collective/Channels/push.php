<?php
namespace Collective;

/** Shows a notice on the phone or computer, even if the network is not open there. */
return ['title' => 'On this device', 'icon' => 'smartphone', 'order' => 2, 'send' => static function (Person $person, array $row): bool {
    $devices = Push::devices($person);
    if (! $devices) { return false; }
    $before = [Person::current(), Text::language()];
    Person::current($person); // in the language and time zone of the person who gets it
    Text::language($person->language ?: (string) Setting::get('language'));
    try {
        $idea = $row['idea'] ? Idea::get((int) ($row['data']['at'] ?? $row['idea'])) : null;
        $actor = $row['actor'] ? Idea::get((int) $row['actor']) : null;
        $picture = (string) ($actor->picture ?? '');
        $message = array_filter(['title' => Text::plain(Notice::text($row)), 'text' => $idea && $idea->id !== $person->id && $idea->text !== '' ? Text::excerpt($idea->text, 200) : '', 'url' => Notice::url($row), 'icon' => $picture === '' ? '/icon?size=192' : (str_starts_with($picture, '/') ? File::resized($picture, 192, '1:1') : $picture), 'tag' => "$row[type]-$row[idea]", 'id' => (int) $row['id'], 'count' => Notice::count($person)]);
    } finally { Person::current($before[0]); Text::language($before[1]); }
    $sent = 0;
    foreach ($devices as $device) { $sent += (int) Push::send($device, $message, "$row[type]-$row[idea]"); }
    return $sent > 0;
}];
