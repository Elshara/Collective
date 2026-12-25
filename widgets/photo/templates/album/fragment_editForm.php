<?php
/**
 * The form for making or changing an album. It works without scripts, too: the buttons for other photos and for
 * the order show the same form again.
 *
 * @see Photo_AlbumController::prepareForm()
 */
$id = $this->album ? $this->album->id : null;
$picture = function ($photo) {
    Photo_HtmlHelper::getImageUrlAndDimensions($photo, $url, $width, $height);
    return '<img src="' . xnhtmlentities(XG_HttpHelper::addParameters($url, array('width' => 240, 'crop' => '1:1'))) . '" alt="" width="120" height="120" loading="lazy" draggable="false"/>';
};
$sourceButton = function ($source, $page, $labelHtml, $isPressed = false) { ?>
    <button type="submit" class="button" name="from" value="<?= $source ?>:<?= $page ?>" data-update="album_photos" formnovalidate<?= $isPressed ? ' aria-pressed="true"' : '' ?>><?= $labelHtml ?></button>
<?php
};
$this->renderPartial('fragment_photosRemovedMessage', 'album', array('numPhotos' => $this->removedPhotoCount, 'editForm' => true)); ?>
<form id="xg_album_form" class="xg_module" method="post" action="<?= xnhtmlentities($this->_buildUrl('album', 'saveAlbum', $id ? array('id' => $id) : array())) ?>">
    <div class="xg_module_body pad">
        <button type="submit" class="xg_default_button" tabindex="-1" aria-hidden="true"><?= xg_html('SAVE') ?></button>
        <?php
        if ($this->errors) { ?>
            <div class="errordesc" role="alert"><p class="last-child"><?= implode('<br/>', $this->errors) ?></p></div>
        <?php
        } ?>
        <p><label for="album_title"><?= xg_html('ALBUM_TITLE') ?></label><br/>
            <input type="text" class="textfield wide" id="album_title" name="title" value="<?= xnhtmlentities($this->values['title']) ?>" maxlength="200" required/></p>
        <p><label for="album_description"><?= xg_html('DESCRIPTION') ?></label><br/>
            <textarea class="wide" id="album_description" name="description" rows="4" cols="60"<?= XG_EditorHelper::attributes(array('maxLength' => 4000)) ?>><?= xnhtmlentities($this->values['description']) ?></textarea></p>
        <div data-part="album_photos">
            <input type="hidden" name="source" value="<?= $this->source ?>:<?= $this->page ?>"/>
            <h3><?= xg_html('YOUR_ALBUM') ?> <span class="xg_lightfont">(<?= xg_number(count($this->albumPhotos)) ?>)</span></h3>
            <?php
            if (! $this->albumPhotos) { ?>
                <p class="xg_lightfont"><?= xg_html('CHOOSE_PHOTOS_FOR_ALBUM_BELOW') ?></p>
            <?php
            } ?>
            <ul class="xg_pictures" data-sortable="photos">
                <?php
                foreach ($this->albumPhotos as $photo) { ?>
                    <li>
                        <label title="<?= xnhtmlentities($photo->title) ?>"><?= $picture($photo) ?>
                            <input type="checkbox" name="photos[]" value="<?= $photo->id ?>" checked aria-label="<?= xnhtmlentities($photo->title) ?>"/></label>
                        <label class="xg_check"><input type="radio" name="cover" value="<?= $photo->id ?>"<?= $photo->id === $this->values['cover'] ? ' checked' : '' ?>/> <?= xg_html('ALBUM_COVER') ?></label>
                        <span class="xg_row_buttons">
                            <button type="submit" name="move" value="<?= $photo->id ?>:-1" data-move="-1" formnovalidate title="<?= xg_html('MOVE_FORWARD') ?>"><?= xg_icon('left') ?></button>
                            <button type="submit" name="move" value="<?= $photo->id ?>:1" data-move="1" formnovalidate title="<?= xg_html('MOVE_BACK') ?>"><?= xg_icon('right') ?></button>
                        </span>
                    </li>
                <?php
                } ?>
            </ul>
            <h3><?= xg_html('CHOOSE_PHOTOS') ?></h3>
            <p class="xg_actions">
                <?php
                $sourceButton('my', 1, xg_html('MY_PHOTOS'), $this->source === 'my');
                $sourceButton('all', 1, xg_html('EVERYONES_PHOTOS'), $this->source === 'all'); ?>
            </p>
            <?php
            if ($this->choice) { ?>
                <ul class="xg_pictures">
                    <?php
                    foreach ($this->choice as $photo) { ?>
                        <li><label title="<?= xnhtmlentities($photo->title) ?>"><?= $picture($photo) ?>
                            <input type="checkbox" name="photos[]" value="<?= $photo->id ?>" aria-label="<?= xnhtmlentities($photo->title) ?>"/></label></li>
                    <?php
                    } ?>
                </ul>
            <?php
            } else { ?>
                <p><?= xg_html('NO_MORE_PHOTOS_HERE') ?>
                    <?php if ($this->source === 'my') { ?><a class="desc add" href="<?= xnhtmlentities($this->_buildUrl('photo', XG_MediaUploaderHelper::action())) ?>"><?= xg_html('ADD_PHOTOS') ?></a><?php } ?></p>
            <?php
            }
            if ($this->pages > 1) { ?>
                <p class="xg_actions">
                    <?php
                    if ($this->page > 1) { $sourceButton($this->source, min($this->pages, $this->page - 1), '&#171; ' . xg_html('MORE_RECENT_PHOTOS')); }
                    if ($this->page < $this->pages) { $sourceButton($this->source, $this->page + 1, xg_html('OLDER_PHOTOS') . ' &#187;'); } ?>
                </p>
            <?php
            } ?>
        </div>
        <p class="buttongroup">
            <button type="submit" class="button button-primary"><?= xg_html('SAVE') ?></button>
            <a class="button" href="<?= xnhtmlentities($id ? $this->_buildUrl('album', 'show', array('id' => $id)) : $this->_buildUrl('album', 'listForOwner', array('screenName' => $this->_user->screenName))) ?>"><?= xg_html('CANCEL') ?></a>
        </p>
    </div>
</form>
