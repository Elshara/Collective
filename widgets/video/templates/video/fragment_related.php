<div class="xg_module xg_related">
    <div class="xg_module_head"><h2><?= $title ?></h2></div>
    <div class="xg_module_body">
        <ul class="videothumbs">
            <?php
            foreach ($videos as $video) { ?>
                <li>
                    <?php $this->renderPartial('fragment_thumbnailProper', 'video', array('video' => $video, 'thumbWidth' => 180)); ?>
                    <a href="<?= xnhtmlentities($this->_buildUrl('video', 'show', array('id' => $video->id))) ?>"><?= xnhtmlentities(xg_excerpt($video->title, 60)) ?></a>
                </li>
            <?php
            } ?>
        </ul>
    </div>
</div>
