<?php
/**
 * The blog posts of the current user, to edit and to delete them.
 *
 * @param $posts array  the BlogPost objects of this page, drafts first
 * @param $numPosts integer  number of all posts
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
                    <li class="this"><span><?= xg_html('MY_POSTS') ?></span></li>
                    <li><a href="<?= xnhtmlentities($this->_buildUrl('blog', 'manageComments')) ?>"><?= xg_html('COMMENTS') ?></a></li>
                </ul>
                <?php if (! $this->posts) { ?>
                    <p><?= xg_html('YOU_DO_NOT_HAVE_POSTS') ?></p>
                <?php } else { ?>
                    <form id="xg_blog_posts" method="post" action="<?= xnhtmlentities($this->_buildUrl('blog', 'managePosts', array('page' => $_GET['page'] ?? null))) ?>">
                        <table class="xg_table">
                            <thead>
                                <tr>
                                    <th width="28"><input type="checkbox" data-check-all aria-label="<?= xg_html('SELECT_ALL') ?>"></th>
                                    <th width="55%"><?= xg_html('POST_TITLE') ?></th>
                                    <th><?= xg_html('COMMENTS') ?></th>
                                    <th><?= xg_html('DATE') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($this->posts as $post) {
                                    $title = BlogPost::getTextTitle($post);
                                    $isPublished = $post->my->publishStatus == 'publish';
                                    $counts = Comment::getCounts($post);
                                    $numComments = (int) ($counts['commentCount'] ?? 0);
                                    $numNew = (int) ($counts['commentToApproveCount'] ?? 0); ?>
                                    <tr>
                                        <td><input type="checkbox" name="id[]" value="<?= xnhtmlentities($post->id) ?>" aria-label="<?= xnhtmlentities($title) ?>"></td>
                                        <td>
                                            <a href="<?= xnhtmlentities($this->_buildUrl('blog', $isPublished ? 'show' : 'edit', array('id' => $post->id))) ?>"><?= xnhtmlentities($title) ?></a>
                                            <?php if ($isPublished) { ?><br><small><a class="desc edit" href="<?= xnhtmlentities($this->_buildUrl('blog', 'edit', array('id' => $post->id))) ?>"><?= xg_html('EDIT') ?></a></small><?php } ?>
                                        </td>
                                        <td><?= $numComments ? xg_html('N_COMMENTS', $numComments) : xg_html('NO_COMMENTS') ?><?= $numNew ? ' <span class="xg_count">' . xg_html('N_NEW', $numNew) . '</span>' : '' ?></td>
                                        <td><?php
                                            $date = $post->my->publishTime ? xg_date(xg_text('M_J_Y_G_IA'), $post->my->publishTime) : '';
                                            if ($post->my->publishStatus == 'draft') { echo xg_html('DRAFT_PARENTHESES'); }
                                            elseif ($post->my->publishStatus == 'queued') { echo xg_html('SCHEDULED_TO_PUBLISH_ON', xnhtmlentities($date)); }
                                            else { echo xnhtmlentities($date); } ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                        <p class="buttongroup">
                            <?= XG_ActionHelper::button(null, xg_html('DELETE'), array('form' => 'xg_blog_posts', 'class' => 'button', 'needsChoice' => xg_text('PLEASE_SELECT_A_POST'), 'confirm' => xg_text('ARE_YOU_SURE_DELETE_POSTS'))) ?>
                        </p>
                    </form>
                    <?php XG_PaginationHelper::outputPagination($this->numPosts, $this->pageSize);
                } ?>
            </div>
        </div>
    </div>
    <div class="xg_column xg_span-4 last-child">
        <?php xg_sidebar($this) ?>
    </div>
</div>
<?php xg_footer() ?>
