<?php
/**
 * A badge or player with its preview, its options and its code.
 *
 * @param $card array  title - plain text; textHtml - explanation; url - page to show in the frame; linkUrl, linkHtml - link below the frame;
 *         width, height - in CSS pixels, or sizes - array of arrays with label, width, height;
 *         sources - what can be shown: label => parameters for the address (optional); hasCustomText (optional)
 */
static $number = 0;
$id = 'xg_embed_' . ++$number;
$sizes = isset($card['sizes']) ? $card['sizes'] : array(array('width' => $card['width'], 'height' => $card['height']));
$size = count($sizes) > 1 ? $sizes[1] : $sizes[0];
$source = empty($card['sources']) ? array() : reset($card['sources']);
$url = $source ? XG_HttpHelper::addParameters($card['url'], $source) : $card['url'];
$title = XN_Application::load()->name . ': ' . $card['title'];
?>
<section class="xg_embed_card" aria-labelledby="<?= $id ?>">
    <h4 id="<?= $id ?>"><?= xnhtmlentities($card['title']) ?></h4>
    <div class="xg_embed_preview"><?= XG_EmbeddableHelper::frame($url, $title, $size['width'], $size['height']) ?></div>
    <p><?= $card['textHtml'] ?></p>
    <?php
    if (! empty($card['hasCustomText'])) { ?>
        <p><label for="<?= $id ?>_text"><?= xg_html('CUSTOM_TEXT') ?></label>
        <input type="text" class="textfield" id="<?= $id ?>_text" data-parameter="customText" maxlength="100" value="<?= xg_html('IM_A_MEMBER_OF') ?>"></p>
    <?php
    }
    if (! empty($card['sources'])) { ?>
        <p><label for="<?= $id ?>_source"><?= xg_html('SOURCE') ?></label>
        <select id="<?= $id ?>_source" data-parameters>
            <?php foreach ($card['sources'] as $label => $parameters) { ?><option value="<?= xnhtmlentities(http_build_query($parameters)) ?>"><?= xnhtmlentities($label) ?></option><?php } ?>
        </select></p>
    <?php
    }
    if (count($sizes) > 1) { ?>
        <p><label for="<?= $id ?>_size"><?= xg_html('SIZE') ?></label>
        <select id="<?= $id ?>_size" data-size>
            <?php foreach ($sizes as $option) { ?><option value="<?= $option['width'] ?>x<?= $option['height'] ?>"<?= $option === $size ? ' selected' : '' ?>><?= xnhtmlentities($option['label']) ?></option><?php } ?>
        </select></p>
    <?php
    } ?>
    <p><?= xg_html('HTML_EMBED_CODE') ?></p>
    <?= XG_EmbeddableHelper::codeField(XG_EmbeddableHelper::code($url, $title, $size['width'], $size['height'], $card['linkUrl'], $card['linkHtml']), true) ?>
</section>
