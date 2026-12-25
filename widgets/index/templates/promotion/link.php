<?php
if (XG_PromotionHelper::currentUserCanPromote($this->content)) { ?>
    <span data-part="feature_<?= $this->content->id ?>"><?= XG_ActionHelper::button($this->_buildUrl('promotion', $this->action, array('src' => 'link', 'id' => $this->content->id, 'type' => $this->type)), xnhtmlentities($this->linkText),
            array('class' => "desc $this->linkClass", 'part' => 'feature_' . $this->content->id, 'back' => true)) ?></span>
<?php
}
