<?= XG_BoxHelper::start($this->embed, 'module_page', xnhtmlentities($this->_widget->title), $this->_buildUrl('embed', 'setValues', array('id' => $this->embed->getLocator())), array(
        'pageSet' => array('label' => xg_text('OPTION_FROM'), 'options' => $this->options, 'value' => $this->embed->get('pageSet')))) ?>
    <?php $this->renderPartial('fragment_moduleBodyAndFooter', array('pagesAndComments' => $this->pagesAndComments, 'pages' => $this->pages, 'columnCount' => $this->columnCount, 'embed' => $this->embed, 'showContributorName' => $this->embed->getType() != 'profiles')) ?>
</div>
