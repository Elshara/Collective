<?php
echo XG_BoxHelper::start($this->embed, 'module_video', xnhtmlentities($this->title), $this->_buildUrl('embed', 'setValues', array('id' => $this->embed->getLocator())), array(
        'videoSet' => array('label' => xg_text('OPTION_FROM'), 'options' => (array) $this->videoSetOptions, 'value' => $this->embed->get('videoSet')),
        'videoNum' => array('label' => xg_text('OPTION_SHOW'), 'options' => (array) $this->num_options, 'value' => $this->embed->get('videoNum'))));
$this->renderPartial('fragment_moduleBodyAndFooter', array('videos' => $this->videos, 'columnCount' => $this->columnCount, 'embed' => $this->embed, 'numVideos' => $this->numVideos)) ?>
</div>
