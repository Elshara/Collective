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
 *     Person::current(Person::guest());
 *     Reader::find('Actions/publish', 'starts')(Wizard::of(Actions::get('publish'), [], ['kind' => 'post']), ['text' => 'Roses'])  →  null
 */
return function (Wizard $wizard, array $answer): ?Wizard {
    $person = Person::current();
    $kind = Kinds::get((string) ($wizard->given['kind'] ?? 'post'));
    if (! $person->id) { return null; }
    if (Kind::isFormat($kind) && ! Kind::isOn($kind) && ! Kind::take($kind, $person)) { throw new Problem(t('There is no such kind of content.'), '', 403); }
    $place = Idea::written((string) ($wizard->given['place'] ?? ''));
    $fields = Field::askedIn($kind->name, $place);
    [$values] = Form::read(array_intersect_key($fields, $wizard->given + $wizard->sent + $answer), $answer + $wizard->sent + $wizard->given);
    $idea = Idea::make($kind->name, $place ? ['place' => $place->id] : [], $person);
    $idea->set($values);
    $idea->state = 'draft';
    $idea->save();
    $wizard->end();
    return Wizard::of(Actions::get('edit'), [$idea], array_intersect_key($wizard->given, ['go' => 0]), $wizard->look);
};
