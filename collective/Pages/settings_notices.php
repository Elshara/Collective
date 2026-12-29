<?php
namespace Collective;

return ['title' => 'Notices', 'doors' => ['' => ['What I hear about', 'bell']], 'about' => 'What I hear about: here, on the phone, by e-mail', 'menu' => 'settings/mine', 'icon' => 'bell', 'who' => ['member'], 'part' => 'settings', 'group' => 'People', 'order' => 21,
    'show' => static function (Page $page): Html {
        $choices = Page::choices($page, 'notices');
        $person = Person::current();
        $own = \Collective_Session::current();
        $devices = Push::devices($person);
        $button = static fn (string $action, string $title, array $values = []) => Html::form(['method' => 'post', 'action' => "/do/$action", 'data-does' => 'act'], array_map(static fn ($name, $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => $value]), array_keys($values), $values), Html::button($title, ['class' => 'small-button']));
        $rows = array_map(static fn ($device) => Html::li(['class' => 'line'], Icon::show(preg_match('/iPhone|iPad|Android/', $device['title']) ? 'smartphone' : 'laptop'), Html::div(['class' => 'grow'], $device['title'], $device['session'] === $own ? [' ', Html::span(t('this device'), ['class' => 'badge'])] : null, Html::div(['class' => 'muted small'], t('since {date}', ['date' => Time::date($device['created'], t('j F Y'))]))), $button('remove_device', t('Remove'), ['device' => $device['id']])), $devices);
        // The messages have to be encrypted. Without this part of PHP, there are none, and nothing speaks of them
        $here = Host::lacks('openssl') ? null : Html::section(['class' => 'card', 'id' => 'devices'], Html::h2(t('On your devices')), Html::p(t('Your phone or computer can show what is new even when the network is not open. The messages are encrypted; only your device can read them.')),
            Html::div(['data-does' => 'push', 'data-key' => Crypto::encode(Key::point(Push::keys()['public'])), 'data-on' => in_array($own, array_column($devices, 'session'), true) ? 'yes' : null], Html::p(['class' => 'row'], Html::button(['type' => 'button', 'class' => 'main-button', 'hidden' => true], Icon::show('smartphone'), Html::span(t('Tell me on this device'))), $devices ? $button('try_device', t('Try it out')) : null), Html::p(['class' => 'note', 'hidden' => true], Icon::show('info'), Html::span())),
            $rows ? Html::ul(['class' => 'lines'], $rows) : null);
        return Html::join(array_filter([$here, $choices]));
    }];
