<?php
namespace Collective;

return ['title' => 'Privacy', 'icon' => 'shield', 'order' => 16, 'do' => static function (): ?array {
    if (Find::kind('page', ['where' => [['foot', 'yes']]], Person::guest())->count()) { return ['good', t('At the foot of every page, people find what they have to know about the network.')]; }
    return ['warn', t('Nothing tells people yet what happens with their data.'), t('Many countries require a page that says so, and who is responsible. The program knows what it keeps, and suggests a text that you can change.'),
        ['/do/publish?' . http_build_query(['kind' => 'page', 'title' => t('Privacy'), 'name' => 'privacy', 'foot' => 1, 'text' => Network::privacy()], '', '&', PHP_QUERY_RFC3986), t('Write it')]];
}];
