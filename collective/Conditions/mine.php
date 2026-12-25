<?php
namespace Collective;

return ['title' => 'is me', 'order' => 40, 'takes' => '', 'sql' => '{has} = {me}', 'suits' => ['person'], 'numeric' => true, 'fits' => static fn ($has) => (int) $has === Person::current()->id];
