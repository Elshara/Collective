<?php
namespace Collective;

return ['title' => 'I cannot sign in any more', 'about' => 'The owner of the network gets a new password. If a second step was needed for signing in, it is switched off.', 'button' => 'Let me in', 'order' => 2,
    'fields' => ['password' => ['type' => 'password', 'title' => 'A new password', 'help' => 'At least 8 characters. Several words are easy to remember and hard to guess.', 'required' => true]],
    'do' => static function (array $values): string {
        $owner = Person::of((string) Setting::get('owner'));
        $account = $owner->account() ?? throw new Problem(t('This network has no owner.'));
        Account::check((string) $values['password'], (string) $account['email']);
        Db::update('account', ['password' => password_hash(substr($values['password'], 0, Account::LONGEST_PASSWORD), PASSWORD_DEFAULT), 'updated' => time()], ['screen_name' => $owner->name]);
        $owner->second = $owner->spare = $owner->second_used = null;
        $owner->state = 'public';
        $owner->save();
        Session::endOthers($owner->name);
        if (PHP_SAPI !== 'cli') { Session::start($owner->name); }
        return t('There is a new password. You sign in with {email}.', ['email' => (string) $account['email']]);
    }];
