<?php xg_header(W_Cache::current('W_Widget')->dir, $title = xg_text('ADD_PHOTOS')); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_3col first-child">
			<?php XG_PageHelper::subMenu(Photo_HtmlHelper::subMenu($this->_widget, 'none')) ?>
			<?= xg_headline($title)?>
            <div class="xg_colgroup" id="add_photos_module">
                <div class="xg_2col first-child">
                    <div class="xg_module">
                        <div class="xg_module_body pad">
                            <form id="add_photos_form" action="<?= xnhtmlentities($this->_buildUrl('photo', 'createMultiple')) ?>" method="post" enctype="multipart/form-data"<?= XG_MediaUploaderHelper::settings() ?>>
                                <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
                                <input type="hidden" name="uploadMarker" value="present"/>
                                <?php
                                $this->renderPartial('fragment_uploadErrors', 'photo', array(
                                        'id' => 'add_photos_form_notify', 'sizeLimitError' => $this->sizeLimitError, 'failedFiles' => $this->failedFiles, 'allHadErrors' => true)); ?>
                                <h3><?= xg_html('UPLOAD_PHOTOS_FROM_YOUR_COMPUTER') ?></h3>
                                <?php
                                if (! $this->hideBulkUploaderReferences) { ?>
                                    <p><?= xg_html('HAVE_LOT_OF_PHOTOS') ?> <a href="<?= xnhtmlentities($this->_buildUrl('photo', 'newWithUploader')) ?>"><strong><?= xg_html('TRY_BULK_PHOTO_UPLOADER') ?></strong></a></p>
                                <?php
                                } ?>
                                <ol class="options">
                                    <?php
                                    for ($i = 1; $i <= 8; $i++) { ?>
                                        <li><input type="file" class="file" name="photo0<?= $i ?>" accept="<?= XG_MediaUploaderHelper::acceptedTypes('photos') ?>" aria-label="<?= xg_html('PHOTO') . ' ' . $i ?>"<?= $i == 1 ? ' required' : '' ?> /></li>
                                    <?php
                                    } ?>
                                </ol>
                                <p><small><?= xg_html('PHOTO_FORMATS_AND_SIZE', XG_MediaUploaderHelper::largestFileInMegabytes()) ?></small></p>
                                <p><small><?= xg_html('I_HAVE_RIGHT_TO_UPLOAD_PHOTOS', 'href="' . xnhtmlentities(W_Cache::getWidget('main')->buildUrl('authorization', 'termsOfService', array('previousUrl' => XG_HttpHelper::currentUrl()))) . '"') ?></small></p>
                                <p class="buttongroup"><input type="submit" class="button button-primary" value="<?= xg_html('ADD_PHOTOS') ?>" /></p>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="xg_1col">
            <div class="xg_1col first-child">
                <?php xg_sidebar($this); ?>
            </div>
        </div>
    </div>
</div>
<?php xg_footer(); ?>