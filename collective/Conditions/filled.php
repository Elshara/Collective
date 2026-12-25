<?php
namespace Collective;

return ['title' => 'is filled in', 'order' => 30, 'takes' => '', 'whole' => true, 'exists' => true, 'suits' => ['text', 'number', 'time', 'list', 'other'], 'fits' => static fn ($has) => ! in_array($has, [null, '', [], false, 0], true)];
