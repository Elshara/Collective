<?php
namespace Collective;
return ['title' => 'Today', 'order' => 4, 'value' => static fn (?Idea $idea) => Time::date(time(), t('j F Y'))];
