<?php
if (! $this->activeProfiles && ! $this->embed->isOwnedByCurrentUser()) { return; }
echo XG_BoxHelper::start($this->embed, 'module_members', $this->embed->get('sortSet') === 'featured' ? xg_html('FEATURED_MEMBERS') : xg_html('MEMBERS'),
        $this->_buildUrl('embed', 'membersSetValues', array('id' => $this->embed->getLocator())), array(
        'displaySet' => array('label' => xg_text('OPTION_DISPLAY'), 'options' => $this->display_options, 'value' => $this->embed->get('displaySet')),
        'sortSet' => array('label' => xg_text('OPTION_FROM'), 'options' => $this->sort_options, 'value' => $this->embed->get('sortSet')),
        'rowsSet' => array('label' => xg_text('OPTION_SHOW'), 'options' => $this->rows_options, 'value' => $this->embed->get('rowsSet')))) ?>
    <?php $this->_widget->dispatch('embed', 'membersBodyAndFooter', array(array('profiles' => $this->activeProfiles, 'smallthumbs' => $this->smallthumbs, 'usersPerRow' => $this->usersPerRow, 'inviteUrl' => $this->inviteUrl, 'viewAllUrl' => $this->viewAllUrl, 'sortSet' => $this->embed->get('sortSet')))); ?>
</div>
