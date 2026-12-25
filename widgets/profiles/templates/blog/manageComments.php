<?php
/**
 * The comments on the blog posts of the current user, to approve and to delete them.
 *
 * @param $comments array  the Comment objects of this page
 * @param $commentContributors array  screen name => XN_Profile
 * @param $posts array  ID => BlogPost object
 * @param $numComments integer  number of all comments
 * @param $pageSize integer
 */
xg_header($this->tab, xg_text('MANAGE_BLOG')); ?>
<div id="xg_body">
    <div class="xg_column xg_span-16 first-child">
        <?php XG_PageHelper::subMenu(Profiles_HtmlHelper::blogSubMenu($this->_widget)) ?>
        <?= xg_headline(xg_text('MANAGE_BLOG')) ?>
        <div class="xg_module">
            <div class="xg_module_body">
                <ul class="page_tabs">
                    <li><a href="<?= xnhtmlentities($this->_buildUrl('blog', 'managePosts')) ?>"><?= xg_html('MY_POSTS') ?></a></li>
                    <li class="this"><span><?= xg_html('COMMENTS') ?></span></li>
                </ul>
                <?php if (! $this->comments) { ?>
                    <p><?= xg_html('YOU_DO_NOT_HAVE_COMMENTS') ?></p>
                <?php } else {
                    $button = static function ($action, $text, $options) {
                        return XG_ActionHelper::button(null, $text, $options + array('form' => 'xg_blog_comments', 'name' => 'comment_action', 'value' => $action, 'class' => 'button', 'needsChoice' => xg_text('PLEASE_SELECT_A_COMMENT')));
                    }; ?>
                    <form id="xg_blog_comments" method="post" action="<?= xnhtmlentities($this->_buildUrl('blog', 'manageCommentsSubmit', array('page' => $_GET['page'] ?? null))) ?>">
                        <table class="xg_table">
                            <thead>
                                <tr>
                                    <th width="28"><input type="checkbox" data-check-all aria-label="<?= xg_html('SELECT_ALL') ?>"></th>
                                    <th width="45%"><?= xg_html('COMMENT') ?></th>
                                    <th><?= xg_html('COMMENTER') ?></th>
                                    <th><?= xg_html('POST') ?></th>
                                    <th><?= xg_html('DATE') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($this->comments as $comment) {
                                    $author = $this->commentContributors[$comment->contributorName] ?? null;
                                    $post = $this->posts[$comment->my->attachedTo] ?? null;
                                    $text = Collective_Text::fromHtml($comment->description);
                                    $excerpt = Collective_Text::excerpt($text, 120); ?>
                                    <tr<?= $comment->my->approved == 'N' ? ' class="is-new"' : '' ?>>
                                        <td><input type="checkbox" name="id[]" value="<?= xnhtmlentities($comment->id) ?>" aria-label="<?= xnhtmlentities($excerpt) ?>"></td>
                                        <td>
                                            <?php if ($excerpt === $text) { ?>
                                                <?= xnhtmlentities($text) ?>
                                            <?php } else { ?>
                                                <details class="xg_fold"><summary><?= xnhtmlentities($excerpt) ?></summary><div class="xg_user_generated"><?= xg_nl2br(xg_resize_embeds($comment->description, 300)) ?></div></details>
                                            <?php } ?>
                                            <?php if ($comment->my->approved == 'N') { ?><br><span class="xg_count"><?= xg_html('AWAITING_APPROVAL') ?></span><?php } ?>
                                        </td>
                                        <td><?= $author ? xg_userlink($author) : '' ?></td>
                                        <td><?= $post ? '<a href="' . xnhtmlentities($this->_buildUrl('blog', 'show', array('id' => $post->id))) . '">' . xnhtmlentities(BlogPost::getTextTitle($post)) . '</a>' : xg_html('POST_HAS_BEEN_DELETED') ?></td>
                                        <td><?= xnhtmlentities(xg_date(xg_text('M_J_Y_G_IA'), $comment->createdDate)) ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                        <p class="buttongroup">
                            <?= $button('approve', xg_html('APPROVE'), array()) ?>
                            <?= $button('delete', xg_html('DELETE'), array('confirm' => xg_text('ARE_YOU_SURE_DELETE_COMMENTS'))) ?>
                        </p>
                    </form>
                    <?php XG_PaginationHelper::outputPagination($this->numComments, $this->pageSize);
                } ?>
            </div>
        </div>
    </div>
    <div class="xg_column xg_span-4 last-child">
        <?php xg_sidebar($this) ?>
    </div>
</div>
<?php xg_footer() ?>
