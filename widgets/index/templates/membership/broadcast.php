<?php xg_header('manage', xg_text('BROADCAST_MESSAGE')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('broadcast', xg_text('BROADCAST_MESSAGE'), xg_html('BROADCAST_ABOUT', $this->memberCount)) ?>
    <form id="xg_broadcast_form" method="post" action="<?= xnhtmlentities($this->url) ?>">
        <?= Index_ManageHelper::field('subject', xg_text('SUBJECT'), '<input type="text" class="textfield" id="subject" name="subject" required maxlength="200">') ?>
        <?= Index_ManageHelper::field('body', xg_text('MESSAGE'), '<textarea id="body" name="body" required maxlength="2000" rows="10"></textarea>', xg_html('BROADCAST_HELP')) ?>
        <p class="buttongroup"><button type="submit" class="button button-primary"><?= xg_html('SEND') ?></button></p>
    </form>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(); ?>
