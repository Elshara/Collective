<?php xg_header(W_Cache::current('W_Widget')->dir, $title = xg_text('ADD_A_VIDEO')); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_3col first-child">
            <?php XG_PageHelper::subMenu(Video_HtmlHelper::subMenu($this->_widget, 'none')) ?>
            <?= xg_headline($title) ?>
            <div class="xg_colgroup" id="add_video_module">
                <div class="xg_2col first-child">
                    <div class="xg_module">
                        <div class="xg_module_body pad">
                            <h3><?= xg_html('UPLOAD_A_VIDEO_FROM_YOUR_COMPUTER') ?></h3>
                            <?php
                            if ($this->errors) { ?>
                                <dl class="errordesc msg" id="add_video_form_notify">
                                    <dt><?= xg_html('THERE_HAS_BEEN_AN_ERROR') ?></dt>
                                    <?php foreach (array_unique($this->errors) as $error) { ?><dd><?= xnhtmlentities($error) ?></dd><?php } ?>
                                </dl>
                            <?php
                            } ?>
                            <?php
                            if (! $this->hideBulkUploaderReferences) { ?>
                                <p><?= xg_html('HAVE_LOT_OF_VIDEOS') ?> <a href="<?= xnhtmlentities($this->_buildUrl('video', 'newWithUploader')) ?>"><strong><?= xg_html('TRY_BULK_VIDEO_UPLOADER') ?></strong></a></p>
                            <?php
                            } ?>
                            <form id="add_video_form" action="<?= xnhtmlentities($this->_buildUrl('video', 'create')) ?>" method="post" enctype="multipart/form-data"<?= XG_MediaUploaderHelper::settings() ?>>
                                <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
                                <p>
                                    <input id="video_upload" name="file" type="file" class="file" accept="<?= XG_MediaUploaderHelper::acceptedTypes('videos') ?>" data-video required aria-label="<?= xg_html('UPLOAD_A_VIDEO_FROM_YOUR_COMPUTER') ?>" /><br />
                                    <small><?= xg_html('VIDEO_FORMATS_AND_SIZE', XG_MediaUploaderHelper::largestFileInMegabytes()) ?></small>
                                </p>
                                <p><small><?= xg_html('I_HAVE_RIGHT_TO_UPLOAD_VIDEO', 'href="' . xnhtmlentities(W_Cache::getWidget('main')->buildUrl('authorization', 'termsOfService', array('previousUrl' => XG_HttpHelper::currentUrl()))) . '"') ?></small></p>
                                <p class="buttongroup"><input type="submit" class="button button-primary" value="<?= xg_html('ADD_VIDEO') ?>" /></p>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="xg_1col">
                    <div class="xg_module">
                        <div class="xg_module_body">
                            <h3><?= xg_html('MORE_WAYS_TO_ADD_VIDEOS') ?></h3>
                            <?php $this->renderPartial('fragment_addEmbed'); ?>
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
