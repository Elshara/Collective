<?php

/**
 * The lists of photos, videos and groups that wait for approval by an administrator.
 */
class XG_ModerationHelper {

    /** How many things an action deals with before it is called again. */
    const LIMIT = 20;

    /**
     * Outputs a list with buttons for approving and deleting.
     *
     * @param $widget W_BaseWidget  the widget that the things belong to
     * @param $type string  PHOTOS, VIDEOS or GROUPS, as in the names of the texts
     * @param $args array
     *         items: array of arrays with the keys object, url, imageUrl
     *         total: number of things on all pages
     *         pageSize: number of things on one page
     *         listUrl: address of the list
     *         approveUrl: address of the action that approves or deletes one of them
     *         newestUrl: address of the page with the latest ones
     */
    public static function outputList($widget, $type, $args) {
        if (! $args['items']) { ?>
            <div class="xg_module">
                <div class="xg_module_body">
                    <h3><big><?= xg_html('YOU_HAVE_FINISHED_MODERATING') ?></big></h3>
                    <p><?= xg_html("NO_{$type}_AWAITING_APPROVAL", 'href="' . xnhtmlentities($args['newestUrl']) . '"') ?></p>
                </div>
            </div>
            <?php
            return;
        }
        $deleteAction = 'removeUnapproved' . ucfirst(mb_strtolower($type));
        // If the last thing on the last page is dealt with, that page no longer exists
        $page = max(1, (int) ($_GET['page'] ?? 1) - (count($args['items']) === 1 ? 1 : 0));
        $back = XG_HttpHelper::addParameter($args['listUrl'], 'page', $page > 1 ? $page : null); ?>
        <div class="xg_module">
            <div class="xg_module_body approve">
                <?php if (XG_SecurityHelper::userIsOwner()) {
                    $isModerated = $type === 'GROUPS' ? XG_App::groupsAreModerated() : XG_App::contentIsModerated(); ?>
                    <p><?= xg_html(($isModerated ? 'YOUR_SITE_REQUIRES_YOU' : 'YOUR_SITE_ALLOWS_USERS') . ($type === 'GROUPS' ? '_GROUPS' : ''), 'href="' . xnhtmlentities(W_Cache::getWidget('main')->buildUrl('privacy', 'edit')) . '"') ?></p>
                <?php } ?>
                <p class="buttongroup">
                    <?= XG_ActionHelper::button($widget->buildUrl('bulk', 'approveAll', array('limit' => self::LIMIT)), xg_html('APPROVE_ALL'), array('class' => 'button button-primary', 'confirm' => xg_text("ARE_YOU_SURE_APPROVE_ALL_$type"), 'back' => $args['listUrl'])) ?>
                    <?= XG_ActionHelper::button($widget->buildUrl('bulk', $deleteAction, array('limit' => self::LIMIT)), xg_html('DELETE_ALL'), array('class' => 'button', 'confirm' => xg_text("ARE_YOU_SURE_DELETE_ALL_$type"), 'back' => $args['listUrl'])) ?>
                </p>
                <?php
                $numbers = array_count_values(array_map(static function ($item) { return $item['object']->contributorName; }, $args['items']));
                foreach ($args['items'] as $item) { self::outputItem($widget, $type, $item, $args, $deleteAction, $back, $numbers[$item['object']->contributorName] > 1 || $args['total'] > count($args['items'])); }
                XG_App::includeFileOnce('/lib/XG_PaginationHelper.php');
                XG_PaginationHelper::outputPagination($args['total'], $args['pageSize']); ?>
            </div>
        </div>
    <?php
    }

    private static function outputItem($widget, $type, $item, $args, $deleteAction, $back, $mayHaveOthers) {
        $object = $item['object'];
        $name = xg_username($object->contributorName);
        $description = Collective_Text::excerpt(Collective_Text::fromHtml((string) $object->description), 300);
        $url = XG_HttpHelper::addParameter($args['approveUrl'], 'id', $object->id); ?>
        <div class="approval_row easyclear">
            <div class="approval_buttons">
                <?= XG_ActionHelper::button($url, xg_html('APPROVE'), array('class' => 'button button-primary', 'name' => 'approved', 'value' => 'Y', 'back' => $back)) ?>
                <?= XG_ActionHelper::button($url, xg_html('DELETE'), array('class' => 'button', 'name' => 'approved', 'value' => 'N', 'back' => $back)) ?>
                <?php if ($mayHaveOthers) { ?>
                    <details>
                        <summary><small><?= xg_html("APPLY_TO_{$type}_ADDED_BY", xnhtmlentities($name)) ?></small></summary>
                        <?= XG_ActionHelper::button($widget->buildUrl('bulk', 'approveByUser', array('limit' => self::LIMIT, 'user' => $object->contributorName)), xg_html('APPROVE_ALL'), array('class' => 'button', 'back' => $args['listUrl'])) ?>
                        <?= XG_ActionHelper::button($widget->buildUrl('bulk', $deleteAction, array('limit' => self::LIMIT, 'user' => $object->contributorName)), xg_html('DELETE_ALL'), array('class' => 'button', 'back' => $args['listUrl'])) ?>
                    </details>
                <?php } ?>
            </div>
            <dl class="approval_item">
                <dt>
                    <a href="<?= xnhtmlentities($item['url']) ?>">
                        <?php if ($item['imageUrl']) { ?><img class="left" alt="" src="<?= xnhtmlentities($item['imageUrl']) ?>" loading="lazy"><?php } ?>
                        <?= (string) $object->title !== '' ? xnhtmlentities($object->title) : '<em>' . xg_html('NO_TITLE') . '</em>' ?>
                    </a>
                </dt>
                <dd><?= xg_html('ADDED_BY_STRONG_X', '<a href="' . xnhtmlentities(User::quickProfileUrl($object->contributorName)) . '">' . xnhtmlentities($name) . '</a>') ?></dd>
                <dd><?= $description !== '' ? xnhtmlentities($description) : '<em>' . xg_html('NO_DESCRIPTION') . '</em>' ?></dd>
            </dl>
        </div>
    <?php
    }
}
