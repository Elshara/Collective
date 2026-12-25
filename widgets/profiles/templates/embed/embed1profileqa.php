<?php $settingsUrl = xnhtmlentities($this->_buildUrl('settings', 'editProfileInfo')); ?>
<div class="xg_module module_about_user">
    <div class="xg_module_head">
        <h2><?= xg_html('PROFILE_INFORMATION') ?></h2>
        <?php if ($this->isOwn) { ?><p class="edit"><a class="button" href="<?= $settingsUrl ?>"><?= xg_html('EDIT') ?></a></p><?php } ?>
    </div>
    <?php if ($this->answers) { ?>
        <div class="xg_module_body">
            <?php foreach ($this->answers as $answer) { ?>
                <dl>
                    <dt<?= $answer['private'] ? ' class="private" title="' . xg_html('PRIVATE_QUESTION') . '"' : '' ?>><?= $answer['question'] ?></dt>
                    <dd><?= xg_nl2br(xg_resize_embeds(xg_shorten_linkText($answer['answer']), $this->maxEmbedWidth)) ?></dd>
                </dl>
            <?php } ?>
        </div>
    <?php } else { ?>
        <div class="xg_module_foot"><ul><li class="left"><a class="desc add" href="<?= $settingsUrl ?>"><?= xg_html('ADD_PROFILE_INFORMATION') ?></a></li></ul></div>
    <?php } ?>
</div>
