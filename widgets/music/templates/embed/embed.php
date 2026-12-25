<?php
if (! $this->tracks && ! $this->embed->isOwnedByCurrentUser()) { return; }
$embed = $this->embed;
$box = function ($name, $label) use ($embed) { return array('label' => $label, 'isOn' => $embed->get($name) === 'true', 'value' => 'true', 'off' => 'false'); };
echo XG_BoxHelper::start($embed, 'xg_module_music', xnhtmlentities($this->title), $this->_buildUrl('embed', 'setValues', array('id' => $embed->getLocator())), array(
        'playlistSet' => array('label' => xg_text('OPTION_FROM'), 'options' => $this->playlist_options, 'value' => $embed->get('playlistSet')),
        'playlistUrl' => array('label' => xg_text('ADDRESS_OF_PODCAST'), 'value' => $embed->get('playlistUrl')),
        'autoplay' => $box('autoplay', xg_text('START_AUTOMATICALLY')), 'showPlaylist' => $box('showPlaylist', xg_text('SHOW_PLAYLIST')), 'shuffle' => $box('shuffle', xg_text('SHUFFLE_PLAYLIST'))));
$this->renderPartial('fragment_moduleBodyAndFooter', array('columnCount' => $this->columnCount)) ?>
</div>
