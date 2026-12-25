<?php
xg_header(W_Cache::current('W_Widget')->dir, $title = xg_text('ADD_A_PAGE')); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div id="form_section" class="xg_3col first-child">
            <?= $this->renderPartial('fragment_navigation', '_shared', array('noAddLink' => true)) ?>
			<?= xg_headline($title)?>
            <div class="xg_colgroup">
                <div class="xg_3col first-child">
                    <div class="xg_module">
                        <div class="xg_module_head notitle"></div>
                        <div class="xg_module_body">
                            <form id="add_page_form" action="<?= xnhtmlentities($this->_buildUrl('page', 'create')) ?>" method="post">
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
                                        <dd><?= $this->form->text('title','id="title" class="textfield" size="54" required autofocus maxlength="' . Page::MAX_TITLE_LENGTH . '"') ?></dd>
                                    </dl>
                                    <dl>
                                        <dt><label for="post"><?= xg_html('PAGE_CONTENT') ?></label></dt>
                                        <dd><?= $this->form->textarea('description', 'id="post" rows="20" cols="75" required' . XG_EditorHelper::attributes(array('isPage' => true, 'withFiles' => true, 'maxLength' => Page::MAX_DESCRIPTION_LENGTH))) ?></dd>
                                    </dl>
                                    <dl>
                                        <dt><label for="allowComments"><?= xg_html('ALLOW_COMMENTS') ?></label></dt>
                                        <dd><input type="checkbox" id="allowComments" name="allowComments" class="checkbox" /></dd>
                                    </dl>
                                    <dl>
                                        <dt><label for="tags"><?= xg_html('TAGS') ?></label></dt>
                                        <dd><?= $this->form->text('tags','id="tags" class="textfield" size="51" maxlength="' . XG_TagHelper::MAX_TAGS_LENGTH . '"') ?>
                                            <?= xg_help(xg_html('TAGS_ARE_SHORT_DESCRIPTIONS_PAGE')) ?>
                                        </dd>
                                    </dl>
                                    <p class="buttongroup">
                                        <input type="submit" class="button" value="<?= xg_html('CREATE_PAGE') ?>">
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
