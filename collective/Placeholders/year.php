<?php
namespace Collective;
return ['title' => 'This year', 'order' => 5, 'value' => static fn (?Thing $thing) => Time::date(time(), 'Y')];
