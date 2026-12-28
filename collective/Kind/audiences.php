<?php
namespace Collective;

/**
 * Returns who can see what people add with a format, as whoever builds it chooses: audience => how it is said in the sentence "Every
 * member can make one, and … can see it". With "each", everybody who adds one is asked, or it is as usual in the network.
 *
 *     Kind::audiences()['members']  →  'everyone who has signed in'
 *     [Kind::audiences()['each'], Setting::set('privacy', 'chosen'), Kind::audiences()['each']]  →  ['whoever may see the network', null, 'whoever is chosen each time']
 *     Setting::set('privacy', 'members');
 *     array_keys(Kind::audiences())  →  ['each', 'members', 'followers', 'friends', 'me']
 */
return function (): array {
    $all = ['each' => Setting::get('privacy') === 'chosen' ? t('whoever is chosen each time') : t('whoever may see the network'), 'everyone' => t('everyone'), 'members' => t('everyone who has signed in'), 'followers' => t('their followers'), 'friends' => t('their friends'), 'me' => t('nobody else')];
    return Network::isClosed() ? array_diff_key($all, ['everyone' => 0]) : $all;
};
