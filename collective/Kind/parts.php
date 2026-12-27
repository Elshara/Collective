<?php
namespace Collective;

/**
 * Returns everything that a format can hold besides its name: [options, chosen]. First what it has already, then what could be
 * added with a question that is ready. What belongs to another question, such as who can see it, is not among it.
 *
 *     [$options, $has] = Kind::parts(Kinds::get('event'));
 *     [isset($options['cover']), in_array('cover', $has, true), isset($options['audience']), isset($options['new_lines'])]  →  [true, true, false, true]
 *     [$options, $has] = Kind::parts(null);
 *     [$has, isset($options['new_picture']), isset($options['new_number'])]  →  [['text'], true, false]
 *     Kind::asks(Kind::own(Kinds::get('photo'), olivia()), [...Kind::asIdea('photo')['fields'], ['title' => 'How long did it take?', 'type' => 'duration'], ['title' => 'How many are on it?', 'type' => 'number']])->save();
 *     array_values(array_intersect(Kind::parts(Kinds::get('photo'))[0], ['a duration', 'a number', '“How many are on it?”']))  →  ['a duration', '“How many are on it?”']
 *
 * As long as nobody has said what people tell about themselves here, it is what somebody has told already. Nothing else is offered for
 * them: a price or a duration would only be in the way, and everything can be asked with a question of one's own.
 *
 *     Db::exec('UPDATE {idea} SET data = ?, text = ? WHERE kind = ?', ['{"city":"Leeds"}', '', 'person']);
 *     [Kind::parts(Kinds::get('person'))[1], isset(Kind::parts(Kinds::get('person'))[0]['web']), isset(Kind::parts(Kinds::get('person'))[0]['new_money'])]  →  [['city'], true, false]
 */
return function (?Word $kind): array {
    $types = array_filter(Fields::all(), static fn ($type) => isset($type->facts['asks']) && empty($type->facts['isRare']) && ! $type->inner && $type->name !== 'rich');
    uasort($types, static fn ($a, $b) => $a->order <=> $b->order);
    $options = $has = $there = [];
    if (! $kind) { $options['text'] = t('a text'); $has[] = 'text'; }
    foreach ($kind ? Kind::asIdea($kind->name)['fields'] : [] as $row) {
        $type = (string) ($row['type'] ?? 'line');
        $there[$type] = true;
        if (in_array($row['name'], ['title', 'audience', 'language', 'place'], true) || ! empty($row['isNeeded'])) { continue; }
        $title = (string) ($row['title'] ?? $row['name']);
        $noun = t((string) (Fields::find($type)?->facts['noun'] ?? ''));
        $isQuestion = str_ends_with($title, '?');
        // In a sentence, "a text" reads better than "What is on your mind?"; but "How deep is it sown?" says more than "a number"
        $isClear = $isQuestion && (string) (Fields::find($type)?->facts['asks'] ?? '') !== '' || in_array($type, ['rich', 'plain', 'picture', 'files', 'span', 'spot', 'web', 'money'], true);
        $options[$row['name']] = $isClear && $noun !== '' && ! in_array($noun, $options, true) ? $noun : ($isQuestion ? t('“{text}”', ['text' => $title]) : (Text::language() === 'en' ? lcfirst($title) : $title));
        if (empty($row['off'])) { $has[] = $row['name']; }
    }
    if ($kind?->name === 'person' && ! Idea::called('kind', 'person')) { $has = array_values(array_intersect($has, Kind::answered('person'))); }
    foreach ($kind?->name === 'person' ? [] : $types as $name => $type) { if (empty($there[$name])) { $options["new_$name"] = t((string) $type->facts['noun']); } }
    return [$options, $has];
};
