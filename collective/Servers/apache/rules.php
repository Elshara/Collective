<?php
namespace Collective;

/**
 * Returns the rules for Apache and LiteSpeed. They stand in the file ".htaccess", which comes with the program.
 *
 *     str_contains(file_get_contents(NF_APP_BASE . '/.htaccess'), Servers::get('apache')->rules())  →  true
 *     str_contains(file_get_contents(NF_APP_BASE . '/.htaccess'), Servers::get('litespeed')->rules())  →  true
 */
return function (): string {
    $private = implode('|', Server::privateFolders());
    return <<<RULES
        # BEGIN Collective
        # The network writes what is between these two lines. Rules of your own belong above or below.
        # It must be in the root of a domain or subdomain. For other web servers, see docs/DEPLOY.md.

        <IfModule mod_rewrite.c>
        RewriteEngine On

        # Another website whose folder lies inside of this one goes by its own rules, not by these
        RewriteCond $0::%{REQUEST_URI} ^.+/(.*)::/\\1$
        RewriteRule ^.*$ - [L]

        # Programs send their key with this header, which Apache would keep to itself
        RewriteCond %{HTTP:Authorization} .
        RewriteRule ^ - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

        # Only these three files may be executed, and nobody may read source code, settings or hidden files.
        # Everything that is not a public file is answered by index.php, which shows the "not found" page if need be.
        RewriteRule ^(?:index|install|cron)\.php$ - [L]
        RewriteRule ^collective/[0-9a-f]{8}/((?:Look|Scripts)/[\w/-]+\.(?:css|js|svg|png|woff2))$ collective/$1 [L]
        RewriteCond %{REQUEST_FILENAME} -f
        RewriteRule ^\.well-known/ - [L]
        RewriteRule (?:^|/)\. index.php [L]
        RewriteRule \.(?:php\d?|phtml|phar|inc|cgi|pl|py|sh|sql|sqlite|log|ini|lock|md)(?:$|/) index.php [L,NC]
        RewriteRule ^(?:$private)(?:/|$) index.php [L,NC]

        # A picture in another size is made on request
        RewriteCond %{QUERY_STRING} (?:^|&)(?:width|height|size|crop)=
        RewriteRule ^files/ index.php [L]

        RewriteCond %{REQUEST_FILENAME} -f
        RewriteRule ^ - [L]
        RewriteRule ^ index.php [L]
        </IfModule>

        <IfModule mod_mime.c>
        AddType image/webp .webp
        AddType image/avif .avif
        AddType image/svg+xml .svg
        AddType font/woff2 .woff2
        AddType text/javascript .js
        AddType application/manifest+json .webmanifest
        AddType video/mp4 .mp4 .m4v
        AddType video/webm .webm
        AddType audio/mpeg .mp3
        AddType audio/mp4 .m4a
        AddCharset utf-8 .css .js .json .svg .xml .txt .webmanifest
        </IfModule>

        # Addresses of scripts and styles change with every version, those of uploads never have other contents
        <IfModule mod_headers.c>
        <FilesMatch "\.(?:css|js|png|jpe?g|gif|webp|avif|svg|ico|woff2?|mp4|m4v|webm|ogv|mov|mp3|m4a|ogg|oga|opus|wav)$">
        Header set Cache-Control "public, max-age=31536000"
        Header set X-Content-Type-Options "nosniff"
        </FilesMatch>
        </IfModule>

        <IfModule mod_deflate.c>
        AddOutputFilterByType DEFLATE text/html text/plain text/css text/xml text/javascript application/javascript application/json application/xml application/rss+xml application/atom+xml application/manifest+json image/svg+xml
        </IfModule>
        # END Collective
        RULES;
};
