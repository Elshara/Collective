<?php
namespace Collective;

return ['title' => 'Switch on or off', 'said' => 'Kept', 'icon' => 'power', 'group' => 'network', 'on' => 'nothing', 'who' => ['administrator'], 'inner' => true, 'isNetwork' => true,
    'fields' => ['kind' => ['type' => 'line', 'title' => 'Kind', 'required' => true], 'state' => ['type' => 'choice', 'title' => 'State', 'options' => ['on' => 'On', 'off' => 'Off'], 'default' => 'on']],
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        $kind = Kinds::find((string) $values['kind']);
        if (! $kind || ! in_array($kind->group, ['content', 'moment'], true)) { throw new Problem(t('There is no such kind of content.'), '', 404); }
        $switches = (array) Setting::get('kinds', []);
        $isOn = $values['state'] !== 'off';
        if ($isOn === (bool) $kind->on) { unset($switches[$kind->name]); } else { $switches[$kind->name] = $isOn; }
        Setting::change(['kinds' => $switches], $outcome);
        $outcome->message = $isOn ? t('Switched on: {title}', ['title' => t((string) $kind->plural)]) : t('Switched off: {title}', ['title' => t((string) $kind->plural)]);
        $outcome->go = '/manage/kinds';
    },
    'undo' => static function (?Thing $thing, array $row, Person $person): void { Setting::restore($row); }];
