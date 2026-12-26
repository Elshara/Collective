<?php
namespace Collective;

/**
 * Returns the rules for nginx. The part that hands files to PHP is there already on most servers.
 *
 *     $rules = Servers::get('nginx')->rules();
 *     [str_contains($rules, '(?:private|'), str_contains($rules, 'location @network')]  →  [true, true]
 *
 * test/servers.php tries them, like those of all other web servers.
 */
return function (): string {
    $private = implode('|', Server::privateFolders());
    return <<<RULES
        index index.php;
        client_max_body_size 64m;

        # Styles and scripts: their addresses change with every version
        location ~ ^/collective/[0-9a-f]+/(?<file>(?:Look|Scripts)/[\w/-]+\.(?:css|js|svg|png|woff2))$ { expires 1y; try_files /collective/\$file @network; }

        # Nobody may read source code, settings or hidden files, and only three files may be executed
        location ~* ^/(?:$private)(?:/|$) { rewrite ^ /index.php last; }
        location ~ ^/\.well-known/ { try_files \$uri @network; }
        location ~ /\. { rewrite ^ /index.php last; }
        location ~ ^/(?:index|install|cron)\.php$ {
            include fastcgi_params;
            fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
            fastcgi_pass unix:/run/php/php-fpm.sock; # as in the present configuration of your server
        }
        location ~* \.(?:php\d?|phtml|phar|inc|cgi|pl|py|sh|sql|sqlite|log|ini|lock|md)(?:$|/) { rewrite ^ /index.php last; }

        # A picture in another size is made on request
        location ~ ^/files/ {
            if (\$args ~ "(?:^|&)(?:width|height|size|crop)=") { rewrite ^ /index.php last; }
            expires 1y;
            add_header X-Content-Type-Options nosniff;
            try_files \$uri @network;
        }

        location / { try_files \$uri @network; }
        location @network { rewrite ^ /index.php last; }
        RULES;
};
