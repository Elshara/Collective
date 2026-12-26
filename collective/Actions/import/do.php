<?php
namespace Collective;

/**
 * Takes a file or an address, and looks what is in it. The files that somebody has sent go into a folder that nobody can
 * reach from outside, because an archive may hold private things.
 *
 *     $file = File::add(file_called('# Roses', 'a.md')->path, 'a.md', ada());
 *     $outcome = Action::run('import', null, ['files' => [$file['id']]], ada());
 *     [$outcome->made->format, $outcome->made->stage, $outcome->made->audience, $outcome->go === $outcome->made->url(), (int) Db::value('SELECT COUNT(*) FROM {file}')]  →  ['documents', 'ready', 'me', true, 0]
 *     Action::run('import', null, [], ada())->isGood()  →  false
 *     $bad = File::add(file_called("\1\2", 'a.bin')->path, 'a.bin', ada());
 *     [Action::run('import', null, ['files' => [$bad['id']]], ada())->isGood(), (int) Db::value("SELECT COUNT(*) FROM {thing} WHERE kind = 'import'")]  →  [false, 1]
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): Thing {
    $web = trim((string) ($values['web'] ?? ''));
    $files = [];
    foreach (File::list($values['files'] ?? null) as $file) {
        $row = Db::row('SELECT id, token, name FROM {file} WHERE id = ? AND person = ?', [(int) $file['id'], $person->id]);
        if ($row) { $files[(int) $row['id']] = [Files::path($row['token'], $row['name']), (string) ($file['called'] ?? $row['name'])]; }
    }
    if (! $files) { $files = [Import::fetch($web)]; } else { $web = ''; }
    if ($web !== '' && ! preg_match('~^[a-z]+:~i', $web)) { $web = "https://$web"; }
    $import = Thing::make('import', ['web' => $web], $person)->save();
    try { $import->bring(array_values($files))->look(); }
    catch (Problem $problem) { $import->clear(); $import->erase(); throw new Problem($problem->getMessage(), $web === '' ? 'files' : 'web'); }
    finally { if ($web === '') { foreach (array_keys($files) as $id) { File::drop($id); } } }
    $outcome->go = $import->url();
    return $import;
};
