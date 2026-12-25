<?php
echo XG_BoxHelper::start($this->embed, 'html_module module_text xg_reset', xnhtmlentities((string) $this->title), $this->_buildUrl('embed', 'setValues', array('id' => $this->embed->getLocator())), array(
        'title' => array('label' => xg_text('TITLE_OF_BOX'), 'value' => $this->title),
        'html' => array('label' => xg_text('TEXT'), 'value' => $this->sourceHtml, 'attributes' => XG_EditorHelper::attributes(array('isHtml' => true, 'withFiles' => true, 'maxLength' => $this->maxLength)))));
if ($this->displayHtml) { ?>
    <div class="xg_module_body"><?= $this->displayHtml ?></div>
<?php } elseif ($this->userCanEdit) { ?>
    <div class="xg_module_body"><p class="small"><?= xg_html('ADD_TEXT_TO_BOX') ?></p></div>
<?php } ?>
</div>
