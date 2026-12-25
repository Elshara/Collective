<?php
xg_header(W_Cache::current('W_Widget')->dir, $title = xg_text('EDIT_PAGE')); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div id="form_section" class="xg_3col first-child">
            <?= $this->renderPartial('fragment_navigation', '_shared') ?>
			<?= xg_headline($title)?>
            <div class="xg_colgroup">
                <div class="xg_3col first-child">
                    <div class="xg_module">
                        <div class="xg_module_head notitle"></div>
                        <div class="xg_module_body">
                            <form id="add_page_form" action="<?= xnhtmlentities($this->_buildUrl('page', 'update', '?id=' . $this->page->id)) ?>" method="post">
                                <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
                                <dl class="errordesc msg" id="add_page_form_notify" <?= $this->errors ? '' : 'style="display: none"' ?>>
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
                                        <dt><label for="title"><?= xg_html('PAGE_TITLE_COLON') ?></label></dt>
                                        <dd><input type="text" id="title" name="title" class="textfield" size="54" maxlength="<?= Page::MAX_TITLE_LENGTH ?>" value="<?= xnhtmlentities($this->page->title) ?>" required></dd>
                                    </dl>
                                    <dl>
                                        <dt><label for="post"><?= xg_html('PAGE_CONTENT') ?></label></dt>
                                        <dd><textarea id="post" cols="75" rows="20" name="description" required<?= XG_EditorHelper::attributes(array('isPage' => true, 'withFiles' => true, 'maxLength' => Page::MAX_DESCRIPTION_LENGTH)) ?>><?= xnhtmlentities($this->page->description) ?></textarea></dd>
                                    </dl>
                                    <dl>
                                        <dt><label for="allowComments"><?= xg_html('ALLOW_COMMENTS') ?></label></dt>
                                        <dd><input type="checkbox" id="allowComments" name="allowComments" class="checkbox" <?= $this->page->my->allowComments == 'Y' ? 'checked="checked"' : '' ?> /></dd>
                                    </dl>
                                    <dl>
                                        <dt><label for="tags"><?= xg_html('TAGS') ?></label></dt>
                                        <dd><input id="tags" class="textfield large" type="text" maxlength="2000" size="51" name="tags" value="<?= xnhtmlentities(XG_TagHelper::getTagStringForObjectAndUser($this->page, XN_Profile::current()->screenName)) ?>"/>
                                            <?= xg_help(xg_html('TAGS_ARE_SHORT_DESCRIPTIONS_PAGE')) ?>
                                        </dd>
                                    </dl>
                                    <p class="buttongroup">
                                        <input type="submit" class="button" value="<?= xg_html('UPDATE_PAGE') ?>">
										<a class="button" href="<?= xnhtmlentities($this->_buildUrl('page', 'list')) ?>"><?= xg_html('CANCEL') ?></a>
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
