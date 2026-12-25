<?php
if (! $this->embed->isOwnedByCurrentUser() && ! XG_SecurityHelper::userIsAdmin() && ($this->activity_off_user || ! $this->embed->get('activityItemsCount') || ! $this->embed->get('activityNum'))) { return; }
echo XG_BoxHelper::start($this->embed, 'xg_module_activity', xg_html('LATEST_ACTIVITY'), $this->setValuesUrl, array(
        'activityNum' => array('label' => xg_text('OPTION_SHOW'), 'options' => XG_BoxHelper::counts(0, 4, 8, 12, 16, 20), 'value' => $this->embed->get('activityNum'))));
echo $this->moduleBodyAndFooterHtml; ?>
</div>
