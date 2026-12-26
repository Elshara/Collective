<?php
namespace Collective;

/**
 * Makes the page that install.php shows once there is a network: the way to it, and for its owner what can be put right
 * from outside.
 *
 *     $html = Install::done();
 *     [str_contains($html, 'href="/"'), substr_count($html, '<h1'), str_contains($html, 'I cannot sign in any more'), str_contains($html, 'has moved here')]  →  [true, 1, true, false]
 *     $html = Install::done('password', [], ['code' => 'This is not the code in the file.']);
 *     [str_contains($html, '<details class="card" open>'), str_contains($html, 'id="f-password-code-problem"')]  →  [true, true]
 *     unlink(Install::codePath());
 */
return function (string $which = '', array $values = [], array $problems = []): string {
    $address = Install::address();
    $isThere = Database::isUsed();
    Install::code();
    $offers = array_filter(Repairs::all(), static fn ($repair) => $repair->name !== 'any' && $repair->fits($address));
    uasort($offers, static fn ($a, $b) => $a->order <=> $b->order);
    $fold = static fn (string $title, bool $isOpen, mixed ...$contents) => Html::details(['class' => 'card', 'open' => $isOpen], Html::summary(Html::b($title)), ...$contents);
    $proof = ['code' => ['order' => 90] + Install::proof()];
    // Whoever moves to another host may have to put right the database as well as the address: both in one step
    $moves = isset($offers['address']) ? ['here' => ['type' => 'yes', 'title' => t('From now on, the address of the network is {address}', ['address' => $address]), 'default' => true, 'order' => 91]] : [];
    $forms = [];
    foreach ($offers as $name => $repair) {
        $wrong = $which === $name ? $problems : [];
        $forms[] = $fold(t((string) $repair->title), $which === $name, Html::p(t((string) $repair->about)), Html::form(['method' => 'post', 'action' => '/install.php'],
            Html::input(['type' => 'hidden', 'name' => 'repair', 'value' => $name]),
            isset($wrong['']) || isset($wrong['url']) ? Html::p($wrong[''] ?? $wrong['url'], ['class' => 'problem', 'role' => 'alert']) : null,
            Form::fields(Field::list((array) $repair->fields + $proof + ($name === 'address' ? [] : $moves)), $which === $name ? $values : [], $wrong, $name),
            Html::div(['class' => 'buttons'], Html::button(t((string) $repair->button), ['class' => 'main-button']))));
    }
    return Install::frame(t('This network has been set up'), [
        $isThere ? Html::p(Html::a(t('Go to {network}', ['network' => (string) Setting::get('name')]), ['href' => '/', 'class' => 'button main-button'])) : Html::p(t('It cannot reach its data at the moment.'), ['class' => 'lead', 'role' => 'alert']),
        Html::h2(t('Is it yours, and something is wrong?')),
        $forms,
        $fold(t('It was not me who set it up'), false, Html::p(t('Then somebody was faster. Delete the folder “private” in the file manager of your host, and open this page again: it begins anew.'))),
    ]);
};
