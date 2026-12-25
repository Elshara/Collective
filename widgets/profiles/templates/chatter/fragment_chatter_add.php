<?php
/** Partial template for rendering the 'Add a chatter' form
 * @param $profile XN_Profile Profile of the user whose chatter we're adding to
 * @param $showCommentUrl string optional URL that the user should be redirected to
 *   after a successful comment is submitted; used when the current comment page is
 *   not the page on which new comments should appear
 * @param $isOwner boolean; used to set the default state of the form to closed if being viewed by the owner.
 */
if (User::isMember($this->_user)) { ?>
    <details class="xg_fold" id="add_comment" <?= $isOwner ? '' : 'open' ?>>
        <summary id="add-comment"><?= $isOwner || ! $profile->isLoggedIn() && $profile->screenName == $this->_user->screenName ? xg_html('ADD_A_COMMENT') : xg_html('LEAVE_A_COMMENT_FOR_USERNAME', xnhtmlentities(xg_username($profile))) ?></summary>
        <form id="xg_profiles_chatterwall_post" action="<?= xnhtmlentities($this->_buildUrl('comment', 'create')) ?>" method="post">
            <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
            <dl class="vcard comment xg_lightborder">
                <dt><img class="photo" src="<?= xnhtmlentities(XG_UserHelper::getThumbnailUrl($this->_user,48,48)) ?>" height="48" width="48" alt=""/></dt>
                <dd>
                    <textarea name="comment" rows="4" cols="60" required aria-labelledby="add-comment"<?= XG_EditorHelper::attributes(array('maxLength' => 4000)) ?>></textarea>
                    <p class="buttongroup">
                        <input type="submit" class="button" value="<?= xg_html('ADD_COMMENT') ?>" />
                    </p>
                </dd>
            </dl>
            <input type="hidden" name="successTarget" value="<?= xnhtmlentities(XG_HttpHelper::currentUrl()) ?>" />
            <input type="hidden" name="attachedTo" value="<?= xnhtmlentities($profile->screenName) ?>" />
            <input type="hidden" name="attachedToType" value="User" />
            <input type="hidden" name="showCommentUrl" value="<?= xnhtmlentities($showCommentUrl ?? '') ?>" />
        </form>
    </details>
<?php
} else { ?>
    <h3 id="add_comment"><?= xg_html('YOU_NEED_TO_BE_MEMBER_COMMENTS', xnhtmlentities(XN_Application::load()->name)) ?></h3>
    <?php
    if ($this->_user->isLoggedIn() && User::isPending($this->_user)) { ?>
        <p><?= xg_html('YOUR_MEMBERSHIP_TO_X_IS_PENDING_APPROVAL', xnhtmlentities(XN_Application::load()->name)) ?></p>
    <?php
    } else { ?>
        <p><?= xg_html('SIGN_UP_OR_SIGN_IN', 'href="' . xnhtmlentities(XG_HttpHelper::signUpUrl()) . '"', 'href="' . xnhtmlentities(XG_HttpHelper::signInUrl()) . '"') ?></p>
    <?php
    }
}
