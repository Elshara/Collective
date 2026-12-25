<?php
namespace Collective;

/**
 * Sends a letter to the address of an account: a sentence or two, a button, and a reason. Returns whether it is on its way.
 *
 *     Account::letter('ada@example.com', 'Your new password', ['Choose a new password with this button.'], 'Choose a password', 'https://network.example/password?key=1')  →  true
 *     str_contains(Db::value('SELECT subject FROM {mail_queue} ORDER BY id DESC LIMIT 1'), 'Your new password')  →  true
 */
return function (string $email, string $subject, array $lines, string $button = '', string $address = '', array $options = []): bool {
    $network = (string) Setting::get('name');
    $colour = Look::of()['accent'];
    $plain = implode("\n\n", array_filter([...$lines, $address !== '' ? "$button:\n$address" : '', $network . "\n" . Request::origin()]));
    $html = (string) Html::div(['style' => 'font:16px/1.5 system-ui,sans-serif;color:#222;max-width:34rem;margin:0 auto;padding:1.5rem'], Html::p(Html::strong($network)), Html::h1($subject, ['style' => 'font-size:1.4rem;line-height:1.3']), array_map(static fn ($line) => Html::p($line instanceof Html ? $line : Html::raw(nl2br((string) Html::join([$line])))), $lines),
        $address !== '' ? Html::p(Html::a($button, ['href' => $address, 'style' => "display:inline-block;padding:.7rem 1.4rem;border-radius:99px;background:$colour;color:#fff;font-weight:600;text-decoration:none"])) : null, Html::p(['style' => 'font-size:.85rem;color:#666'], $address !== '' ? [t('If the button does not work, open this address:'), ' ', Html::a($address, ['href' => $address, 'style' => 'color:#666;word-break:break-all'])] : null));
    return Mailer::send($email, $subject, $plain, ['html' => $html, 'fromName' => $network] + $options);
};
