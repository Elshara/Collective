<?php
namespace Collective;
return ['title' => 'Name of the author', 'order' => 2, 'value' => static fn (?Idea $idea) => (string) ($idea?->author()?->title ?? Person::current()->title)];
