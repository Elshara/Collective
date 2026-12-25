<?php
$embed = $this->embed;
echo XG_BoxHelper::start($embed, 'module_photo', xnhtmlentities($this->title), $this->_buildUrl('embed', 'setValues', array('id' => $embed->getLocator())), array(
        'photoType' => array('label' => xg_text('OPTION_DISPLAY'), 'value' => $embed->get('photoType'),
                'options' => array('slideshow' => xg_text('PHOTO_SLIDESHOW'), 'thumbnails' => xg_text('THUMBNAILS'), 'albums' => xg_text('ALBUMS_NO_COLON'))),
        'photoSet' => array('label' => xg_text('PHOTOS'), 'options' => (array) $this->photoSetOptions, 'value' => $embed->get('photoSet')),
        'albumSet' => array('label' => xg_text('ALBUMS_NO_COLON'), 'options' => (array) $this->albumSetOptions, 'value' => $embed->get('albumSet')),
        'photoNum' => array('label' => xg_text('OPTION_SHOW'), 'options' => XG_BoxHelper::counts(0, 2, 4, 6, 8, 10), 'value' => $embed->get('photoNum')),
        'random' => array('label' => xg_text('RANDOM_ORDER'), 'isOn' => (bool) $embed->get('random'), 'value' => '1', 'off' => '0')));
echo $this->moduleBodyAndFooterHtml; ?>
</div>
