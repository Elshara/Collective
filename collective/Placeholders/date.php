<?php
namespace Collective;
return ['title' => 'Today', 'order' => 4, 'value' => static fn (?Thing $thing) => Time::date(time(), t('j F Y'))];
