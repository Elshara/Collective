<?php
if (XG_PromotionHelper::currentUserCanPromote($this->content)) {
    $id = $this->content->id; ?>
    <span data-part="feature_<?= $id ?>"><?= XG_ActionHelper::button($this->_buildUrl('promotion', $this->isFeatured ? 'remove' : 'promote', array('id' => $id, 'type' => $this->type)),
            xg_html($this->isFeatured ? 'REMOVE_FROM_HOME' : 'FEATURE_ON_HOME'),
            array('class' => 'desc ' . ($this->isFeatured ? 'feature-remove' : 'feature-add'), 'part' => 'feature_' . $id, 'back' => true)) ?></span>
<?php
}
