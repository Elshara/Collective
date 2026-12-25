<?php
/**
 * The page of a member.
 *
 * @param $pageOwner XN_Content|W_Content  the User object of the member
 * @param $userIsOwner boolean  whether the current user looks at the own page
 * @param $metaDescription string
 * @param $xgLayout XG_Layout  the boxes
 */
xg_header($this->userIsOwner ? 'profile' : 'members', $this->userIsOwner ? xg_text('MY_PAGE') : xg_text('XS_PAGE', xg_username($this->pageOwner)), $this->pageOwner,
        array('about' => User::load($this->pageOwner), 'metaDescription' => $this->metaDescription)); ?>
<div id="xg_body">
    <?php XG_LayoutHelper::renderLayout($this->xgLayout, $this); ?>
</div>
<?php xg_footer(); ?>
