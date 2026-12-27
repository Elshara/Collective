<?php
namespace Collective;

/**
 * Says by which way something was done, if it was not on the page. The name of a key is only told to whom it belongs.
 *
 *     $key = Pass::opened(Pass::make(ada(), 'Weather station', ['can' => 'all'])); Action::run('publish', null, ['kind' => 'post', 'text' => 'Rain'], ada(), $key->way());
 *     [History::way(History::of(['via' => $key->way()])[0], ada()), History::way(History::of(['via' => $key->way()])[0], ben())]  →  ['by a program with the key “Weather station”', 'by a program']
 *     [History::way(['action' => 'edit', 'via' => 'page'], ada()), History::way(['action' => 'edit', 'via' => 'terminal ab12'], ada())]  →  ['', 'terminal']
 */
return function (array $row, ?Person $person = null): string {
    if (History::taken($row) !== '') { return ''; }
    $way = (string) strtok((string) $row['via'], ' ');
    if (! preg_match('/^api([0-9a-z]+)$/D', $way, $match)) { return in_array($way, ['', 'page'], true) ? '' : t($way); }
    $title = (string) Db::value('SELECT title FROM {pass} WHERE id = ? AND type = \'key\' AND person = ?', [(int) base_convert($match[1], 36, 10), ($person ?? Person::current())->id]);
    return $title === '' ? t('by a program') : t('by a program with the key “{title}”', ['title' => $title]);
};
