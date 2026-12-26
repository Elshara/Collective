<?php
namespace Collective;
return ['title' => 'Name of the author', 'order' => 2, 'value' => static fn (?Thing $thing) => (string) ($thing?->author()?->title ?? Person::current()->title)];
