<?php
/**
 * A form for submitting discussion comments.
 *
 * @param $heading string  Heading text for the form
 * @param $topic W_Content|XN_Content  The Topic.
 * @param $parentComment W_Content|XN_Content  The parent Comment, if any; otherwise, NULL.
 * @param $open boolean  Whether the form starts open
 * @param $buttonText string  Text for the submit button
 * @param $id string  ID for the form, or null
 * @param $text string  HTML that the text box contains at first, or null
 */ ?>
<dd<?= $id ? ' id="' . xnhtmlentities($id) . '"' : '' ?>>
    <?php
    $joinPrompt = XG_JoinPromptHelper::promptToJoinOnSave($goesToAnotherPage);
    if ($joinPrompt && $goesToAnotherPage) { ?>
        <p class="toggle"><a <?= XG_JoinPromptHelper::promptToJoin(XG_HttpHelper::currentUrl()) ?>><?= xnhtmlentities($heading) ?></a></p>
    <?php
    } else { ?>
        <details class="xg_fold" <?= $open ? 'open' : '' ?>>
            <summary><?= xnhtmlentities($heading) ?></summary>
            <form method="post" enctype="multipart/form-data"<?= XG_MediaUploaderHelper::settings() ?>
                    action="<?= xnhtmlentities($this->_buildUrl('comment', 'create', array('topicId' => $topic->id, 'parentCommentId' => $parentComment->id))) ?>">
                <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
                <?= $joinPrompt ? '<p class="xg_lightfont">' . xnhtmlentities($joinPrompt) . '</p>' : '' ?>
                <textarea name="description" rows="6" cols="60" required aria-label="<?= xnhtmlentities($heading) ?>"<?= $id ? ' data-quote-target' : '' ?><?= XG_EditorHelper::attributes(array('maxLength' => Comment::MAX_COMMENT_LENGTH)) ?>><?= xnhtmlentities($text) ?></textarea>
                <details class="xg_fold">
                    <summary><?= xg_html('WOULD_YOU_LIKE_TO_UPLOAD_FILES') ?></summary>
                    <ul class="options nobullets">
                        <?php
                        for ($i = 1; $i <= 3; $i++) { ?>
                            <li><input type="file" class="file" name="file<?= $i ?>" aria-label="<?= xg_html('UPLOAD_FILES') ?>"></li>
                        <?php
                        } ?>
                    </ul>
                </details>
                <p class="buttongroup">
                    <button type="submit" class="button button-primary"><?= xnhtmlentities($buttonText) ?></button>
                </p>
            </form>
        </details>
    <?php
    } ?>
</dd>
