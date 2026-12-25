<?php
/** The form for titles, descriptions and more, after photos have been added. */
xg_header(W_Cache::current('W_Widget')->dir, $title = xg_text('EDIT_PHOTO'));
$count = xg_count($this->photos);
$skipUrl = $count == 1 ? $this->_buildUrl('photo', 'show', array('id' => $this->photos[0]->id)) : $this->_buildUrl('photo', 'listForContributor', array('screenName' => $this->_user->screenName));
?>
<div id="xg_body">
    <div class="xg_column xg_span-16">
        <?php XG_PageHelper::subMenu(Photo_HtmlHelper::subMenu($this->_widget)) ?>
        <?= xg_headline($title) ?>
        <form id="editMultiplePhotosForm" action="<?= xnhtmlentities($this->_buildUrl('photo', 'updateMultiple')) ?>" method="post">
            <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
            <?php $this->renderPartial('fragment_uploadErrors', 'photo', array('id' => 'editMultiplePhotosForm_notify', 'failedFiles' => $this->failedFiles, 'allHadErrors' => false)); ?>
            <p><?= xg_html($this->justUploaded ? 'ADD_TITLE_DESCRIPTION_AND_OTHER_TO_PHOTO_1' : 'ADD_TITLE_DESCRIPTION_AND_OTHER_TO_PHOTO_2') ?>
                <?php if ($this->justUploaded) { ?><?= xg_html('EVERYTHING_IS_OPTIONAL') ?> <a href="<?= xnhtmlentities($skipUrl) ?>"><?= xg_html('SKIP_THIS_STEP') ?></a><?php } ?></p>
            <?php
            foreach ($this->photos as $i => $photo) {
                $visibility = $photo->my->visibility ?: (Photo_UserHelper::get($this->user, 'defaultVisibility') ?: $this->_widget->config['defaultVisibility']);
                Photo_HtmlHelper::fitImageIntoThumb($photo, 280, 280, $imgUrl, $imgWidth, $imgHeight); ?>
                <fieldset class="xg_item">
                    <input name="photo<?= $i ?>-id" type="hidden" value="<?= $photo->id ?>">
                    <div class="xg_item_picture" data-part="photo-<?= $i ?>">
                        <img src="<?= xnhtmlentities($imgUrl) ?>" alt="<?= xnhtmlentities($photo->title) ?>">
                        <?= XG_ActionHelper::button($this->_buildUrl('photo', 'rotate', array('id' => $photo->id, 'save' => 1, 'target' => XG_HttpHelper::currentUrl())), xg_html('ROTATE_PHOTO'),
                                array('class' => 'desc rotate', 'part' => 'photo-' . $i)) ?>
                    </div>
                    <div class="xg_item_fields">
                        <p><label for="photo-<?= $i ?>-title"><?= xg_html('TITLE_NO_COLON') ?></label>
                            <input class="textfield" maxlength="200" name="photo<?= $i ?>-title" id="photo-<?= $i ?>-title" type="text" value="<?= xnhtmlentities($photo->title) ?>"></p>
                        <p><label for="photo-<?= $i ?>-description"><?= xg_html('DESCRIPTION') ?></label>
                            <textarea name="photo<?= $i ?>-description" rows="4" maxlength="4000" id="photo-<?= $i ?>-description"><?= xnhtmlentities($photo->description) ?></textarea></p>
                        <p><label for="photo-<?= $i ?>-tags"><?= xg_html('TAGS') ?></label>
                            <input class="textfield tags" name="photo<?= $i ?>-tags" id="photo-<?= $i ?>-tags" type="text" value="<?= xnhtmlentities($this->tags[$i]) ?>">
                            <small><?= xg_html('SEPARATE_TAGS_WITH_COMMAS') ?></small></p>
                        <p><label for="photo-<?= $i ?>-location"><?= xg_html('LOCATION') ?></label>
                            <input class="textfield" maxlength="<?= Photo::MAX_LOCATION_LENGTH ?>" name="photo<?= $i ?>-location" id="photo-<?= $i ?>-location" type="text" value="<?= xnhtmlentities($photo->my->location) ?>"></p>
                        <?php
                        xg_map_it_link(array(
                                'locationInputId' => "photo-$i-location",
                                'latitude' => array('name' => "photo$i-lat", 'id' => "photo-$i-latInput", 'value' => $photo->my->lat),
                                'longitude' => array('name' => "photo$i-lng", 'id' => "photo-$i-lngInput", 'value' => $photo->my->lng),
                                'zoomLevel' => array('name' => "photo$i-zoomLevel", 'id' => "photo-$i-zoomLevelInput", 'value' => $photo->my->locationInfo),
                                'locationType' => array('name' => "photo$i-locationType"))); ?>
                        <p><label for="photo-<?= $i ?>-visibility"><?= xg_html('WHO_CAN_VIEW_PHOTO') ?></label>
                            <select name="photo<?= $i ?>-visibility" id="photo-<?= $i ?>-visibility">
                                <?php foreach (array('all' => 'ANYONE', 'friends' => 'JUST_MY_FRIENDS', 'me' => 'JUST_ME') as $value => $text) { ?>
                                    <option value="<?= $value ?>"<?= $visibility == $value ? ' selected' : '' ?>><?= xg_html($text) ?></option>
                                <?php } ?>
                            </select></p>
                        <?php if ($i == 0 && $count > 1) { ?>
                            <p><button type="button" class="button" data-copy-item hidden><?= xg_html('APPLY_THIS_INFO_TO_PHOTOS') ?></button></p>
                        <?php } ?>
                    </div>
                </fieldset>
            <?php } ?>
            <p class="buttongroup">
                <input type="submit" class="button button-primary" value="<?= xg_html('SAVE') ?>">
                <a href="<?= xnhtmlentities($skipUrl) ?>" class="button"><?= xg_html('CANCEL') ?></a>
            </p>
        </form>
    </div>
    <div class="xg_column xg_span-4 xg_last">
        <?php xg_sidebar($this); ?>
    </div>
</div>
<?php xg_footer(); ?>
