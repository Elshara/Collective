<?php xg_header('manage', xg_text('BADGES_AND_WIDGETS'));
$preview = function ($id, $urls, $height) { ?>
    <div class="xg_embed_preview" id="<?= $id ?>">
        <p><label for="<?= $id ?>_kind"><?= xg_html('PREVIEW') ?></label>
        <select id="<?= $id ?>_kind">
            <?php foreach ($urls as $label => $url) { ?><option value="<?= xnhtmlentities($url) ?>"><?= xnhtmlentities($label) ?></option><?php } ?>
        </select></p>
        <?= XG_EmbeddableHelper::frame(reset($urls), xg_text('PREVIEW'), '100%', $height) ?>
    </div>
<?php
}; ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('badges', xg_text('BADGES_AND_WIDGETS'), xg_html('CUSTOMIZE_YOUR_BADGES_AND_WIDGETS')) ?>
    <p><a class="desc share" href="<?= xnhtmlentities($this->_buildUrl('embeddable', 'list')) ?>"><?= xg_html('GET_THE_CODE') ?></a></p>
    <form id="xg_embed_settings" method="post" enctype="multipart/form-data" action="<?= xnhtmlentities($this->_buildUrl('embeddable', 'update')) ?>">
        <h2><?= xg_html('BACKGROUND_IMAGE_AND_COLOR') ?></h2>
        <div class="xg_embed_settings">
            <div>
                <p><label><input type="color" name="bgColor" value="#<?= xnhtmlentities($this->colors['bgColor']) ?>"> <?= xg_html('BACKGROUND_COLOR') ?></label></p>
                <?php $this->renderPartial('fragment_image', 'embeddable', array('name' => 'bgImage', 'label' => xg_text('BACKGROUND_IMAGE'), 'url' => $this->imageUrls['bgImage'])); ?>
            </div>
        </div>
        <h2><?= xg_html('NETWORK_BRANDING_BADGES') ?></h2>
        <div class="xg_embed_settings">
            <div>
                <p><label><?= $this->form->radio('badgeBranding', 'name', 'class="radio"') ?> <?= xg_html('NETWORK_NAME') ?></label>
                <input type="color" name="badgeFgColor" value="#<?= xnhtmlentities($this->colors['badgeFgColor']) ?>" aria-label="<?= xg_html('TEXT_COLOR') ?>"></p>
                <p><label><?= $this->form->radio('badgeBranding', 'logo', 'class="radio"') ?> <?= xg_html('LOGO_IMAGE') ?></label></p>
                <?php $this->renderPartial('fragment_image', 'embeddable', array('name' => 'badgeFgImage', 'label' => xg_text('LOGO_IMAGE'), 'url' => $this->imageUrls['badgeFgImage'])); ?>
            </div>
            <?php $preview('xg_badge_preview', $this->badgePreviews, 260); ?>
        </div>
        <h2><?= xg_html('NETWORK_BRANDING_WIDGETS') ?></h2>
        <div class="xg_embed_settings">
            <div>
                <p><label><?= $this->form->radio('playerBranding', 'none', 'class="radio"') ?> <?= xg_html('DONT_DISPLAY_ANY_BRANDING') ?></label></p>
                <p><label><?= $this->form->radio('playerBranding', 'name', 'class="radio"') ?> <?= xg_html('NETWORK_NAME') ?></label></p>
                <p><label><?= $this->form->radio('playerBranding', 'logo', 'class="radio"') ?> <?= xg_html('LOGO_IMAGE') ?></label></p>
                <?php $this->renderPartial('fragment_image', 'embeddable', array('name' => 'playerLogoImage', 'label' => xg_text('LOGO_IMAGE'), 'url' => $this->imageUrls['playerLogoImage'])); ?>
            </div>
            <?php $preview('xg_player_preview', $this->playerPreviews, 300); ?>
        </div>
        <?= Index_SetupHelper::buttons() ?>
    </form>
    <?= Index_ManageHelper::end() ?>
</div>
<?php XG_HtmlLayoutHelper::addScript($this->_widget->buildResourceUrl('js/embeddable/edit.js')); ?>
<?php xg_footer(); ?>
