<?php
/**
 * Buttons for the Invited tab.
 */
echo XG_ActionHelper::choiceButton('resendInvitation', xg_html('RESEND_INVITATION')), ' ', XG_ActionHelper::choiceButton('cancelInvitation', xg_html('CANCEL_INVITATION'));
