<?php
namespace Collective;

/**
 * Makes a draft of something new with its first answer, and returns its own way of questions: from now on, every answer goes into the
 * draft, and nothing is lost. Guests have no drafts; what they say waits until they have joined.
 *
 *     Person::current(ada());
 *     $wizard = Reader::find('Actions/publish', 'starts')(Wizard::of(Actions::get('publish'), [], ['kind' => 'post']), ['text' => 'Roses']);
 *     [$wizard->ideas[0]->state, Text::plain($wizard->ideas[0]->text), $wizard->next()]  →  ['draft', 'Roses', '']
 *     Person::current(olivia());
 *     Reader::find('Actions/publish', 'starts')(Wizard::of(Actions::get('publish'), [], ['kind' => 'page']), ['title' => 'Rules'])->ideas[0]->state  →  'draft'
 *
 * What was known before the first question is not asked again, and is not counted.
 *
 *     $draft = Reader::find('Actions/publish', 'starts')(Wizard::of(Actions::get('publish'), [], ['kind' => 'action', 'title' => 'Tried', 'kinds' => 'post']), ['does' => 'open'])->ideas[0];
 *     array_keys(Wizard::of(Actions::get('edit'), [$draft], [])->steps())  →  ['does', 'opens']
 *
 * What has been left out on purpose is not asked again either.
 *
 *     $draft = Reader::find('Actions/publish', 'starts')(Wizard::of(Actions::get('publish'), [], ['kind' => 'toolbar', 'stands' => 'local']), ['kinds' => ''])->ideas[0];
 *     Wizard::of(Actions::get('edit'), [$draft], [])->next()  →  'entries'
 *
 *     Person::current(Person::guest());
 *     Reader::find('Actions/publish', 'starts')(Wizard::of(Actions::get('publish'), [], ['kind' => 'post']), ['text' => 'Roses'])  →  null
 */
return function (Wizard $wizard, array $answer): ?Wizard {
    $person = Person::current();
    $kind = Kinds::get((string) ($wizard->given['kind'] ?? 'post'));
    if (! $person->id) { return null; }
    if (Kind::isFormat($kind) && ! Kind::isOn($kind) && ! Kind::take($kind, $person)) { throw new Problem(t('There is no such kind of content.'), '', 403); }
    $place = Idea::written((string) ($wizard->given['place'] ?? ''));
    $suggested = $wizard->example['with'] ?? [];
    $said = $answer + $wizard->sent;
    $known = $said + $wizard->given + $suggested;
    $fields = Field::askedIn($kind->name, $place, $known);
    [$values] = Form::read(array_intersect_key($fields, $known), $known);
    $idea = Idea::make($kind->name, $place ? ['place' => $place->id] : [], $person);
    $idea->set($values);
    $idea->state = 'draft';
    // What was known before the first question, such as the words that somebody has written, is no question: it stands in the sum
    $idea->_given = array_keys(array_diff_key($values, $said, $suggested)) ?: null;
    // What an example suggests stands in it already, and is asked nevertheless
    if ($wizard->example) { [$idea->_example, $idea->_open] = [$wizard->example['code'], array_keys(array_diff_key(array_intersect_key($values, $suggested), $said)) ?: null]; }
    $idea->save();
    if ($wizard->example) { Example::note($wizard->example['code'], $idea->id); }
    // What has been left out on purpose is not asked again, also if it was the first question
    foreach (array_keys($said, '', true) as $name) { Actions::get('edit')->leave([$idea], (string) $name); }
    $wizard->end();
    return Wizard::of(Actions::get('edit'), [$idea], array_intersect_key($wizard->given, ['go' => 0]), $wizard->look);
};
