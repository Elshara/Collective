<?= XG_BoxHelper::start($this->embed, 'module_groups', xnhtmlentities($this->title), $this->_buildUrl('embed', 'setValues', array('id' => $this->embed->getLocator())), array(
        'groupSet' => array('label' => xg_text('OPTION_FROM'), 'options' => $this->options, 'value' => $this->embed->get('groupSet')),
        'itemCount' => array('label' => xg_text('OPTION_SHOW'), 'options' => XG_BoxHelper::counts(0, 1, 2, 3, 4, 5, 10, 20), 'value' => $this->embed->get('itemCount')))) ?>
    <?php $this->renderPartial('fragment_moduleBodyAndFooter', array('groups' => $this->groups, 'embed' => $this->embed, 'showViewAllLink' => $this->showViewAllLink, 'columnCount' => $this->columnCount, 'totalCount' => $this->totalCount)) ?>
</div>
