<?php
namespace Collective;

return ['title' => 'has a tag that I follow', 'order' => 42, 'takes' => '', 'sql' => '{has} IN (SELECT g.name FROM {thing} g JOIN {link} f ON f.target = g.id AND f.relation = \'follows\' WHERE g.kind = \'tag\' AND f.source = {me})', 'suits' => ['list'],
    'fits' => static fn ($has) => (bool) array_filter((array) $has, static fn ($tag) => is_string($tag) && ($of = Thing::called('tag', mb_strtolower($tag))) && Link::exists(Person::current()->id, 'follows', $of->id))];
