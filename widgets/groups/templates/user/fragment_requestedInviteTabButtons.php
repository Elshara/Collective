<?php
/**
 * Buttons for the Requested Invite tab.
 */
echo XG_ActionHelper::choiceButton('invite', xg_html('INVITE')), ' ', XG_ActionHelper::choiceButton('ignoreInvitationRequest', xg_html('IGNORE'));
