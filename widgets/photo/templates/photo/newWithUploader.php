<?php xg_header(W_Cache::current('W_Widget')->dir, $title = xg_text('ADD_PHOTOS')); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_3col first-child">
			<?php XG_PageHelper::subMenu(Photo_HtmlHelper::subMenu($this->_widget, 'none')) ?>
			<?= xg_headline($title)?>
            <div class="xg_colgroup">
                <div class="xg_3col first-child">
                    <div class="xg_module">
                        <div class="xg_module_body pad">
                            <h3><?= xg_html('UPLOAD_PHOTOS_FROM_YOUR_COMPUTER') ?></h3>
                            <?php
                            W_Cache::getWidget('main')->dispatch('mediauploader', 'container', array(array(
                                    'type' => 'photos',
                                    'uploadUrl' => $this->_widget->buildUrl('photo', 'createWithUploader'),
                                    'successUrl' => $this->_widget->buildUrl('photo', 'listForContributor', array('screenName' => $this->_user->screenName, 'uploaded' => 1)),
                                    'simpleUrl' => $this->_widget->buildUrl('photo', 'new'),
                                    'visibility' => Photo_UserHelper::get(Photo_UserHelper::load($this->_user), 'defaultVisibility')))); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="xg_1col last-child">
            <?php xg_sidebar($this); ?>
        </div>
    </div>
</div>
<?php xg_footer(); ?>
