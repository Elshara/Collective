<?php
$isVisible = $this->coverPhoto[0] && $this->coverPhoto[0]->my->approved != 'N';
if ($isVisible) { Photo_HtmlHelper::getImageUrlAndDimensions($this->coverPhoto[0], $coverPhotoUrl, $coverPhotoWidth, $coverPhotoHeight); }
xg_header(W_Cache::current('W_Widget')->dir, $this->album->title, NULL, array('about' => $this->album, 'metaDescription' => $this->album->description));
if (! XG_App::appIsPrivate()) { Photo_HtmlHelper::outputFeedAutoDiscoveryLink($this->_buildUrl('album','show', '?rss=yes&xn_auth=no&id=' . $this->album->id), $this->album->title); }
?><div id="xg_body">
    <div class="xg_column xg_span-16">
		<?php XG_PageHelper::subMenu(Photo_HtmlHelper::subMenu($this->_widget,'album')) ?>
        <?php
        XG_CommentHelper::outputStoppedFollowingNotification(xg_text('NO_LONGER_FOLLOWING_ALBUM'));
        if ($_GET['shareInvitesSent']) { ?>
            <div class="xg_module">
                <div class="xg_module_body success">
                    <p class="last-child"><?= xg_html($_GET['shareInvitesSent'] > 1 ? 'YOUR_MESSAGES_SENT' : 'YOUR_MESSAGE_SENT') ?></p>
                </div>
            </div>
        <?php
        } ?>
        <div class="xg_module xg_module_with_dialog">
			<?php
			$contributor = XG_Cache::profiles($this->album->contributorName);
			$date = xg_date(xg_text('F_J_Y'), $this->album->createdDate);
			$time = xg_date(xg_text('G_IA'), $this->album->createdDate);
			echo xg_headline($this->album->title, array(
					'avatarUser' => $contributor,
					'byline1Html' => xg_html('ADDED_BY_USER_ON_DATE_AT_TIME', xg_userlink($contributor), xnhtmlentities($date), xnhtmlentities($time)),
					'byline2Html' => xg_message_and_friend_links($this->album->contributorName, $this->_buildUrl('album', 'listForOwner', array('screenName' => $contributor->screenName)), xg_text('VIEW_ALBUMS')),
				));
			?>
            <div class="xg_module_body pad">
                <?php
                if (mb_strlen($this->album->description)) { ?>
                    <div class="xg_user_generated"><?= xg_nl2br(xg_resize_embeds($this->album->description, 700)) ?></div>
                <?php
                } ?>
                <div class="xg_actions">
                    <?php
                    if ($this->photos) { ?>
                        <a class="play desc" href="<?= xnhtmlentities(Photo_SlideshowHelper::url('album_' . $this->album->id, null, $_GET['sort'])) ?>"><?= xg_html('VIEW_SLIDESHOW') ?></a>
                    <?php
                    }
                    if (Photo_SecurityHelper::passed(Photo_SecurityHelper::checkCurrentUserCanEditAlbum($this->_user, $this->album))) { ?>
                        <a class="desc edit" href="<?= xnhtmlentities($this->_buildUrl('album', 'edit', array('id' => $this->album->id))) ?>"><?= xg_html('EDIT_ALBUM') ?></a>
                    <?php
                    }
                    if (Photo_SecurityHelper::passed(Photo_SecurityHelper::checkCurrentUserCanDeleteAlbum($this->_user, $this->album))) {
                        echo XG_ActionHelper::button($this->_buildUrl('album', 'delete', array('id' => $this->album->id, 'target' => $this->_buildUrl('album', 'listForOwner', array('screenName' => $this->album->contributorName)))),
                                xg_html('DELETE_ALBUM'), array('class' => 'desc delete', 'confirm' => xg_text('DELETE_THIS_ALBUM')));
                    }
                    if (Photo_PrivacyHelper::canCurrentUserSeeShareLinks($this->album)) {
                        echo XG_ShareHelper::menu($this->_buildUrl('album', 'show', array('id' => $this->album->id)), $this->album->title, array('id' => $this->album->id, 'image' => $isVisible ? $coverPhotoUrl : null));
                    }
                    W_Cache::getWidget('main')->dispatch('promotion', 'link', array($this->album, 'album')); ?>
                </div>
                <?php
                if (! $this->photos) { ?>
                    <p><?= xg_html('ALBUM_DOES_NOT_HAVE_PHOTOS') ?></p>
                <?php
                } ?>
                <ul class="xg_pictures xg_gallery">
                    <?php
                    foreach ($this->photos as $photo) {
                        Photo_HtmlHelper::getImageUrlAndDimensions($photo, $url, $width, $height); ?>
                        <li><a href="<?= xnhtmlentities($this->_buildUrl('photo', 'show', array('id' => $photo->id, 'context' => 'album', 'albumId' => $this->album->id))) ?>">
                            <img src="<?= xnhtmlentities(XG_HttpHelper::addParameters($url, array('width' => 480, 'crop' => '1:1'))) ?>" width="240" height="240" alt="<?= xnhtmlentities(Photo_HtmlHelper::alternativeText($photo)) ?>" loading="lazy"/>
                            <?php if (mb_strlen($photo->title)) { ?><span><?= xnhtmlentities($photo->title) ?></span><?php } ?></a></li>
                    <?php
                    } ?>
                </ul>
                <?php XG_PaginationHelper::outputPagination($this->numPhotos, $this->pageSize, 'easyclear'); ?>
            </div>
        </div>
        <?php
        XG_App::includeFileOnce('/lib/XG_CommentHelper.php');
        XG_CommentHelper::outputStandardComments(array(
                'attachedTo' => $this->album,
                'commentController' => 'albumcomment',
                'pageParamName' => 'commentPage')); ?>
    </div>
    <div class="xg_column xg_span-4 last-child">
        <?php xg_sidebar($this); ?>
    </div>
</div>
<?php
if (! isset($_GET['page'])) {
    /* TODO: Move this inline JavaScript into show.js [Jon Aquino 2008-02-20] */ ?>
    <span data-count-view="<?= xnhtmlentities($this->_buildUrl('album', 'registershown', array('id' => $this->album->id))) ?>"></span>
<?php
}
xg_footer(); ?>
