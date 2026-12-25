<?php
namespace Collective;

/**
 * Returns the pages of settings with their titles: name => title.
 *
 *     Setting::pages()['safety']  →  'Safety'
 *     array_key_first(Setting::pages())  →  'network'
 */
return function (): array {
    $titles = ['network' => t('General'), 'safety' => t('Safety'), 'money' => t('Money'), 'connections' => t('Connections')];
    $pages = [];
    foreach (Settings::all() as $word) { if (! $word->inner) { $pages[$word->page] = $titles[$word->page] ?? t(ucfirst(strtr($word->page, '_', ' '))); } }
    return array_intersect_key($titles, $pages) + $pages;
};
