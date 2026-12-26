<?php
namespace Collective;

/**
 * Returns the rules for Caddy. They belong into the part of the Caddyfile that begins with the address of the network, below
 * the line with "root".
 *
 *     $rules = Servers::get('caddy')->rules();
 *     [str_contains($rules, '(?:private|'), str_contains($rules, 'transport fastcgi')]  →  [true, true]
 */
return function (): string {
    $private = implode('|', Server::privateFolders());
    return <<<RULES
        encode gzip zstd
        route {
            # Styles and scripts: their addresses change with every version
            @look path_regexp look ^/collective/[0-9a-f]{8}/((?:Look|Scripts)/[\w/-]+\.(?:css|js|svg|png|woff2))$
            handle @look {
                rewrite * /collective/{re.look.1}
                header Cache-Control "public, max-age=31536000"
                file_server
            }

            # What everybody may see. Nobody may read source code, settings or hidden files
            @known {
                path /.well-known/*
                file
            }
            handle @known {
                file_server
            }
            @public {
                file
                not path_regexp (?i)^/+(?:$private)(?:/|$)
                not path_regexp /\.
                not path_regexp (?i)\.(?:php\d?|phtml|phar|inc|cgi|pl|py|sh|sql|sqlite|log|ini|lock|md)(?:$|/)
                not expression {query}.matches("(^|&)(width|height|size|crop)=")
            }
            handle @public {
                header Cache-Control "public, max-age=31536000"
                header X-Content-Type-Options nosniff
                file_server
            }

            # Everything else is answered by the network, and only three files may be executed
            @other not path /index.php /install.php /cron.php
            rewrite @other /index.php
            reverse_proxy unix//run/php/php-fpm.sock {
                transport fastcgi {
                    split .php
                }
            }
        }
        RULES;
};
