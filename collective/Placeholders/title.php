<?php
namespace Collective;
return ['title' => 'Title of this page', 'order' => 7, 'value' => static fn (?Thing $thing) => (string) ($thing->title ?? '')];
