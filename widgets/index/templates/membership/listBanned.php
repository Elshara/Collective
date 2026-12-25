<?php
$users = array();
foreach ($this->bannedInfo['users'] as $user) {
    $profile = $this->bannedProfiles[$user->contributorName];
    $users[] = array(
            'name' => xg_username($profile),
            'ningId' => $profile->screenName,
            'email' => $profile->email,
            'checkboxName' => 'user_' . $user->id,
            'date' => $user->createdDate,
            'statusHtml' => '<td><div class="blocked">' . xg_html('BANNED') . '</div></td>',
            'status' => XG_MembershipHelper::BANNED);
}
$this->renderPartial('fragment_list', 'membership', array(
        'tab' => xg_text('BANNED'),
        'action' => 'saveBanned',
        'buttons' => array(XG_ActionHelper::choiceButton('removeBan', xg_html('REMOVE_BAN'))),
        'users' => $users,
        'dateTitle' => xg_text('DATE_JOINED'),
        'total' => $this->bannedInfo['numUsers']));
