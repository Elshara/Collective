<?php
namespace Collective;

/**
 * Shows the day and the time.
 *
 *     (new Field('ends', ['type' => 'moment']))->show(3600)  →  '<time datetime="1970-01-01T01:00:00Z">1 January 1970, 01:00</time>'
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    return $value ? Html::time(['datetime' => Time::iso((int) $value)], Time::date((int) $value)) : Html::raw('');
};
