<?php
namespace Collective;

/**
 * Returns the fields of a kind that people fill in, adapted to where the idea is to be: in a space, nobody can be chosen
 * whom the space keeps out; what is put into another idea is seen by those who see that, if nobody chooses.
 *
 *     $album = make('album', ['title' => 'Summer']); $space = make('space', ['title' => 'Gardeners']);
 *     Field::askedIn('photo', $album)['audience']->holder === $album->id  →  true
 *     Field::askedIn('photo', $space)['audience']->space === $space->id  →  true
 *     [Field::askedIn('photo')['audience']->holder, Field::askedIn('photo')['place']->of]  →  [null, 'photo']
 *
 * Where each thing says for itself who can see it, it has to be said, unless the format, the space or the album says it already.
 *
 *     $isAsked = fn ($kind, $place = null) => (bool) Field::askedIn($kind, $place)['audience']->required;
 *     $isAsked('photo')  →  false
 *     Setting::set('privacy', 'chosen');
 *     [$isAsked('photo'), $isAsked('photo', $album), $isAsked('photo', $space), Field::askedIn('space')['contents']->default]  →  [true, false, false, null]
 *     $photos = Kind::own(Kinds::get('photo'), olivia()); $photos->sees = 'friends'; $photos->save();
 *     [$isAsked('photo'), Field::askedIn('photo')['audience']->options()]  →  [false, ['friends' => 'My friends']]
 */
return function (string $kind, ?Idea $place = null, array $values = []): array {
    $fields = Field::asked($kind);
    $space = Space::around($place);
    $holder = $place && ! $place instanceof Space ? $place : null;
    $sees = Kind::sees($kind);
    // For whom nothing is meant as a rule is folded: who has no followers yet, or builds a page
    $rare = Person::current()->followers && Kinds::find($kind)?->group !== 'building' ? [] : ['followers', 'friends', 'people'];
    // What is made for something else lives there and nowhere else: a step in its project, a text on its page
    if (isset($fields['place'])) { $fields['place'] = new Field('place', ['of' => $kind] + (! $place && Kinds::find($kind)?->places ? ['isAsked' => true, 'required' => true] : []) + $fields['place']->facts); }
    foreach ($fields as $name => $field) {
        if (! $field->decides && ! $field->type()->is('audience')) { continue; }
        $more = match (true) {
            ($holder || $space) && ! $field->decides && ! isset($field->facts['options']) => array_filter(['holder' => $holder?->id, 'space' => $space?->id, 'without' => $holder ? t('Everyone who can see “{title}”', ['title' => $holder->headline(50)]) : null]),
            $holder || $space => [],
            $sees !== '' && ! $field->decides => ['options' => [$sees], 'default' => $sees, 'isFixed' => true],
            Setting::get('privacy') === 'chosen' && ($field->decides || $field->default === null) => ['isAsked' => true, 'required' => true, 'default' => null],
            default => [],
        };
        if ($field->type()->is('audience')) { $more += ['rare' => $rare, 'isLoose' => ! $space]; }
        if ($more) { $fields[$name] = new Field($name, $more + $field->facts); }
    }
    if ($place?->kind !== 'page') { unset($fields['width']); }
    $word = Kinds::find($kind);
    return $word?->can('asked') ? $word->asked($fields, $values, $place) : $fields;
};
