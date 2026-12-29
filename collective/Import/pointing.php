<?php
namespace Collective;

/**
 * Cleans what points to something else: a name such as "kind:recipe", several of them, or rows in which one stands, as in a toolbar.
 *
 *     $import = Idea::make('import', ['format' => 'json', 'site' => 'old.example', 'options' => []], ada())->save();
 *     $page = make('page', ['was' => [$import->key('5')], 'came' => $import->id], ada());
 *     $entries = Field::all('toolbar')['entries'];
 *     $import->pointing($entries, [['what' => 'idea:5', 'title' => 'Our rules', 'other' => 1], ['what' => 'idea:6'], ['what' => 'page:search']])  →  [['what' => 'idea:5', 'title' => 'Our rules'], ['what' => 'idea:6'], ['what' => 'page:search']]
 *
 * As soon as everything is there, the numbers of ideas become those that they have here. What has not come along is left out, and with it its row:
 *
 *     $import->pointing($entries, [['what' => 'idea:5'], ['what' => 'idea:6'], ['what' => 'deed:edit?step=title&about=5'], ['what' => 'page:search']], true)  →  [['what' => "idea:$page->id"], ['what' => "deed:edit?step=title&about=$page->id"], ['what' => 'page:search']]
 *     $opens = Field::all('action')['opens'];
 *     [$import->pointing($opens, 'idea:5', true) === "idea:$page->id", $import->pointing($opens, 'idea:6', true), $import->pointing($opens, 'kind:post', true)]  →  [true, null, 'kind:post']
 */
return function (Import $import, Field $field, mixed $value, bool $isHere = false): mixed {
    $clean = static function (mixed $one) use ($import, $isHere): mixed {
        if (! is_scalar($one)) { return null; }
        if (is_bool($one)) { return $one; }
        $one = Menu::moved(mb_substr(Input::clean((string) $one), 0, 200)); // it may come from an older version
        // An idea, a button, a toolbar as a menu, and what something is to be done with
        if (! $isHere || ! preg_match('~^(idea:|(?:deed|do):n|menu:own/menu/|(?:deed|do|add):[\w-]+\?(?:.*&)?(?:about|place)=)(\d+)(?=$|[?&])(.*)$~sD', $one, $is)) { return $one; }
        $found = $import->earlier($is[2]);
        return $found ? $is[1] . $found->id . $is[3] : null;
    };
    if (! is_array($value)) { return $clean($value); }
    if (! $field->type()->is('rows')) { return array_values(array_filter(array_map($clean, $value), static fn ($one) => $one !== null && $one !== '')); }
    $rows = [];
    foreach ($value as $row) {
        $kept = [];
        foreach (is_array($row) ? $field->fields() : [] as $name => $one) {
            $is = isset($row[$name]) ? $clean($row[$name]) : null;
            if ($is === null || $is === '') { if ($one->required) { continue 2; } continue; }
            $kept[$name] = $is;
        }
        if ($kept) { $rows[] = $kept; }
    }
    return $rows;
};
