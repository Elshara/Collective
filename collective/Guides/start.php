<?php
namespace Collective;

return ['title' => 'First steps', 'about' => 'Your network is there. All of this makes it better, in any order, whenever you like.', 'icon' => 'sprout', 'order' => 1, 'who' => ['owner'], 'steps' => [
    'post' => ['title' => 'Post something', 'about' => 'The first visitors look for a sign of life.', 'icon' => 'pencil', 'address' => '/do/publish', 'isDone' => static fn (): bool => (bool) Db::value('SELECT id FROM {idea} WHERE person > 0 AND kind NOT IN (\'person\', \'page\', \'tag\', \'chat\', \'message\', \'import\', \'export\') AND state = \'public\' LIMIT 1')],
    'about' => ['title' => 'Say in one sentence what the network is about', 'about' => 'Search engines show it, and so do links in other networks.', 'icon' => 'message-square', 'address' => '/manage/settings', 'isDone' => static fn (): bool => (string) Setting::get('description') !== ''],
    'look' => ['title' => 'Choose how it looks', 'about' => 'Colours, letters, corners. You see every change at once.', 'icon' => 'palette', 'address' => '/manage/look', 'isDone' => static fn (): bool => Setting::isSet('look')],
    'mail' => ['title' => 'See whether e-mails arrive', 'about' => 'Without them, nobody can get a new password.', 'icon' => 'mail', 'address' => '/do/set_mail', 'isDone' => static fn (): bool => (bool) \Collective_Settings::get('mail.tested')],
    'space' => ['title' => 'Make the first space', 'about' => 'A room for a subject, with its own members if you like.', 'icon' => 'users', 'address' => '/do/publish?kind=space', 'isDone' => static fn (): bool => (bool) Db::value('SELECT id FROM {idea} WHERE kind = \'space\' LIMIT 1')],
    'invite' => ['title' => 'Invite somebody', 'about' => 'One person who answers is worth more than a hundred who only look.', 'icon' => 'user-plus', 'address' => '/do/invite_friends', 'isDone' => static fn (): bool => (int) Db::value('SELECT COUNT(*) FROM {idea} WHERE kind = \'person\' AND origin = \'\' AND state <> \'deleted\'') > 1],
    'cron' => ['title' => 'Let your host wake the network', 'about' => 'Then letters and planned posts also go out when nobody is there.', 'icon' => 'activity', 'address' => '/manage/system#work', 'isDone' => static fn (): bool => (int) \Collective_Settings::get('jobs.last_cron') > time() - 86400],
    'icon' => ['title' => 'Give it an icon', 'about' => 'Browsers and phones show it. Until then, it is the first letter of the name.', 'icon' => 'image', 'address' => '/manage/settings', 'isDone' => static fn (): bool => (string) Setting::get('icon') !== ''],
]];
