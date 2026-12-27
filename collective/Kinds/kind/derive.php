<?php
namespace Collective;

/**
 * Gives a new kind an address for its list, and keeps only what is different about the fields that come with the program.
 * Better words and new answers in a later version reach a kind that an owner has changed this way.
 *
 *     $recipe = Idea::make('kind', ['title' => 'Recipe', 'plural' => 'Recipes'], olivia())->save();
 *     [$recipe->name, $recipe->address, Kinds::get('recipe')->address]  →  ['recipe', 'recipes', 'recipes']
 *     $other = Idea::make('kind', ['title' => 'Recipe', 'plural' => 'Recipes'], olivia())->save();
 *     [$other->name, $other->address]  →  ['recipe_2', 'recipes-2']
 *     Idea::make('kind', ['title' => 'Photo of us', 'plural' => 'Photos'], olivia())->save()->address  →  'photos-2'
 *     Idea::make('kind', ['title' => 'Shelf', 'plural' => 'Shelf'], olivia())->save()->address  →  'shelf-2'
 *     $photo = Idea::make('kind', ['name' => 'photo', 'title' => 'Photo', 'plural' => 'Photos', 'fields' => Kind::asIdea('photo')['fields']], olivia());
 *     $photo->fields = [['title' => 'The picture'] + $photo->fields[0], ['off' => true] + $photo->fields[1]] + $photo->fields;
 *     $photo->save();
 *     [$photo->address, array_slice($photo->fields, 0, 3)]  →  [null, [['name' => 'image', 'base' => true, 'title' => 'The picture', 'ask' => 'Which photo is it?'], ['name' => 'title', 'base' => true, 'off' => true], ['name' => 'text', 'base' => true]]]
 *     $product = Idea::make('kind', ['name' => 'product', 'title' => 'Product', 'plural' => 'Products', 'fields' => [['name' => 'deal', 'base' => true], ['name' => 'size', 'title' => 'Size', 'when' => [['deal', 'is', 'For sale']]]]], olivia())->save();
 *     $product->fields[1]['when']  →  [['deal', 'is', 'sell']]
 */
return function (Idea $kind): void {
    if (! $kind->address && ! Reader::facts('Kinds', $kind->name)) {
        $address = $of = Text::slug((string) ($kind->plural ?: $kind->title), 40) ?: strtr($kind->name, '_', '-');
        for ($n = 2; Page::taken($address) || in_array($address, Page::TABS, true); $n++) { $address = "$of-$n"; }
        $kind->address = $address;
    }
    if (! $kind->fields) { return; }
    $base = Kind::base((string) $kind->name, (string) $kind->like);
    $rows = [];
    foreach ((array) $kind->fields as $row) {
        if (empty($row['base'])) { $rows[] = $row; continue; }
        $of = $base[$row['name'] ?? ''] ?? null;
        if (! $of) { continue; } // it does not come with the program any more
        $facts = [];
        foreach (['title', 'ask', 'help', 'group', 'required', 'isAsked', 'off'] as $fact) {
            if (! array_key_exists($fact, $row) || $of->required && in_array($fact, ['required', 'isAsked', 'off'], true)) { continue; }
            $usual = $of->facts[$fact] ?? ($fact === 'help' ? $of->help : null);
            if ($row[$fact] != $usual && $row[$fact] !== t((string) $usual) && ! ($row[$fact] === '' && $fact === 'title')) { $facts[$fact] = $row[$fact]; }
        }
        // With another name, the question that comes with the old one is not asked by itself: whoever wants it says so
        if (isset($facts['title']) && ($row['ask'] ?? '') !== '') { $facts['ask'] = $row['ask']; }
        $rows[] = ['name' => $row['name'], 'base' => true] + $facts;
    }
    $rows = Kind::keepApart($kind, $rows);
    $fields = $base + Field::list(array_column($rows, null, 'name'));
    foreach ($rows as $n => $row) { if (! empty($row['when'])) { $rows[$n]['when'] = Condition::written($row['when'], $fields); } }
    $kind->fields = $rows;
};
