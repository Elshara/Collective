<?php
XG_App::includeFileOnce('/lib/XG_ShareHelper.php');
XG_App::includeFileOnce('/lib/XG_EmbeddableHelper.php');
$showUrl = $this->_buildUrl('video', 'show', array('id' => $this->video->id));
$signedInUser = $this->_user->isLoggedIn() ? Video_UserHelper::load($this->_user) : null;
xg_header(W_Cache::current('W_Widget')->dir, $this->title, null, array('about' => $this->video, 'comments' => $this->comments, 'metaKeywords' => $this->video->my->topTags, 'metaDescription' => $this->video->description));
if (! is_null($this->commentFeedUrl)) {
    xg_autodiscovery_link($this->commentFeedUrl, xg_text('COMMENTS_TITLE', $this->video->title), 'atom');
}
XG_App::ningLoaderRequire('xg.video.index._shared'); ?>
<div id="xg_body">
    <div class="xg_column xg_span-16">
        <?php XG_PageHelper::subMenu(Video_HtmlHelper::subMenu($this->_widget)) ?>
        <div class="xg_module xg_module_with_dialog">
            <?php
            if (Video_VideoHelper::isAwaitingApproval($this->video)) { ?>
                <div class="xg_module_body notification">
                    <p><?= xg_html('VIDEO_IS_WAITING_FOR_APPROVAL', xnhtmlentities(XN_Application::load()->name)) ?></p>
                </div>
            <?php
            }
            $contributor = XG_Cache::profiles($this->video->contributorName);
            echo xg_headline($this->title, array(
                    'avatarUser' => $contributor,
                    'byline1Html' => xg_html('ADDED_BY_USER_ON_DATE_AT_TIME', xg_userlink($contributor), xg_date(xg_text('F_J_Y'), $this->video->createdDate), xg_date(xg_text('G_IA'), $this->video->createdDate)),
                    'byline2Html' => xg_message_and_friend_links($this->video->contributorName, $this->_buildUrl('video', 'listForContributor', array('screenName' => $this->video->contributorName)), xg_text('VIEW_VIDEOS')))) ?>
            <div class="xg_module_body xg_video_page">
                <div class="xg_video_player"><?= Video_VideoHelper::player($this->video) ?></div>
                <?php
                if ($this->video->description) { ?>
                    <div class="description"><?= xg_nl2br(xg_resize_embeds($this->video->description, 737)) ?></div>
                <?php
                } ?>
                <div class="edit_options">
                    <?php
                    if ($signedInUser) { ?>
                        <small class="left"><?= xg_html('RATE_COLON') ?>&nbsp;</small> <?= xg_rating_widget(Video_UserHelper::getRating($signedInUser, $this->video->id), $this->_buildUrl('rating', 'update', '?videoId=' . $this->video->id)) ?> <br/>
                    <?php
                    }
                    if (XG_SecurityHelper::userIsContributor($this->_user, $this->video)) { ?>
                        <a class="desc edit" href="<?= xnhtmlentities($this->_buildUrl('video', 'edit', '?id=' . $this->video->id)) ?>"><?= xg_html('EDIT_VIDEO') ?></a><br/>
                    <?php
                    }
                    if (XG_SecurityHelper::userIsAdminOrContributor($this->_user, $this->video)) {
                        echo '<div data-part="tags">' . XG_ActionHelper::tagForm($this->_buildUrl('video', 'tag', array('id' => $this->video->id)), $this->currentUserTagString, 'tags') . '</div>';
                        echo XG_ActionHelper::button($this->_buildUrl('bulk', 'remove', array('limit' => 20, 'id' => $this->video->id)), xg_html('DELETE_VIDEO'), array('class' => 'desc delete',
                                'confirm' => xg_text('ARE_YOU_SURE_DELETE_THIS_VIDEO', XG_FullNameHelper::fullName($this->video->contributorName)), 'back' => $this->_buildUrl('video', 'index'))); ?><br/>
                    <?php
                    } ?>
                </div>
                <p class="small">
                    <?= xg_html('RATING') ?>
                    <span data-part="rating"><?= xg_rating_image($this->video->my->ratingAverage) ?></span><br/>
                    <span data-part="tags"><?php if ($this->tags) { ?><?= xg_html('TAGS') ?> <?= xg_tag_links($this->tags, $this->_buildUrl('video', 'listTagged'), 5, true) ?><br/><?php } ?></span>
                    <?= xg_html('VIEWS') ?> <?= (int) $this->video->my->viewCount ?><br/>
                    <span data-part="favorite"><?php if ($this->video->my->favoritedCount) { ?><?= xg_html('FAVORITE_OF_N_PEOPLE', $this->video->my->favoritedCount) ?><br/><?php } ?></span>
                    <?php
                    $locationLinks = xg_location_links($this->video->my->lat, $this->video->my->lng, $this->video->my->locationInfo, $this->video->my->location, $this->_buildUrl('video', 'listForLocation', array('location' => $this->video->my->location)));
                    if ($locationLinks) { ?>
                        <?= xg_html('LOCATION_COLON') ?> <?= $locationLinks ?><br/>
                    <?php
                    } ?>
                </p>
                <div class="xg_actions">
                    <?php
                    if (Video_PrivacyHelper::canCurrentUserSeeShareLinks($this->video)) {
                        echo XG_ShareHelper::menu($showUrl, $this->title, array('id' => $this->video->id, 'image' => Video_VideoHelper::previewFrameUrl($this->video)));
                    }
                    if ($signedInUser) {
                        $isFavorite = Video_UserHelper::hasFavorite($signedInUser, $this->video->id); ?>
                        <span data-part="favorite"><?= XG_ActionHelper::button($this->_buildUrl('favorite', $isFavorite ? 'delete' : 'create', array('videoId' => $this->video->id)), xg_html($isFavorite ? 'REMOVE_FROM_FAVORITES' : 'ADD_TO_FAVORITES'),
                                array('class' => 'desc ' . ($isFavorite ? 'favorite-remove' : 'favorite-add'), 'back' => true, 'part' => 'favorite')) ?></span>
                    <?php
                    }
                    W_Cache::getWidget('main')->dispatch('promotion', 'link', array($this->video, 'video')); ?>
                </div>
                <?php
                if (Video_SecurityHelper::isEmbeddable($this->video) && Video_PrivacyHelper::canCurrentUserSeeShareLinks($this->video)) { echo XG_EmbeddableHelper::codeField(Video_VideoHelper::codeForOtherWebsites($this->video)); } ?>
            </div>
        </div>
        <?php
        if ($this->relatedVideos) { $this->renderPartial('fragment_related', 'video', array('videos' => $this->relatedVideos, 'title' => $this->relatedTitle)); }
        $commentData = array();
        foreach ($this->comments as $comment) {
            $commentData[] = array(
                    'comment' => $comment,
                    'canDelete' => Video_SecurityHelper::userCanDeleteComment($this->_user, $comment),
                    'deleteEndpoint' => $this->_buildUrl('comment', 'delete', array('xn_out' => 'json')),
                    'canApprove' => false,
                    'approveEndpoint' => null);
        }
        XG_CommentHelper::outputComments(array(
                'commentData' => $commentData,
                'numComments' => $this->numComments,
                'pageSize' => $this->pageSize,
                'attachedTo' => $this->video,
                'currentUserCanSeeAddCommentSection' => $signedInUser ? Video_SecurityHelper::passed(Video_SecurityHelper::checkCurrentUserCanComment($this->_user, $this->video)) : true,
                'commentsClosedText' => false,
                'createCommentEndpoint' => $this->_buildUrl('comment', 'create', array('videoId' => $this->video->id, 'json' => 'yes')),
                'showFollowLink' => false,
                'feedUrl' => null,
                'feedTitle' => null,
                'feedFormat' => null,
                'newestCommentsFirst' => false)); ?>
    </div>
    <div class="xg_column xg_span-4 last-child">
        <?php xg_sidebar($this); ?>
    </div>
</div>
<?php
xg_footer(); ?>
