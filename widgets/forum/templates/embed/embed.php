<?php
if (!is_null($this->topicsAndComments)) {
    ob_start();
    $this->_widget->dispatch('embed', 'moduleBodyAndFooter', array(array('topicsAndComments' => $this->topicsAndComments, 'topics' => $this->topics, 'columnCount' => $this->columnCount, 'embed' => $this->embed, 'showContributorName' => $this->embed->getType() != 'profiles', 'feedAutoDiscoveryTitle' => $this->_widget->title, 'showFeedLink' => $this->showFeedLink, 'categoryIds' => $this->categories, 'userCanEdit' => $this->userCanEdit)));
    $moduleBodyAndFooter = trim(ob_get_contents());
    ob_end_clean();
} else {
    ob_start();
    $this->_widget->dispatch('embed', 'categories', array(array('categories' => $this->categories, 'showViewAll' => $this->categoryCount > $this->embed->get('itemCount'), 'embed' => $this->embed, 'userCanEdit' => $this->userCanEdit)));
    $moduleBodyAndFooter = trim(ob_get_contents());
    ob_end_clean();
}
if (! $moduleBodyAndFooter) { return; }
$embed = $this->embed;
echo XG_BoxHelper::start($embed, 'module_forum', xnhtmlentities($this->title), $this->_buildUrl('embed', 'setValues', array('id' => $embed->getLocator())),
        ($this->categoriesEnabled ? array('viewSet' => array('label' => xg_text('VIEW'), 'options' => $this->view_options, 'value' => $embed->get('viewSet'))) : array()) + array(
        'displaySet' => array('label' => xg_text('OPTION_DISPLAY'), 'options' => $this->display_options, 'value' => $embed->get('displaySet')),
        'topicSet' => array('label' => xg_text('OPTION_FROM'), 'options' => $this->options, 'value' => $embed->get('topicSet')),
        'itemCount' => array('label' => xg_text('OPTION_SHOW'), 'options' => $this->numOptions, 'value' => $embed->get('itemCount'))));
echo $moduleBodyAndFooter; ?>
</div>
