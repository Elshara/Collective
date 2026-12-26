<?php
namespace Collective;
return ['title' => 'Name of the person who reads it', 'order' => 1, 'value' => static fn (?Thing $thing) => Person::current()->id ? (string) Person::current()->title : t('you')];
