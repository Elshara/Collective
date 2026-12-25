<?php xg_header('invite', $title = xg_text('INVITE_FRIENDS')); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_2col first-child xg_center">
			<?= xg_headline($title)?>
            <?php W_Cache::getWidget('main')->dispatch('invitation', 'contactList', array($this->invitationArgs)); ?>
        </div>
    </div>
</div>
<?php xg_footer(null, array('parseWidgets' => false)); ?>
