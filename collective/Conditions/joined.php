<?php
namespace Collective;

return ['title' => 'is a space that I have joined', 'order' => 42, 'takes' => '', 'sql' => '{has} IN (SELECT target FROM {link} WHERE source = {me} AND relation = \'member\')', 'suits' => ['place'], 'numeric' => true, 'fits' => static fn ($has) => Link::exists(Person::current()->id, 'member', (int) $has)];
