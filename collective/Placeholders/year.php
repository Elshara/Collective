<?php
namespace Collective;
return ['title' => 'This year', 'order' => 5, 'value' => static fn (?Idea $idea) => Time::date(time(), 'Y')];
