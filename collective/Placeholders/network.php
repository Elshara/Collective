<?php
namespace Collective;
return ['title' => 'Name of the network', 'order' => 3, 'value' => static fn (?Thing $thing) => (string) Setting::get('name')];
