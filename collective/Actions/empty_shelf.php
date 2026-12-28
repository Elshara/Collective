<?php
namespace Collective;

return ['title' => 'Begin with a blank slate', 'button' => 'Take them away', 'said' => 'Nothing ready-made is left that nobody has used', 'about' => 'Takes away every ready-made format of which there is nothing yet. What people have posted stays, and you can take a format back at any time.', 'icon' => 'square', 'group' => 'network', 'on' => 'nothing', 'who' => ['administrator'], 'inner' => true, 'isNetwork' => true,
    'fields' => ['mine' => ['type' => 'yes', 'title' => 'Also those that only I have used', 'ask' => 'Shall those go as well of which nobody but you can see anything?', 'help' => 'What you have made with them stays yours. It stands in no list any more until you take the format back.', 'isAsked' => true]],
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        $was = Setting::get('kinds');
        $switches = Kind::blank(empty($values['mine']) ? null : $person);
        Setting::set('kinds', $was);
        Setting::change(['kinds' => $switches], $outcome);
        $gone = count(array_filter($switches, static fn ($isOn) => ! $isOn)) - count(array_filter((array) $was, static fn ($isOn) => ! $isOn));
        $outcome->message = $gone > 0 ? Text::count($gone, 'One ready-made format has gone back to the shelf.', '{n} ready-made formats have gone back to the shelf.') : t('There was nothing left to take away.');
        $outcome->go = '/';
    }];
