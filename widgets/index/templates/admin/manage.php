<?php xg_header('manage', xg_text('MANAGE')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('', xg_text('MANAGE')) ?>
    <?php if ($this->attention) { ?>
        <ul class="xg_attention">
            <?php foreach ($this->attention as list($kind, $html, $url)) { ?>
                <li class="is-<?= $kind ?>"><span><?= $html ?></span><?= $url ? '<a href="' . xnhtmlentities($url) . '">' . xg_html('TAKE_A_LOOK') . '</a>' : '' ?></li>
            <?php } ?>
        </ul>
    <?php } ?>
    <ul class="xg_figures">
        <?php foreach ($this->figures as list($title, $number, $new)) { ?>
            <li><b><?= xg_number($number) ?></b> <?= xnhtmlentities($title) ?><?= $new ? '<small>' . xg_html('N_THIS_WEEK', xg_number($new)) . '</small>' : '' ?></li>
        <?php } ?>
    </ul>
    <?php foreach ($this->areas as $name => $items) { ?>
        <h2><?= xnhtmlentities($name) ?></h2>
        <ul class="xg_tiles">
            <?php foreach ($items as list($icon, $title, $text, $url)) { ?>
                <li><a class="xg_tile" href="<?= xnhtmlentities($url) ?>"><?= xg_icon($icon) ?><span><b><?= xnhtmlentities($title) ?></b><small><?= xnhtmlentities($text) ?></small></span></a></li>
            <?php } ?>
        </ul>
    <?php }
    if ($this->isOwner) { ?>
        <h2><?= xg_html($this->isOnline ? 'NETWORK_IS_ONLINE' : 'NETWORK_IS_OFFLINE_TITLE') ?></h2>
        <form method="post" action="<?= xnhtmlentities($this->_buildUrl('admin', 'setOnline')) ?>">
            <input type="hidden" name="online" value="<?= $this->isOnline ? 'N' : 'Y' ?>">
            <p><?= xg_html($this->isOnline ? 'TAKE_OFFLINE_ABOUT' : 'NETWORK_IS_OFFLINE') ?></p>
            <p class="buttongroup"><button type="submit" class="button"><?= xg_icon('power') ?> <?= xg_html($this->isOnline ? 'TAKE_OFFLINE' : 'TAKE_ONLINE') ?></button></p>
        </form>
    <?php } ?>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(); ?>
