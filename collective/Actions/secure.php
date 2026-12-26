<?php
namespace Collective;

return ['title' => 'Switch to https', 'button' => 'Switch', 'said' => 'Switched', 'icon' => 'shield-check', 'group' => 'network', 'on' => 'nothing', 'who' => ['owner'], 'inner' => true, 'isNetwork' => true, 'confirm' => true, 'silent' => true,
    'about' => 'From then on, everything travels encrypted, and the old addresses lead to the new ones. The network first sees whether it works. You sign in once more at the new address.',
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        $address = 'https://' . preg_replace('/:80$/D', '', Request::host());
        // The network looks at its own address as strangers do; if the host does not allow that, being here by https is proof enough
        if (! Request::sentSecurely()) {
            $reply = Http::fetch("$address/collective-rewrite-test", ['timeout' => 8, 'maxRedirects' => 0]);
            if ($reply['body'] !== 'rewriting works') { throw new Problem(t('It does not work yet.') . ' ' . Host::says('certificate') . ($reply['error'] ? ' ' . t('The reason: {reason}', ['reason' => $reply['error']]) : '')); }
        }
        Config::save(['url' => $address]);
        $outcome->go = Account::key('come in', $person->name, '/sign-in/link', 600, '/manage/system');
    }];
