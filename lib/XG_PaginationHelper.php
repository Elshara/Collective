<?php

/**
 * Prints links to the pages of long lists.
 */
class XG_PaginationHelper {

    /**
     * Prints the links. The number of the current page is taken from the address.
     *
     * @param $totalCount integer  number of all items
     * @param $pageSize integer  number of items on one page
     * @param $classes string  additional style classes for the list
     * @param $url string  the address of the list, or null for that of the current page
     * @param $pageParamName string  name of the parameter for the number of the page; "page" by default
     * @param $listOnly boolean  whether to print only the li elements
     * @param $extraURLData string  added to the addresses, e.g., #comments
     */
    public static function outputPagination($totalCount, $pageSize, $classes = '', $url = null, $pageParamName = null, $listOnly = false, $extraURLData = '') {
        $pagination = self::computePagination($totalCount, $pageSize, $url, $pageParamName);
        self::outputPaginationProper($pagination['targetUrl'], $pagination['pageParamName'], $pagination['curPage'], $pagination['numPages'], $classes, $listOnly, $extraURLData);
    }

    /**
     * Computes the values for outputPaginationProper().
     *
     * @param $total integer  number of all items
     * @param $pageSize integer  number of items on one page
     * @param $url string  the address of the list, or null for that of the current page
     * @param $pageParamName string  name of the parameter for the number of the page; "page" by default
     * @return array  targetUrl, pageParamName, curPage, numPages
     */
    public static function computePagination($total, $pageSize, $url = null, $pageParamName = null) {
        $pageParamName = $pageParamName ?: 'page';
        $url = $url ?: XG_HttpHelper::currentUrl();
        parse_str((string) parse_url($url, PHP_URL_QUERY), $parameters);
        // The last three are only meant for the page that somebody has just seen
        $targetUrl = XG_HttpHelper::removeParameters($url, array($pageParamName, 'popDownMessage', 'commentId', 'saved'));
        return array('targetUrl' => $targetUrl, 'pageParamName' => $pageParamName, 'curPage' => self::number($parameters[$pageParamName] ?? 1), 'numPages' => (int) ceil($total / max(1, $pageSize)));
    }

    /**
     * Prints the links: to the first and last pages, and to those around the current one.
     *
     * @param $targetUrl string  the address of the list
     * @param $pageParamName string  name of the parameter for the number of the page
     * @param $curPage integer  number of the current page, starting at 1
     * @param $numPages integer  number of pages
     * @param $classes string  additional style classes for the list
     * @param $listOnly boolean  whether to print only the li elements
     * @param $extraURLData string  added to the addresses, e.g., #comments
     */
    public static function outputPaginationProper($targetUrl, $pageParamName, $curPage, $numPages, $classes = '', $listOnly = false, $extraURLData = '') {
        $numPages = (int) $numPages;
        if ($numPages < 2) { return; }
        $curPage = min(self::number($curPage), $numPages);
        $link = static function ($page, $text, $attributes = '') use ($targetUrl, $pageParamName, $extraURLData) {
            // The first page has only one address
            $url = XG_HttpHelper::addParameter($targetUrl, $pageParamName, $page > 1 ? $page : null) . $extraURLData;
            return '<li><a href="' . xnhtmlentities($url) . '"' . $attributes . '>' . $text . '</a></li>';
        };
        $html = $curPage > 1 ? $link($curPage - 1, '‹', ' rel="prev" title="' . xg_html('PREVIOUS') . '" aria-label="' . xg_html('PREVIOUS') . '"') : '';
        $previous = 0;
        foreach (self::pagesToShow($curPage, $numPages) as $page) {
            if ($page > $previous + 1) { $html .= '<li class="break"><span>…</span></li>'; }
            $previous = $page;
            $html .= $page === $curPage ? '<li class="this"><span aria-current="page">' . xg_number($page) . '</span></li>' : $link($page, xg_number($page));
        }
        if ($curPage < $numPages) { $html .= $link($curPage + 1, '›', ' rel="next" title="' . xg_html('NEXT') . '" aria-label="' . xg_html('NEXT') . '"'); }
        echo $listOnly ? $html : '<nav aria-label="' . xg_html('PAGES') . '"><ul class="' . trim("pagination $classes") . "\">$html</ul></nav>";
    }

    /**
     * Returns the numbers of the pages that get a link.
     *
     * @return array  integers in ascending order
     */
    public static function pagesToShow($curPage, $numPages) {
        // A gap of a single page takes as much room as its number
        $pages = array(1, 2, $numPages - 1, $numPages);
        for ($page = $curPage - 2; $page <= $curPage + 2; $page++) { $pages[] = $page; }
        if ($curPage <= 6) { $pages = array_merge($pages, range(1, 7)); }
        if ($curPage >= $numPages - 5) { $pages = array_merge($pages, range($numPages - 6, $numPages)); }
        $pages = array_unique(array_filter($pages, static function ($page) use ($numPages) { return $page >= 1 && $page <= $numPages; }));
        sort($pages);
        return $pages;
    }

    /**
     * Computes where a page starts in its list.
     *
     * @param $page integer  number of the page, starting at 1, e.g., from the address
     * @param $pageSize integer  number of items on one page
     * @return integer  number of the first item, starting at 0
     */
    public static function computeStart($page, $pageSize) {
        return (self::number($page) - 1) * $pageSize;
    }

    /** Returns a valid number for whatever stands in the address. */
    private static function number($page) {
        return is_scalar($page) ? max(1, min((int) $page, 1000000)) : 1;
    }
}
