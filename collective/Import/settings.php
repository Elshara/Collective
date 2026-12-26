<?php
namespace Collective;

/**
 * Sets up this network as the other one was: its name, its look, its rules. Only its owner can do that.
 *
 *     $import = Thing::make('import', ['options' => ['files' => false]], olivia());
 *     $import->settings(['values' => ['name' => 'Garden', 'owner' => 'mallory', 'joining' => 'nonsense', 'look' => ['theme' => 'berry']]])  →  'replaced'
 *     [Setting::get('name'), Setting::get('owner'), Setting::get('joining'), Setting::get('look')]  →  ['Garden', 'olivia', 'everyone', ['theme' => 'berry']]
 *     Thing::make('import', ['options' => []], cora())->settings(['values' => ['name' => 'Mine']])  →  'left'
 */
return function (Import $import, array $record): string {
    if (! in_array('owner', $import->author()->rank(), true)) { return 'left'; }
    $isChanged = false;
    foreach ((array) ($record['values'] ?? []) as $name => $value) {
        $word = Settings::find((string) $name);
        if (! $word || in_array($name, ['any', 'owner', 'edition'], true) || $word->type === 'secret') { continue; }
        try {
            $field = new Field((string) $name, $word->facts);
            if ($word->inner) { $value = is_array($value) || is_scalar($value) ? json_decode(strip_tags((string) json_encode($value)), true) : null; }
            elseif ($field->type()->is('files')) { $value = $import->file(Import::sources($value)[0] ?? []); }
            else { $value = $field->read($value); }
            if ($value === null) { continue; }
            Setting::set((string) $name, $value);
            $isChanged = true;
        } catch (Problem $problem) { $import->remark(t((string) $word->title), $problem->getMessage()); }
    }
    return $isChanged ? 'replaced' : 'left';
};
