<?php
namespace Collective;

return ['title' => 'Get the newest version', 'said' => 'The newest version is there', 'about' => 'Fetches the program anew from where it is developed. Contents and settings stay as they are.', 'icon' => 'download', 'group' => 'network', 'on' => 'nothing', 'who' => ['administrator'], 'inner' => true, 'isNetwork' => true, 'isFinal' => true,
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        $what = Version::update();
        $outcome->result = $what ? ['version' => $what['version'], 'files' => count($what['changed']), 'news' => $what['news']] : null;
        $outcome->message = $what ? trim(t('The newest version is there.') . ' ' . implode(' ', array_slice($what['news'], 0, 3))) : t('This is the newest version already.');
        $outcome->go = $what ? '/manage/news' : '/manage/system';
    }];
