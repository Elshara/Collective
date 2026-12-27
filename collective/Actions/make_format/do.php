<?php
namespace Collective;

/**
 * Makes a format of one's own. What somebody has written before is begun with it at once.
 *
 *     $make = fn ($values, $who = null) => Action::run('make_format', null, $values + ['_form' => '1', 'title' => 'Tasting', 'parts' => ['money', 'web'], 'display' => 'gallery', 'sort' => 'newest', 'like' => 'event', 'talk' => '1', 'who' => 'member'], $who ?? olivia());
 *     $outcome = $make(['words' => 'Wine from the south']);
 *     $kind = Kinds::get('tasting');
 *     [$kind->plural, $kind->display, $kind->address, $kind->is('event'), $kind->talk, $kind->reacts]  →  ['Tastings', 'gallery', 'tastings', true, true, false]
 *     array_values(array_intersect(['title', 'time', 'text', 'money', 'web'], array_keys(Field::asked('tasting'))))  →  ['title', 'time', 'text', 'money', 'web']
 *     $draft = Idea::get((int) substr(strstr($outcome->go, 'draft='), 6));
 *     [$draft->kind, $draft->title, $draft->state]  →  ['tasting', 'Wine from the south', 'draft']
 *     $made = Idea::make('tasting', ['title' => 'Tea', 'time' => ['from' => time() + 9000]], ada()); $made->save();
 *     Action::fits(Actions::get('attend'), $made, ben())  →  true
 *     $make([])->problems  →  ['title' => 'This name is taken already.']
 *     $make(['title' => 'Other'], ben())->isGood()  →  false
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): Idea {
    $title = trim((string) $values['title']);
    $name = strtr(Text::slug($title), '-', '_');
    if ($name === '' || ctype_digit($name[0])) { $name = 'own_' . ($name ?: bin2hex(random_bytes(3))); }
    if (Kinds::exists($name)) { throw new Problem(t('This name is taken already.'), 'title'); }
    // The name of several can be changed later; here the usual one is good enough
    $plural = preg_match('/(?:s|x|ch|sh)$/i', $title) ? "{$title}es" : (preg_match('/[^aeiou]y$/i', $title) ? substr($title, 0, -1) . 'ies' : "{$title}s");
    $address = Text::slug($plural);
    if (Page::find("/$address")?->word->name !== null && Page::find("/$address")->word->name !== 'any') { $address .= '-' . bin2hex(random_bytes(2)); }
    $like = (string) $values['like'];
    $has = Field::all($like);
    $types = ['picture' => ['picture', 'Picture'], 'files' => ['files', 'Pictures and files'], 'time' => ['span', 'When?'], 'spot' => ['spot', 'Where?'], 'web' => ['web', 'Link'], 'money' => ['money', 'Price'], 'number' => ['number', 'Number'], 'lines' => ['lines', 'List'], 'person' => ['person', 'Who?'], 'yes' => ['yes', 'Yes or no']];
    $fields = [];
    if ($like === 'post') { $fields[] = ['name' => 'title', 'title' => t('Name'), 'required' => true, 'type' => 'line', 'group' => '', 'order' => 1]; }
    foreach ((array) ($values['parts'] ?? []) as $part) { if (isset($types[$part]) && ! isset($has[$part])) { $fields[] = ['name' => $part, 'type' => $types[$part][0], 'title' => t($types[$part][1])] + ($part === 'files' ? ['many' => true] : []); } }
    $kind = Idea::make('kind', ['name' => $name, 'title' => $title], $person);
    $kind->set(['plural' => $plural, 'address' => $address, 'text' => (string) ($values['text'] ?? ''), 'icon' => (string) (Kinds::get($like)->icon ?? 'box'), 'display' => (string) $values['display'], 'sort' => (string) $values['sort'], 'talk' => ! empty($values['talk'])]);
    $kind->fields = $fields;
    $kind->like = $like;
    $kind->reacts = ! empty($values['reacts']);
    $kind->who = ['publish' => [(string) $values['who']]];
    $kind->state = 'public';
    $kind->save();
    Words::forget();
    $words = trim((string) ($values['words'] ?? ''));
    $draft = Talk::begin(Kinds::get($name), $words, null, null, array_filter(explode(',', (string) ($values['sent'] ?? ''))));
    $outcome->message = t('“{name}” is there. You are making the first one.', ['name' => $title]);
    $outcome->go = "/say?draft=$draft->id";
    return $kind;
};
