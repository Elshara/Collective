<?php
namespace Collective;

return ['title' => 'is somebody whom I follow', 'order' => 41, 'takes' => '', 'sql' => '{has} IN (SELECT target FROM {link} WHERE source = {me} AND relation = \'follows\')', 'suits' => ['person'], 'numeric' => true, 'fits' => static fn ($has) => Link::exists(Person::current()->id, 'follows', (int) $has)];
