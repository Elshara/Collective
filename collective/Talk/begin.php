<?php
namespace Collective;

/**
 * Begins something with the words that somebody has written: a draft that only they see. What the words say already, such as
 * the time of an event or the answers of a poll, does not have to be asked any more.
 *
 *     Person::current(ada());
 *     $event = Talk::begin(Kinds::get('event'), "Picnic by the lake on 2030-05-01 14:00 – 18:00\nBring cake");
 *     [$event->title, $event->state, Time::date($event->time['from'], 'Y-m-d H:i'), $event->text]  →  ['Picnic by the lake', 'draft', '2030-05-01 14:00', '<p>Bring cake</p>']
 *     $poll = Talk::begin(Kinds::get('poll'), "What do we sow?\n- Tomatoes\n- Peppers");
 *     [$poll->title, count((array) $poll->options)]  →  ['What do we sow?', 2]
 *     $tea = Template::of(Template::keep(make('event', ['title' => 'Weekly tea', 'time' => ['from' => 1], 'tags' => ['tea']], ada()), 'Tea', ['time']));
 *     $event = Talk::begin(Kinds::get('event'), '2030-05-01 15:00', null, $tea);
 *     [$event->title, $event->tags, Time::date($event->time['from'], 'Y-m-d H:i')]  →  ['Weekly tea', ['tea'], '2030-05-01 15:00']
 *     Talk::begin(Kinds::get('post'), 'The roses are out')->text  →  '<p>The roses are out</p>'
 *     $project = Talk::begin(Kinds::get('project'), "- Dig\n- Fill it");
 *     array_map(static fn ($one) => $one->title, array_values(Idea::many($project->held())))  →  ['Dig', 'Fill it']
 */
return function (Word $kind, string $words, ?Idea $place = null, ?array $template = null, array $files = []): Idea {
    $person = Person::current();
    $signs = Talk::signs($words);
    $fields = Field::askedIn($kind->name, $place);
    $values = [];
    $rest = $signs['words'];
    foreach ($fields as $name => $field) {
        if ($signs['when'] && ! isset($when) && $field->type()->is('span')) { $values[$name] = $when = $signs['when']['time']; $rest = trim(preg_replace('/[ ,–-]*' . preg_quote($signs['when']['words'], '/') . '/u', '', $rest, 1)); }
        if ($signs['address'] !== '' && $rest !== '' && ($field->type()->is('web') || $field->type()->is('embed') && $signs['isVideo'])) { $values[$name] = $signs['address']; $rest = ''; if (isset($fields['from'])) { $values['from'] = 'web'; } }
        if (count($signs['list']) > 1 && ! isset($isListed) && $field->type()->is('lines')) { $values[$name] = implode("\n", $signs['list']); $isListed = true; }
    }
    $steps = $kind->is('project') ? $signs['list'] : [];
    if ($steps || isset($isListed)) { $rest = trim(preg_replace('/^(?:[-*•–]|\d{1,2}[.)])\s+\S.*$/mu', '', $rest)); }
    // What needs a name gets the first line, or the first sentence of a long one
    if (! empty($fields['title']?->required) && $rest !== '' && ! isset($template['parts']['title'])) {
        [$first, $more] = array_pad(preg_split('/\R/u', $rest, 2), 2, '');
        if (mb_strlen($first) > 100 && preg_match('/^(.{10,100}?[.!?…])\s+(.+)$/su', $first, $match)) { [$first, $more] = [$match[1], trim("$match[2]\n$more")]; }
        $values['title'] = rtrim($first, $signs['isQuestion'] ? '' : '.');
        $rest = trim($more);
    }
    if ($rest !== '' && isset($fields['text'])) { $values['text'] = $rest; }
    $idea = Idea::make($kind->name, $place ? ['place' => $place->id] : [], $person);
    foreach ($values as $name => $value) { try { $idea->set([$name => $fields[$name]->read($value)]); } catch (Problem $problem) { /* it is asked later */ } }
    // Files go where the kind has room for them: many into a list, one into a picture or a file
    foreach ($files ? $fields : [] as $name => $field) {
        if (! $files || ! $field->type()->is('files') || $field->computed) { continue; }
        try { $idea->$name = $field->read($field->many ? array_map(static fn ($id) => ['id' => $id], $files) : ['id' => reset($files)]); $files = $field->many ? [] : array_slice($files, 1); } catch (Problem $problem) { /* this one is for another sort of file */ }
    }
    $idea->state = 'draft';
    $idea->save();
    if ($template) { $said = array_filter(array_map(static fn ($name) => $idea->$name, array_combine(array_keys($values), array_keys($values))), static fn ($value) => ! in_array($value, [null, '', []], true)); Template::put($template, $idea); foreach (array_diff_key($said, ['text' => 0]) as $name => $value) { $idea->$name = $value; } $idea->save(); }
    foreach ($steps as $n => $step) { Idea::make('step', ['title' => $step, 'place' => $idea->id, 'position' => $n + 1], $person)->save(); }
    return $idea;
};
