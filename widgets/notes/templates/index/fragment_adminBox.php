<?php
/*  $Id: $
 *
 *  Renders "admin box"
 *
 *  Parameters:
 *		$this->note
 *		$this->canFeature
 *		$this->canEdit
 *		$this->canDelete
 */
?>
<div class="adminbox xg_module xg_span-4 adminbox-right">
    <div class="xg_module_head"><h2><?=xg_html('ADMIN_OPTIONS')?></h2></div>
    <div class="xg_module_body">
        <ul class="nobullets last-child">
            <?php if ($this->canFeature) {?>
                <li data-part="feature"><?php
                    $isFeatured = XG_PromotionHelper::isPromoted($this->note);
                    echo XG_ActionHelper::button(Notes_UrlHelper::noteUrl($this->note, 'setFeatured', 'featured=' . ($isFeatured ? 0 : 1)), xg_html($isFeatured ? 'REMOVE_FROM_HOME' : 'FEATURE_ON_HOME'),
                            array('class' => $isFeatured ? 'desc feature-remove' : 'desc feature-add', 'part' => 'feature')); ?></li>
            <?php }?>
            <?php if ($this->canEdit) {?><li><a class="desc edit" href="<?=xnhtmlentities(Notes_UrlHelper::noteUrl($this->note,'edit'))?>"><?=xg_html('EDIT')?></a></li><?php }?>
            <?php if ($this->canDelete) {?><li><?= XG_ActionHelper::button(Notes_UrlHelper::noteUrl($this->note, 'delete'), xg_html('DELETE_NOTE'), array('class' => 'desc delete', 'confirm' => xg_text('ARE_YOU_SURE_DELETE_NOTE'))) ?></li><?php }?>
        </ul>
    </div>
</div>
