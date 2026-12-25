<?php
$users = array();
foreach ($this->pendingProfiles as $profile) {
    $users[] = array(
            'name' => xg_username($profile),
            'ningId' => $profile->screenName,
            'checkboxName' => 'user_' . $profile->screenName,
            'email' => $profile->email,
            'date' => $this->pendingUsers[$profile->screenName]->createdDate,
            'viewProfileUrl' => W_Cache::getWidget('profiles')->buildUrl('profile', 'showPending', array('id' => $profile->screenName)),
            'statusHtml' => '<td><div class="requested">' . xg_html('PENDING_APPROVAL') . '</div></td>',
            'status' => XG_MembershipHelper::REQUESTED);
}
$this->renderPartial('fragment_list', 'membership', array(
        'tab' => xg_text('PENDING'),
        'action' => 'savePending',
        'buttons' => array(
                XG_ActionHelper::choiceButton('accept', xg_html('ACCEPT_MEMBERSHIP')),
                XG_ActionHelper::choiceButton('decline', xg_html('DECLINE_MEMBERSHIP')),
                XG_ActionHelper::choiceButton(null, xg_html('BAN_FROM_NETWORK'), array('confirm' => xg_text('ARE_YOU_SURE_BAN_MEMBERS'),
                        'url' => $this->_buildUrl('bulk', 'removeByUser'), 'back' => $this->_buildUrl('membership', 'listPending', array('saved' => 1))))),
        'users' => $users,
        'dateTitle' => xg_text('DATE_APPLIED'),
        'total' => $this->pendingInfo['numUsers'],
        'extraColumns' => $this->extraColumns));
