<?php
$users = array();
foreach ($this->administratorInfo['users'] as $user) {
    $profile = $this->administratorProfiles[$user->contributorName];
    list($status, $statusHtml) = Index_MembershipHelper::status($profile);
    $users[] = array(
            'name' => xg_username($profile),
            'profileUrl' => User::quickProfileUrl($profile->screenName),
            'ningId' => $profile->screenName,
            'checkboxName' => XG_SecurityHelper::userIsOwner($profile) || ! XG_SecurityHelper::userIsOwner() ? null : 'user_' . $profile->screenName,
            'email' => $profile->email,
            'date' => $user->createdDate,
            'statusHtml' => $statusHtml,
            'status' => $status);
}
$this->renderPartial('fragment_list', 'membership', array(
        'tab' => xg_text('ADMINISTRATORS'),
        'action' => 'saveAdministrators',
        'buttons' => XG_SecurityHelper::userIsOwner() ? array(XG_ActionHelper::choiceButton('demote', xg_html('DEMOTE_FROM_ADMINISTRATOR'))) : array(),
        'users' => $users,
        'dateTitle' => xg_text('DATE_JOINED'),
        'total' => $this->administratorInfo['numUsers']));
