<?php
/**	$Id: class.php 3530 2006-08-15 14:48:07Z andrew $
 *
 *	Common HTML functions.
 *
 **/
class XG_PageHelper {
    /**
     * Prints a search form, and menus to show the list in another order or in another way.
     *
     * @param $args array
     *         url: address of the page with the results. Its parameters are kept;
     *         buttonText: text of the button (plain text, optional);
     *         sortOptions: array of array(url, displayText (plain text), selected); optional;
     *         viewOptions: the same for other views (optional)
     */
    public static function searchBar($args) {
        $sortOptions = $args['sortOptions'] ?? null ?: array();
        foreach ($sortOptions as $name => $option) {
            if (is_string($name) && ($_GET['sort'] ?? null) === $name) { $sortOptions[$name]['selected'] = true; }
        }
        $button = ($args['buttonText'] ?? '') ?: xg_text('SEARCH');
        parse_str((string) parse_url($args['url'], PHP_URL_QUERY), $parameters);
        unset($parameters['q'], $parameters['page']); ?>
        <div class="xg_module module_searchbar">
            <div class="xg_module_body">
                <form role="search" action="<?= xnhtmlentities($args['url']) ?>">
                    <?php foreach ($parameters as $name => $value) {
                        if (is_string($value)) { ?><input type="hidden" name="<?= xnhtmlentities($name) ?>" value="<?= xnhtmlentities($value) ?>"><?php }
                    } ?>
                    <input name="q" type="search" class="textfield" value="<?= is_string($_GET['q'] ?? null) ? xnhtmlentities($_GET['q']) : '' ?>" aria-label="<?= xnhtmlentities($button) ?>">
                    <button type="submit" class="button"><?= xnhtmlentities($button) ?></button>
                </form>
                <?= self::optionMenu(xg_text('SORT_BY'), $sortOptions) ?>
                <?= self::optionMenu(xg_text('VIEW_COLON'), $args['viewOptions'] ?? null ?: array()) ?>
            </div>
        </div>
        <?php
    }

    /**
     * Returns a menu of links that show a list in another order or in another way. It works without scripts.
     *
     * @param $title string  plain text, e.g., "Sort by:". The chosen option is shown behind it.
     * @param $options array  array of array(url, displayText (plain text), selected)
     * @return string  HTML, or an empty text if there is nothing to choose
     */
    public static function optionMenu($title, $options) {
        if (count($options) < 2) { return ''; }
        $chosen = '';
        $html = '';
        foreach ($options as $option) {
            $isChosen = $chosen === '' && $option['selected'];
            if ($isChosen) { $chosen = $option['displayText']; }
            // Search engines need not read the same list in every order
            $html .= '<li><a href="' . xnhtmlentities($option['url']) . '" rel="nofollow"' . ($isChosen ? ' aria-current="true"' : '') . '>' . xnhtmlentities($option['displayText']) . '</a></li>';
        }
        return '<details class="xg_menu xg_options"><summary>' . xnhtmlentities($title) . ($chosen === '' ? '' : ' <strong>' . xnhtmlentities($chosen) . '</strong>') . "</summary><ul>$html</ul></details>";
    }

	/**
	 *  Prints sub menu (sub navigation) html. Every menu item is a hash:
	 *  	name	string	Item text
	 *  	url		string	Item URL
	 *  	add		bool	Is it an add content link?
	 *
	 *  @param	$menu	{key:{name,url,add}}	Sub menu
	 *  @param	$current	string	Current item
	 *  @return	void
	 */
	public static function subMenu($menu/*, $current = NULL -- disabled while we don't support it everywhere */) {
		$res = '';
		foreach($menu as $k=>$v) {
			$class = $v['add'] ? 'right' : '';
			$res .= '<li'  . ($class ? " class=\"$class\"" : '') . '><a href="'.qh($v['url']).'"'.($v['add'] ? ' class="desc add"' : '').'>'.qh($v['name']).'</a></li>';
		}
		echo $res ? '<ul class="navigation">' . $res . '</ul>' : '';
	}

