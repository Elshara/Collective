<div class="account_foot">
    <h2><?= xg_html('ABOUT_X', xnhtmlentities(XN_Application::load()->name)) ?></h2>
    <?php
    if (XG_MetatagHelper::appDescription()) { ?>
        <p class="description"><?= xnhtmlentities(XG_MetatagHelper::appDescription()) ?></p>
    <?php
    }
    if (is_array($this->profilesToDisplay) && xg_count($this->profilesToDisplay)) { ?>
        <div class="thumbs">
            <?php
            foreach ($this->profilesToDisplay as $profileToDisplay) { ?>
                <img class="photo" src="<?= xnhtmlentities(XG_UserHelper::getThumbnailUrl($profileToDisplay, 40, 40)) ?>" height="40" width="40" alt="" />
            <?php
            } ?>
        </div>
    <?php
    } ?>
</div>
