<?php
$this->renderPartial('fragment_list', 'membership', array(
        'tab' => xg_text('INVITED'),
        'action' => 'saveInvited',
        'buttons' => array(XG_ActionHelper::choiceButton('resend', xg_html('RESEND_INVITATION')), XG_ActionHelper::choiceButton('cancel', xg_html('CANCEL_INVITATION'))),
        'users' => $this->users,
        'dateTitle' => xg_text('DATE_INVITED'),
        'total' => $this->totalNumInvites,
        'isSearchable' => false,
        'message' => $this->resendCount ? xg_html('N_INVITATIONS_RESENT', $this->resendCount) : ($this->cancelCount ? xg_html('N_INVITATIONS_CANCELLED', $this->cancelCount) : null)));