	/**
	 *  Display HTML for displaying a list of objects.
	 *
	 *	@param	$objects	array	The objects to display
	 *  @param	$callback	callback	Callback that prints HTML for every object (w/o <LI>).
	 *  								Callback receives a hash with arguments as a first parameters. The hash contains all items from $args,
	 *  								"object", "i" and "column" keys.
	 *  @param	$args	hash	Extra args to pass to callback.
	 *	@param	$cssInfix	string	String to use for the middle part of the CSS classes, e.g., albums
	 *	@param 	$rowSize	integer	Number of objects per row
	 *
	 *	@param	$noPagination	bool	Disable pagination
	 *	@param	$numObjects	integer	The total number of objects
	 *	@param	$pageSize	integer	The number of objects per page
	 *	@param	$paginationUrl 	string	The pagination url to pass to XG_PaginationHelper, if any
	 *  @return	void
	 */
	public static function objectList($args) {
		echo '<div class="xg_list xg_list_'.$args['cssInfix'].' xg_list_'.$args['cssInfix'].'_main">';
		$cbArgs = (array)$args['args'];
		$cbArgs['column'] = 0;
		$cbArgs['i'] = 0;
		foreach(array_chunk((array) $args['objects'], $args['rowSize']) as $row) {
			$cbArgs['column'] = 0;
			echo '<ul>';
			foreach ($row as $object) {
				$cbArgs['object'] = $object;
				echo '<li>';
				call_user_func($args['callback'], $cbArgs);
				echo '</li>';
				$cbArgs['i']++;
				$cbArgs['column']++;
			}
			echo '</ul>';
		}
		echo '</div>';
		if (!$args['noPagination']) {
	        XG_App::includeFileOnce('/lib/XG_PaginationHelper.php');
			XG_PaginationHelper::outputPagination($args['numObjects'], $args['pageSize'], '', $args['paginationUrl']);
		}
	}


    /**
	 *  Displays featured objects.
	 *  Callback receives array_merge($args, array('object'=>$curObject)) as a first arg.
     *
	 *  @param	$titleHtml	string	Block title
	 *  @param	$cssInfix 	string	CSS suffix
	 *  @param	$objects	list	List of objects to display
	 *  @param	$viewAllUrl	string	URL for view all featured objects (if available)
	 *  @param	$callback	callback	Callback that prints HTML for every object (w/o <LI>)
	 *  								Callback receives a hash with arguments as a first parameters. The hash contains all items from $args,
	 *  								"object" and "i" keys.
	 *  @param	$args	hash	Extra args to pass to callback.
     *  @return	void
     */
	public static function featuredObjects($args) {
		if (!$args['objects']) {
			return;
		}
		$cbArgs = (array)$args['args'];
		$cbArgs['i'] = 0;
?>
<div class="xg_headline">
	<div class="tb">
		<h1><?=$args['titleHtml']?></h1>
	</div>
</div>
<div class="xg_module">
	<div class="xg_module_body">
		<div class="xg_list xg_list_<?= $args['cssInfix'] ?> xg_list_<?= $args['cssInfix'] ?>_feature">
			<ul>
			<?php foreach($args['objects'] as $o) {
				$cbArgs['object'] = $o;
				echo '<li>';
				call_user_func($args['callback'], $cbArgs);
				echo '</li>';
				$cbArgs['i']++;
			} ?>
			<?php?>
			</ul>
		</div>
	</div>
	<?php if ($args['viewAllUrl']) { ?>
		<div class="xg_module_foot">
			<p class="right"><a href="<?=qh($args['viewAllUrl'])?>"><?=xg_html('VIEW_ALL')?></a></p>
		</div>
	<?php }?>
</div>
<?php
    }

    /**
     * Shows a page that says why somebody may not see or do what they have asked for. People who are not signed in
     * are asked to do that first.
     *
     * @param $error array|string  title, subtitle and description, or just one text; none of them in HTML
     */
    public static function problem($error) {
        if (! XN_Profile::current()->isLoggedIn()) { return XG_App::showForbidden(); }
        if (http_response_code() === 200) { http_response_code(403); }
        $error = is_array($error) ? $error : array('title' => (string) $error);
        $title = (string) ($error['title'] ?? '') !== '' ? $error['title'] : xg_text('NOT_ALLOWED');
        xg_header(W_Cache::current('W_Widget')->dir, $title); ?>
        <div id="xg_body">
            <div class="xg_module account_card">
                <div class="xg_module_body pad">
                    <h1><?= xnhtmlentities($title) ?></h1>
                    <?php foreach (array('subtitle', 'description') as $part) { if ((string) ($error[$part] ?? '') !== '') { echo '<p>' . xnhtmlentities($error[$part]) . '</p>'; } } ?>
                    <p><a class="button" href="<?= xnhtmlentities(xg_absolute_url('/')) ?>"><?= xg_html('MAIN_PAGE') ?></a></p>
                </div>
            </div>
        </div>
        <?php xg_footer();
    }

}
