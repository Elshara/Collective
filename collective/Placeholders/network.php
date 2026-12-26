<?php
namespace Collective;
return ['title' => 'Name of the network', 'order' => 3, 'value' => static fn (?Idea $idea) => (string) Setting::get('name')];
