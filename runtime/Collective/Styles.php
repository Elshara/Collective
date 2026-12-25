<?php
/**
 * Keeps and delivers the style sheets that the owner and members make on the Appearance pages.
 *
 * They are kept in the database, so that the program needs no permission to write into its own folders
 * and a backup of the database includes them. Each new version has a new address, so browsers may keep
 * them for good.
 */
final class Collective_Styles {

    /** Returns the address of the network's style sheet: "theme" (made from the form) or "custom" (written by the owner). */
    public static function url(string $name): string {
        return '/xn/style/' . $name . '-' . (int) Collective_Settings::get("css.$name.version", 0) . '.css';
    }

    public static function get(string $name): ?string {
        return Collective_Settings::text("css.$name");
    }

    public static function set(string $name, ?string $css): void {
        Collective_Settings::setText("css.$name", $css);
        Collective_Settings::set("css.$name.version", (int) Collective_Settings::get("css.$name.version", 0) + 1);
    }

    /** Answers the request if it is for a style sheet. */
    public static function serve(string $path): bool {
        if (! preg_match('@^/xn/style/(theme|custom)-\d+\.css$@', $path, $match)) { return false; }
        $css = self::get($match[1]);
        if ($css === null && $match[1] === 'theme') {
            require_once NF_APP_BASE . '/widgets/index/lib/helpers/Index_AppearanceHelper.php';
            $css = Index_AppearanceHelper::getThemeCss();
        }
        header('Content-Type: text/css; charset=utf-8');
        header('X-Robots-Tag: noindex');
        header('Cache-Control: ' . ($css === null ? 'no-store' : 'public, max-age=31536000, immutable'));
        echo (string) $css;
        return true;
    }

    /**
     * Adds a parameter to the address of a file that is part of the program. It changes when the file does,
     * because web servers tell browsers to keep these files for a year.
     */
    public static function versioned(string $url): string {
        if (! preg_match('@^(?:https?://[^/]+)?(/xn_resources/[^?#]+)(\?[^#]*)?$@', $url, $match)) { return $url; }
        static $versions = array();
        $path = $match[1];
        if (! isset($versions[$path])) {
            $time = strpos($path, '..') === false ? @filemtime(NF_APP_BASE . rawurldecode($path)) : false;
            $versions[$path] = $time ? base_convert((string) $time, 10, 36) : COLLECTIVE_VERSION;
        }
        return $url . (isset($match[2]) && $match[2] !== '' ? '&' : '?') . 'v=' . $versions[$path];
    }
}
