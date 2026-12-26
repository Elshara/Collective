<?php
namespace Collective;
return ['title' => 'Date', 'icon' => 'calendar', 'group' => 'insert', 'order' => 12, 'about' => 'Calendars and search engines understand it', 'words' => 'time today day clock', 'is' => 'time',
    'fields' => ['when' => ['title' => 'When?', 'type' => 'moment', 'required' => true, 'default' => 'now'], 'look' => ['title' => 'Look', 'type' => 'choice', 'required' => true, 'default' => 'j F Y', 'options' => static fn () => array_combine($formats = array_unique([t('j F Y'), t('l, j F Y'), t('j F Y, H:i'), t('j M Y'), 'Y-m-d', 'H:i']), array_map(static fn ($format) => Time::date(time(), $format), $formats))]],
    'make' => static fn (array $values): Html => Html::time(['datetime' => Time::iso((int) $values['when'])], Time::date((int) $values['when'], $values['look'])),
    'read' => static fn (object $node): array => ['when' => strtotime($node->has['datetime'] ?? '') ?: null]];
