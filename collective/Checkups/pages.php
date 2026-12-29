<?php
namespace Collective;

return ['title' => 'Privacy', 'icon' => 'shield', 'order' => 16, 'do' => static function (): ?array {
    // Goes by what visitors find at the end of every page
    $whats = array_merge([], ...array_map(static fn ($one) => array_column((array) $one->entries, 'what'), Toolbar::at(new Menu('', Person::guest()), 'foot')));
    $pages = array_filter(array_map(static fn ($what) => str_starts_with((string) $what, 'idea:') ? Idea::get((int) substr($what, 5)) : null, $whats), static fn ($one) => $one?->kind === 'page' && Person::guest()->sees($one));
    if ($pages) { return ['good', t('At the end of every page, people find what they have to know about the network.')]; }
    $written = Idea::called('page', 'privacy');
    if ($written && $written->state === 'public') { return ['warn', t('“{title}” is written, but nobody finds it.', ['title' => $written->headline(60)]), t('It belongs at the end of every page, open to everyone.'),
        ['/do/publish?' . http_build_query(['kind' => 'toolbar', 'stands' => 'foot', 'title' => t('About this network'), 'entries' => [['what' => "idea:$written->id"]]], '', '&', PHP_QUERY_RFC3986), t('Put it there')]]; }
    return ['warn', t('Nothing tells people yet what happens with their data.'), t('Many countries require a page that says so, and who is responsible. The program knows what it keeps, and suggests a text that you can change.'),
        ['/do/publish?' . http_build_query(['kind' => 'page', 'title' => t('Privacy'), 'name' => 'privacy', 'text' => Network::privacy()], '', '&', PHP_QUERY_RFC3986), t('Write it')]];
}];
