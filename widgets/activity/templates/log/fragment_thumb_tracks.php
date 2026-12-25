<?php
/**
 * Songs in the activity feed.
 *
 * @param $tracks array  Track objects
 */ ?>
<div class="thumbs">
    <?php
    foreach ($tracks as $track) {
        $label = trim(xnhtmlentities($track->my->artist) . ($track->my->artist && $track->my->trackTitle ? ' &mdash; ' : '') . xnhtmlentities($track->my->trackTitle));
        if ($track->my->enableProfileUsage) {
            echo XG_PlayerHelper::playButton($track) . ' ' . $label;
        } else { // A song that may be played only on the page of the member who has added it ?>
            <a href="<?= xnhtmlentities(xg_origin() . User::quickProfileUrl($track->contributorName)) ?>"><?= $label ?></a>
        <?php
        } ?>
        <br>
    <?php
    } ?>
</div>
