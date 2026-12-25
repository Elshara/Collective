<?php
/**
 * Buttons for the Members tab.
 *
 * @param XN_Content|W_Content  the Group
 */
if (Groups_SecurityHelper::currentUserCanSeePromoteToAdministratorButton($group)) {
    echo XG_ActionHelper::choiceButton('promoteToAdministrator', xg_html('PROMOTE_TO_ADMINISTRATOR')), ' ';
}
if (Groups_SecurityHelper::currentUserCanSeeDemoteFromAdministratorButton($group)) {
    echo XG_ActionHelper::choiceButton('demoteFromAdministrator', xg_html('DEMOTE_FROM_ADMINISTRATOR')), ' ';
}
echo XG_ActionHelper::choiceButton('ban', xg_html('BAN_FROM_GROUP'), array('confirm' => xg_text('ARE_YOU_SURE_BAN_MEMBER_FROM_GROUP'))), ' ',
        XG_ActionHelper::choiceButton(null, xg_html('BAN_AND_DELETE_CONTENT'), array('confirm' => xg_text('ARE_YOU_SURE_BAN_MEMBER_FROM_GROUP') . "\n" . xg_text('ALSO_DELETE_FORUM_POSTINGS'),
        'url' => $this->_buildUrl('bulk', 'banAndRemoveContent', array('groupId' => $group->id, 'limit' => 20)), 'back' => true));
