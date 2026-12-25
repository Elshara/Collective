<?php
/**
 * The footer of the Photos module.
 *
 * @param $embed XG_Embed containing the state of the Photos module
 * @param $viewAllUrl string  URL for the View All link
 * @param $addPhotosUrl string URL for Add Photos link or null to hide the link.
 */ ?>
    <div class="xg_module_foot">
        <ul>
            <?php if ($addPhotosUrl) { ?>
                <li class="left"><a href="<?= xnhtmlentities($addPhotosUrl) ?>" class="desc add"><?= xg_html('ADD_PHOTOS') ?></a></li>
            <?php } ?>
            <?php if ($viewAllUrl) { ?>
                <li class="right"><a href="<?= xnhtmlentities($viewAllUrl) ?>"><?= xg_html('VIEW_ALL') ?></a></li>
            <?php } ?>
        </ul>
    </div>
