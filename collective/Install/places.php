<?php
namespace Collective;

/**
 * Returns where the data can be kept on this host, the best place first: name => [title, about, kind, values]. A database
 * that the host has prepared comes first, then a file, then a database of which people enter the name and the password.
 *
 *     [array_key_first(Install::places([])), Install::places([])['file']['kind']->name]  →  ['file', 'file']
 *     $places = Install::places(['DATABASE_URL' => 'mysql://ada:x@db/garden']);
 *     [array_key_first($places), $places['given']['values']['database']]  →  ['given', 'garden']
 */
return function (?array $environment = null): array {
    $places = [];
    $kinds = Databases::all();
    uasort($kinds, static fn ($a, $b) => $a->order <=> $b->order);
    if ($given = Database::given($environment)) { $places['given'] = ['title' => t('In the database that your host has prepared'), 'about' => t('“{database}” on {host}', ['database' => $given['database'], 'host' => $given['host']]), 'kind' => $kinds['mysql'], 'values' => $given]; }
    foreach ($kinds as $name => $kind) { if ($kind->works() === '') { $places[$name] = ['title' => t((string) $kind->title), 'about' => t((string) $kind->about), 'kind' => $kind, 'values' => null]; } }
    return $places;
};
