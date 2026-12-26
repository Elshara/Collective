<?php
namespace Collective;

return ['title' => 'Switch to https', 'button' => 'Switch', 'said' => 'Switched', 'icon' => 'shield-check', 'group' => 'network', 'on' => 'nothing', 'who' => ['owner'], 'inner' => true, 'isNetwork' => true, 'confirm' => true, 'silent' => true,
    'about' => 'From then on, everything travels encrypted, and the old addresses lead to the new ones. The network first sees whether it works. You sign in once more at the new address.',
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        $address = 'https://' . preg_replace('/:80$/D', '', Request::host());
        // The network looks at its own address as strangers do, with a certificate that they trust. If the host does not allow
        // that, being here by https is proof enough
        if (! Request::sentSecurely()) {
            Config::override(['url' => $address]);
            $reply = Http::self('/collective-rewrite-test', ['timeout' => 8, 'maxRedirects' => 0, 'verify' => true]);
            Config::reload();
            if ($reply['body'] !== 'rewriting works') { throw new Problem(t('It does not work yet.') . ' ' . Host::says('certificate') . ($reply['error'] ? ' ' . t('The reason: {reason}', ['reason' => $reply['error']]) : '') . ' ' . t('If {address} opens in your browser without a warning, press this button there.', ['address' => $address])); }
        }
        Config::save(['url' => $address]);
        Checkup::note('secure');
        $outcome->go = Account::key('come in', $person->name, '/sign-in/link', 600, '/manage/system');
    }];
