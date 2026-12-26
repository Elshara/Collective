<?php
namespace Collective;

/**
 * Returns the rules for lighttpd.
 *
 *     $rules = Servers::get('lighttpd')->rules();
 *     [str_contains($rules, '(?:private|'), str_contains($rules, 'url.rewrite-if-not-file')]  →  [true, true]
 */
return function (): string {
    $private = implode('|', Server::privateFolders());
    return <<<RULES
        server.modules += ("mod_rewrite", "mod_setenv", "mod_deflate", "mod_fastcgi")
        index-file.names = ()
        dir-listing.activate = "disable"

        url.rewrite-once = (
            # Only these three files may be executed
            "^/(?:index|install|cron)\.php(?:$|\?)" => "$0",
            # Styles and scripts: their addresses change with every version
            "^/collective/[0-9a-f]{8}/((?:Look|Scripts)/[\w/-]+\.(?:css|js|svg|png|woff2))(?:$|\?)" => "/collective/$1",
            # Nobody may read source code, settings or hidden files
            "(?i)^/+(?:$private)(?:[/?]|$)" => "/index.php\${qsa}",
            "^[^?]*/\.(?!well-known/)" => "/index.php\${qsa}",
            "(?i)^[^?]*\.(?:php\d?|phtml|phar|inc|cgi|pl|py|sh|sql|sqlite|log|ini|lock|md)(?:[/?]|$)" => "/index.php\${qsa}",
            # A picture in another size is made on request
            "^/files/[^?]*\?(?:.*&)?(?:width|height|size|crop)=" => "/index.php\${qsa}"
        )
        url.rewrite-if-not-file = ("" => "/index.php\${qsa}")

        \$HTTP["url"] =~ "^/(?:collective|files)/" {
            setenv.set-response-header = ("Cache-Control" => "public, max-age=31536000", "X-Content-Type-Options" => "nosniff")
        }
        deflate.mimetypes = ("text/", "application/json", "application/xml", "image/svg+xml")
        deflate.allowed-encodings = ("gzip")

        fastcgi.server = (".php" => (("socket" => "/run/php/php-fpm.sock", "broken-scriptfilename" => "enable")))
        RULES;
};
