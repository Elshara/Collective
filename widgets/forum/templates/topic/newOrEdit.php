<?php
// This page is designed to function acceptably with Javascript turned off. [Jon Aquino 2007-01-24]
xg_header(W_Cache::current('W_Widget')->dir, $this->title); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div id="form_section" class="xg_3col first-child">
            <?= $this->renderPartial('fragment_navigation', '_shared', array('hideStartDiscussionLink' => !$this->editingExistingTopic )) ?>
			<?= xg_headline($this->title)?>
            <?= XG_GroupHelper::groupLink() ?>
            <div class="xg_colgroup">
                <div class="xg_3col first-child">
                    <div class="xg_module" style="z-index:2">
                        <div class="xg_module_head notitle"></div>
                        <div class="xg_module_body">
                            <form id="add_topic_form" action="<?= xnhtmlentities($this->formUrl) ?>" method="post" enctype="multipart/form-data"<?= XG_MediaUploaderHelper::settings() ?>>
                                <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
                                <dl class="errordesc msg" id="add_topic_form_notify" <?= $this->errors ? '' : 'style="display: none"' ?>>
                                    <?php
                                    if ($this->errors) { ?>
                                        <dt><?= xg_html('THERE_HAS_BEEN_AN_ERROR') ?></dt>
                                        <dd>
                                            <ol>
                                                <?php
                                                foreach (array_unique((array) $this->errors) as $error) { ?>
                                                    <li><?= xnhtmlentities($error) ?></li>
                                                <?php
                                                } ?>
                                            </ol>
                                        </dd>
                                    <?php
                                    } ?>
                                </dl>
                                <fieldset class="nolegend">
                                    <dl>
                                        <dt><label for="title"><?= xg_html('DISCUSSION_TITLE') ?></label></dt>
                                        <dd><?= $this->form->text('title','id="title" style="width:98%" class="textfield" size="54" required autofocus maxlength="' . Topic::MAX_TITLE_LENGTH . '"') ?></dd>
                                    </dl>
                                    <dl>
                                        <dt><label for="post"><?= xg_html('FIRST_POST') ?></label></dt>
                                        <dd><?= $this->form->textarea('description', 'id="post" rows="10" cols="60" required' . XG_EditorHelper::attributes(array('maxLength' => Topic::MAX_DESCRIPTION_LENGTH))) ?></dd>
                                    </dl>
                                    <?php
                                    if (xg_count($this->categories) > 1) {
                                        $categoryIdsToTitles = array();
                                        foreach ($this->categories as $category) {
                                            $categoryIdsToTitles[$category->id] = $category->title;
                                        } ?>
                                        <dl>
                                            <dt><label for="category"><?= xg_html('CATEGORY') ?></label></dt>
                                            <dd><?= $this->form->select('categoryId', $categoryIdsToTitles, false, 'id="category"') ?></dd>
                                        </dl>
                                    <?php
                                    } elseif (xg_count($this->categories) == 1) { ?>
                                        <input type="hidden" name="categoryId" id="category" value="<?= $this->categories[0]->id ?>" />
                                    <?php
                                    } ?>
                                    <dl>
                                        <dt><label for="tags"><?= xg_html('TAGS') ?></label></dt>
                                        <dd><?= $this->form->text('tags','id="tags" class="textfield" size="51" style="width: 95%" maxlength="' . XG_TagHelper::MAX_TAGS_LENGTH . '"') ?>
                                            <?= xg_help(xg_html('TAGS_ARE_SHORT_DESCRIPTIONS_DISCUSSION')) ?>
                                        </dd>
                                    </dl>
                                    <?php
                                    if ($this->emptyAttachmentSlotCount) { ?>
                                        <dl>
                                            <dt><span><?= xg_html('UPLOAD_FILES') ?></span></dt>
                                            <dd>
                                                <ul class="options">
                                                    <?php
                                                    for ($i = 1; $i <= $this->emptyAttachmentSlotCount; $i++) { ?>
                                                        <li <?= $this->errors["file$i"] ? 'class="error"' : '' ?>><?= $this->form->file("file$i",'class="file"') ?></li>
                                                    <?php
                                                    } ?>
                                                </ul>
                                            </dd>
                                        </dl>
                                    <?php
                                    } ?>
                                    <p class="buttongroup">
                                        <input type="submit" class="button button-primary" value="<?= xnhtmlentities($this->buttonText) ?>">
										<a class="button" href="<?= xnhtmlentities($this->cancelUrl) ?>"><?= xg_html('CANCEL') ?></a>
                                    </p>
                                </fieldset>
                            </form>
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
