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
                            <h3><?= xg_html('ADD_A_VIDEO_FROM_YOUTUBE') ?></h3>
                            <?php
                            if ($this->errors) { ?>
                                <dl class="errordesc msg" id="add_video_form_notify">
                                    <dt><?= xg_html('THERE_HAS_BEEN_AN_ERROR') ?></dt>
                                    <?php foreach (array_unique($this->errors) as $error) { ?><dd><?= xnhtmlentities($error) ?></dd><?php } ?>
                                </dl>
                            <?php
                            } ?>
                            <form id="add_video_form" action="<?= xnhtmlentities($this->_buildUrl('video', 'create')) ?>" method="post">
                                <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
                                <p>
                                    <label for="video_embed"><?= xg_html('PASTE_IN_EMBED') ?></label><br />
                                    <textarea id="video_embed" name="embedCode" rows="3" cols="50" placeholder="https://www.youtube.com/watch?v=…" required><?= xnhtmlentities((string) $this->embedCode) ?></textarea>
                                </p>
                                <p><small><?= xg_html('VIDEO_ADDRESS_HELP') ?></small></p>
                                <p class="buttongroup"><input type="submit" class="button button-primary" value="<?= xg_html('ADD_VIDEO') ?>" /></p>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="xg_1col">
                    <div class="xg_module">
                        <div class="xg_module_body">
                            <h3><?= xg_html('MORE_WAYS_TO_ADD_VIDEOS') ?></h3>
                            <?php $this->renderPartial('fragment_addByComputer'); ?>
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
