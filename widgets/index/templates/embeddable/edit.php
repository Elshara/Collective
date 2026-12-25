<?php xg_header(null, $title = xg_text('BADGES_AND_WIDGETS'));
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
    <div class="xg_colgroup">
        <div class="xg_3col first-child">
            <?= xg_headline($title) ?>
            <?php $this->renderPartial('fragment_success', 'admin'); ?>
            <form id="xg_embed_settings" method="post" enctype="multipart/form-data" action="<?= xnhtmlentities($this->_buildUrl('embeddable', 'update')) ?>">
                <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
                <div class="xg_module">
                    <div class="xg_module_body pad">
                        <ul class="page_tabs">
                            <li><a href="<?= xnhtmlentities($this->_buildUrl('embeddable', 'list')) ?>"><?= xg_html('GALLERY') ?></a></li>
                            <li class="this"><a href="<?= xnhtmlentities($this->_buildUrl('embeddable', 'edit')) ?>"><?= xg_html('CUSTOMIZATION') ?></a></li>
                        </ul>
                        <p><?= xg_html('CUSTOMIZE_YOUR_BADGES_AND_WIDGETS') ?></p>
                        <h3><?= xg_html('BACKGROUND_IMAGE_AND_COLOR') ?></h3>
                        <div class="xg_embed_settings">
                            <div>
                                <p><label><input type="color" name="bgColor" value="#<?= xnhtmlentities($this->colors['bgColor']) ?>"> <?= xg_html('BACKGROUND_COLOR') ?></label></p>
                                <?php $this->renderPartial('fragment_image', 'embeddable', array('name' => 'bgImage', 'label' => xg_text('BACKGROUND_IMAGE'), 'url' => $this->imageUrls['bgImage'])); ?>
                            </div>
                        </div>
                        <h3><?= xg_html('NETWORK_BRANDING_BADGES') ?></h3>
                        <div class="xg_embed_settings">
                            <div>
                                <p><label><?= $this->form->radio('badgeBranding', 'name', 'class="radio"') ?> <?= xg_html('NETWORK_NAME') ?></label>
                                <input type="color" name="badgeFgColor" value="#<?= xnhtmlentities($this->colors['badgeFgColor']) ?>" aria-label="<?= xg_html('TEXT_COLOR') ?>"></p>
                                <p><label><?= $this->form->radio('badgeBranding', 'logo', 'class="radio"') ?> <?= xg_html('LOGO_IMAGE') ?></label></p>
                                <?php $this->renderPartial('fragment_image', 'embeddable', array('name' => 'badgeFgImage', 'label' => xg_text('LOGO_IMAGE'), 'url' => $this->imageUrls['badgeFgImage'])); ?>
                            </div>
                            <?php $preview('xg_badge_preview', $this->badgePreviews, 260); ?>
                        </div>
                        <h3><?= xg_html('NETWORK_BRANDING_WIDGETS') ?></h3>
                        <div class="xg_embed_settings">
                            <div>
                                <p><label><?= $this->form->radio('playerBranding', 'none', 'class="radio"') ?> <?= xg_html('DONT_DISPLAY_ANY_BRANDING') ?></label></p>
                                <p><label><?= $this->form->radio('playerBranding', 'name', 'class="radio"') ?> <?= xg_html('NETWORK_NAME') ?></label></p>
                                <p><label><?= $this->form->radio('playerBranding', 'logo', 'class="radio"') ?> <?= xg_html('LOGO_IMAGE') ?></label></p>
                                <?php $this->renderPartial('fragment_image', 'embeddable', array('name' => 'playerLogoImage', 'label' => xg_text('LOGO_IMAGE'), 'url' => $this->imageUrls['playerLogoImage'])); ?>
                            </div>
                            <?php $preview('xg_player_preview', $this->playerPreviews, 300); ?>
                        </div>
                        <p class="buttongroup">
                            <input type="submit" class="button button-primary" value="<?= xg_html('SAVE') ?>">
                            <a class="button" href="<?= xnhtmlentities($this->_buildUrl('admin', 'manage')) ?>"><?= xg_html('CANCEL') ?></a>
                        </p>
                    </div>
                </div>
            </form>
        </div>
        <div class="xg_1col last-child">
            <?php xg_sidebar($this); ?>
        </div>
    </div>
</div>
<?php XG_HtmlLayoutHelper::addScript($this->_widget->buildResourceUrl('js/embeddable/edit.js')); ?>
<?php xg_footer(); ?>
