<?php
namespace Collective;
return ['title' => 'Name of the person who reads it', 'order' => 1, 'value' => static fn (?Idea $idea) => Person::current()->id ? (string) Person::current()->title : t('you')];
