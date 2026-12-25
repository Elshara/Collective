<?php
/*  $Id: $
 *
 *  Nagivation block
 *
 *  Parameters:
 *  	$this->searchQuery
 *  	$this->canCreate
 *  	$noAddLink			suppress the "add note" link
 */
?>
<ul class="navigation">
    <li><a href="<?=Notes_UrlHelper::noteUrl('')?>"><?=xg_html('NOTES_HOME')?></a></li>
    <li><a href="<?=Notes_UrlHelper::url('allNotes')?>"><?=xg_html('ALL_NOTES')?></a></li>
    <?php if ($this->canCreate && !$noAddLink) {?>
        <li class="right"><?php $this->renderPartial('fragment_addNoteForm', 'index') ?></li>
    <?php }?>
</ul>
