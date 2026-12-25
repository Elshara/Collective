<?php
$isOwner = XG_SecurityHelper::userIsOwner();
$buttons = array();
if ($isOwner) { // Don't let admins create/remove admins
    $buttons[] = XG_ActionHelper::choiceButton('promote', xg_html('PROMOTE_TO_ADMINISTRATOR'));
    $buttons[] = XG_ActionHelper::choiceButton('demote', xg_html('DEMOTE_FROM_ADMINISTRATOR'));
}
$buttons[] = XG_ActionHelper::choiceButton(null, xg_html('BAN_FROM_NETWORK'), array('confirm' => xg_text('ARE_YOU_SURE_BAN_MEMBERS_AND_CONTENT'),
        'url' => $this->_buildUrl('bulk', 'removeByUser'), 'back' => $this->_buildUrl('membership', 'listMembers', array('page' => $this->page, 'saved' => 1))));
$users = array();
foreach ($this->memberInfo['users'] as $user) {
    $profile = $this->memberProfiles[$user->title];
    list($status, $statusHtml) = Index_MembershipHelper::status($profile);
    $isProtected = $isOwner ? XG_SecurityHelper::userIsOwner($profile) : XG_SecurityHelper::userIsAdmin($profile);
    $users[] = array(
            'name' => xg_username($profile),
            'profileUrl' => User::quickProfileUrl($profile->screenName),
            'ningId' => $profile->screenName,
            'checkboxName' => $isProtected ? null : 'user_' . $profile->screenName,
            'email' => $profile->email,
            'date' => $user->createdDate,
            'statusHtml' => $statusHtml,
            'status' => $status);
}
$this->renderPartial('fragment_list', 'membership', array(
        'tab' => xg_text('MEMBERS'),
        'action' => 'saveMembers',
        'buttons' => $buttons,
        'note' => $isOwner ? xg_html('ADMINISTRATORS_HAVE_A_SIMILAR_LEVEL') : null,
        'users' => $users,
        'dateTitle' => xg_text('DATE_JOINED'),
        'total' => $this->memberInfo['numUsers'],
        'footer' => '<p class="right clear"><a class="desc download" href="' . xnhtmlentities($this->_buildUrl('membership', 'downloadMemberData')) . '" download>' . xg_html('DOWNLOAD_ALL_MEMBER_DATA') . '</a></p>'));
