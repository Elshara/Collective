<?php
/**
 * Asks every web server on this computer the same questions: does the network get what it should get, and does nobody get
 * what nobody should get? The rules are those that the network gives to the owner (collective/Servers/*).
 *
 *     php test/servers.php                  PHP's own, Apache, nginx, Caddy, lighttpd: whatever is installed
 *     php test/servers.php --part=nginx     only one of them
 *
 * All of them except PHP's own need PHP-FPM. The container is asked too, if it has been built: docker build -t collective .
 */
if (PHP_SAPI !== 'cli') { exit; }
error_reporting(E_ALL);
define('NF_APP_BASE', dirname(__DIR__));
require NF_APP_BASE . '/runtime/bootstrap.php';
require NF_APP_BASE . '/collective/start.php';
restore_error_handler();
restore_exception_handler();
require __DIR__ . '/site/Visitor.php';
require __DIR__ . '/site/Place.php';
require __DIR__ . '/site/parts.php';

/** Finds a program. */
$find = static function (string ...$names): string {
    foreach ($names as $name) { foreach (['/usr/sbin', '/usr/bin', '/usr/local/sbin', '/usr/local/bin'] as $folder) { if ($found = glob("$folder/$name")) { return end($found); } } }
    return '';
};
$fpm = $find('php-fpm' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION, 'php-fpm*');

/** How each of them is started: with a complete configuration that holds the rules. */
$starts = [
    'apache' => static function (Place $place, string $program, string $socket): array {
        $modules = '';
        foreach (['mpm_event', 'authz_core', 'dir', 'mime', 'rewrite', 'headers', 'filter', 'deflate', 'proxy', 'proxy_fcgi', 'unixd'] as $name) { if (is_file($file = "/usr/lib/apache2/modules/mod_$name.so")) { $modules .= "LoadModule {$name}_module $file\n"; } }
        $as = posix_getuid() === 0 ? "User www-data\nGroup www-data\n" : '';
        return [<<<TEXT
            ServerName localhost
            PidFile $place->folder.pid
            ErrorLog $place->folder.log
            Listen 127.0.0.1:$place->port
            $modules
            $as
            TypesConfig /etc/mime.types
            DirectoryIndex index.php index.html
            DocumentRoot "$place->folder"
            <Directory "$place->folder">
                AllowOverride All
                Require all granted
            </Directory>
            <FilesMatch "\.php$">
                SetHandler "proxy:unix:$socket|fcgi://localhost"
            </FilesMatch>
            TEXT, [$program, '-f', "$place->folder.conf", '-DFOREGROUND']];
    },
    'nginx' => static function (Place $place, string $program, string $socket): array {
        $rules = str_replace(['/run/php/php-fpm.sock', 'include fastcgi_params'], [$socket, 'include /etc/nginx/fastcgi_params'], Collective\Servers::get('nginx')->rules());
        return [<<<TEXT
            daemon off;
            pid $place->folder.pid;
            error_log $place->folder.log;
            events { }
            http {
                include /etc/nginx/mime.types;
                access_log off;
                client_body_temp_path $place->folder.temp;
                server {
                    listen 127.0.0.1:$place->port;
                    root $place->folder;
                    $rules
                }
            }
            TEXT, [$program, '-c', "$place->folder.conf"]];
    },
    'caddy' => static function (Place $place, string $program, string $socket): array {
        // Caddy believes only those proxies that it is told about; the test plays one
        $rules = str_replace(['/run/php/php-fpm.sock', 'transport fastcgi {'], [$socket, "trusted_proxies private_ranges\ntransport fastcgi {"], Collective\Servers::get('caddy')->rules());
        return ["{\n\tadmin off\n\tauto_https off\n}\nhttp://:$place->port {\n\troot * $place->folder\n$rules\n}\n", [$program, 'run', '--adapter', 'caddyfile', '--config', "$place->folder.conf"]];
    },
    'lighttpd' => static function (Place $place, string $program, string $socket): array {
        $rules = str_replace('/run/php/php-fpm.sock', $socket, Collective\Servers::get('lighttpd')->rules());
        return ["server.document-root = \"$place->folder\"\nserver.port = $place->port\nserver.bind = \"127.0.0.1\"\nserver.errorlog = \"$place->folder.log\"\nserver.modules = ()\n" . (string) @file_get_contents('/usr/share/lighttpd/mime.conf') . "\n$rules\n", [$program, '-D', '-f', "$place->folder.conf"]];
    },
];

/** What has to be the same everywhere. */
$ask = static function (Place $place): void {
    // Many hosts put a page of their own into a new website
    file_put_contents("$place->folder/index.html", '<!DOCTYPE html><title>Your new website</title><p>Welcome to your host</p>');
    $olivia = new Visitor('Olivia', $place->url);
    $olivia->open('/install.php'); // here, the network writes the rules for web servers that read them from a file
    is([$olivia->open('/')->url, str_contains($olivia->body, 'Welcome to your host')], ["$place->url/install.php", false], 'the page of the host no longer stands in front of the network');
    $olivia->open('/people?sort=newest');
    is($olivia->url, "$place->url/install.php", 'clean addresses lead to the network');
    is((new Visitor('Program', $place->url))->open('/collective-rewrite-test')->body, 'rewriting works', 'the rules are followed');
    $olivia->submit('found', ['name' => 'Garden Friends', 'owner' => 'Olivia Owner', 'email' => 'owner@example.com', 'password' => 'violets and roses']);
    is([$olivia->url, $olivia->status], ["$place->url/", 200], 'the network is set up');
    foreach (['/people?sort=newest', '/manage/system', '/do/publish?kind=article', '/sitemap.xml', '/robots.txt', '/manifest'] as $address) { is($olivia->open($address)->status, 200, "$address opens"); }

    // Styles and scripts, whose addresses change with the version
    $olivia->open('/');
    $style = $olivia->find('//link[@rel="stylesheet"]/@href')[0]->value;
    $script = $olivia->find('//script/@src')[0]->value;
    $olivia->open($style);
    is([str_starts_with($olivia->headers['content-type'] ?? '', 'text/css'), str_contains($olivia->headers['cache-control'] ?? '', 'max-age=31536000')], [true, true], 'styles are kept for a year');
    is(preg_match('@^(?:text|application)/(?:x-)?javascript@', $olivia->open($script)->headers['content-type'] ?? ''), 1, 'scripts have the type that browsers want for modules');
    $icons = preg_replace('@/Look/.*@', '/Look/icons.svg', $style);
    is(strtok($olivia->open($icons)->headers['content-type'] ?? '', ';'), 'image/svg+xml', 'icons are pictures');

    // A photo is sent in parts, larger than what most servers take at once
    $picture = imagecreatetruecolor(1400, 1000);
    for ($n = 0; $n < 1400000; $n += 1) { imagesetpixel($picture, $n % 1400, intdiv($n, 1400), random_int(0, 0xffffff)); }
    imagepng($picture, "$place->folder.png", 0);
    $bytes = file_get_contents("$place->folder.png");
    unlink("$place->folder.png");
    $key = '';
    for ($at = 0; $at < strlen($bytes); $at += 1500000) {
        $olivia->request('POST', '/xn/upload?upload=' . $key . '&offset=' . $at . '&total=' . strlen($bytes), substr($bytes, $at, 1500000), 200, ['Content-Type: application/octet-stream']);
        $key = $olivia->json()['upload'];
    }
    $olivia->post('/do/add_file', ['upload' => $key, 'name' => 'Noise.png'], 200, ['Accept: application/json']);
    $file = $olivia->json()['result'];
    $olivia->open($file['url']);
    is([strlen($olivia->body) > 100000, $olivia->headers['content-type'], $olivia->headers['x-content-type-options'] ?? ''], [true, 'image/png', 'nosniff'], 'the photo is there');
    $olivia->request('GET', $file['url'], null, 206, ['Range: bytes=10-19']);
    is(strlen($olivia->body), 10, 'a part of it can be fetched, as players do');
    $olivia->open($file['url'] . '?width=200');
    is(getimagesizefromstring($olivia->body)[0], 200, 'another size is made on request');

    // The tiny file by which open pages notice that something is new
    $beats = $olivia->open('/')->find('//*[@data-beat]/@data-beat');
    is([count($beats) > 0, preg_match('/^[0-9a-f]+$/D', $olivia->open("/files/pulse/{$beats[0]->value}.txt")->body)], [true, 1], 'pages notice that something is new');

    // A video: the browser sends a picture of it along, and says how long it is
    $send = static function (string $bytes) use ($olivia): string { $olivia->request('POST', '/xn/upload?upload=&offset=0&total=' . strlen($bytes), $bytes, 200, ['Content-Type: application/octet-stream']); return $olivia->json()['upload']; };
    $olivia->post('/do/add_file', ['upload' => $send("\0\0\0\x18ftypisom\0\0\0\0isommp42 A film"), 'name' => 'Sowing.mp4', 'picture' => $send($olivia->open($file['url'] . '?width=400')->body), 'seconds' => '75.4', 'width' => '1920', 'height' => '1080'], 200, ['Accept: application/json']);
    $film = $olivia->json()['result'];
    is([$film['type'], $film['duration'], $film['width'], str_starts_with($film['small'], $film['poster'])], ['video/mp4', 75.4, 1920, true], 'a video has a length and a picture');
    is(getimagesizefromstring($olivia->open($film['poster'])->body)[0], 400, 'the picture of the video is there');

    // What the web server must not touch
    $folder = $place->config()['folder'];
    foreach (['files/evil.php', 'files/evil.phtml', 'files/evil.php.jpg', 'files/a.jpg', '.well-known/acme-challenge/token', '.secret', '.git/config'] as $name) { @mkdir(dirname("$place->folder/$name"), 0777, true); file_put_contents("$place->folder/$name", "<?php echo 'EXE', 'CUTED ', 'HIDDEN';"); }
    is(trim($olivia->open('/.well-known/acme-challenge/token')->body), "<?php echo 'EXE', 'CUTED ', 'HIDDEN';", 'a certificate can be fetched');
    $guest = new Visitor('Guest', $place->url);
    foreach (["/private/config.php", '/private/', '/private/index.html', '/private/.htaccess', "/private/$folder/network.sqlite", "/private/$folder/", '/runtime/bootstrap.php', '/runtime/', '/collective/start.php', '/collective/Idea/save.php', '/collective/', '/.htaccess',
        '/.secret', '/.git/config', '/files/evil.php', '/files/evil.phtml', '/files/a.jpg/evil.php', '/files/evil.php/a.jpg', '/files/evil.php/', '/PRIVATE/config.php', '/private%2fconfig.php', '/%70rivate/config.php', '//private/config.php', '/./private/config.php',
        '/files/../private/config.php', '/files/..%2fprivate/config.php', '/private/config.php/', '/private/config.php%00.css', '/private/config.php%20', '/private/config.php.', '/index.php/private/config.php', '/collective/00000000/Look/../../start.php', '/collective/00000000/Look/..%2f..%2fstart.php',
        '/collective/00000000/Idea/save.php', '/collective/00000000/start.php', '/CHANGELOG.md', '/README.md', '/docs/ROADMAP.md', '/nothing/here'] as $address) {
        $guest->request('GET', $address, null, null);
        is([in_array($guest->status, [400, 401, 403, 404], true), preg_match('/<\?php|EXECUTED|HIDDEN|SQLite format|Require all denied|violets|\'secret\'|# How Collective/', $guest->body)], [true, 0], "$address is closed (status $guest->status)");
    }
    is([$guest->open('/nothing/here', 401)->status, str_contains($guest->text(), 'Garden Friends')], [401, true], 'an unknown address is answered by the network, like one that visitors may not see');
    is(preg_match('/EXECUTED/', $guest->request('GET', '/files/evil.php.jpg', null, null)->body), 0, 'nothing is executed because of the middle of its name');
    is($guest->request('GET', '/collective.php', null, null)->status, 401, 'from outside, nobody can give commands');
    is($guest->request('GET', '/cron.php', null, null)->status < 500, true, 'the file for the schedule answers');
    is($guest->open('/install.php')->status, 200, 'the installation says that there is a network');

    // One address for everything, so that search engines do not find it twice
    $leads = static function (string $path, array $headers) use ($guest, $place): array {
        $curl = curl_init($place->url . $path);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_PROXY => '', CURLOPT_HTTPHEADER => $headers]);
        $answer = (string) curl_exec($curl);
        return [curl_getinfo($curl, CURLINFO_RESPONSE_CODE), preg_match('/^location: (.*)$/mi', $answer, $match) ? trim($match[1]) : ''];
    };
    is($leads('/people?sort=newest', ['Host: www.network.example']), [301, "$place->url/people?sort=newest"], 'another name of the network leads to its own');
    $secure = str_replace('http:', 'https:', $place->url);
    $config = $place->config();
    $change = static function (array $config) use ($place): void {
        file_put_contents("$place->folder/private/config.php", '<?php return ' . var_export($config, true) . ';');
        // PHP may keep a file in memory for some seconds before it looks whether somebody has changed it
        for ($i = 0; $i < 60 && ! str_contains((string) @file_get_contents("$place->url/sign-in"), "\"$config[url]/sign-in\""); $i++) { usleep(100000); }
    };
    $change(['url' => $secure] + $config);
    is($leads('/sign-in', []), [200, ''], 'behind a proxy that does not tell about https, nobody is sent in circles');
    is($leads('/sign-in', ['X-Forwarded-Proto: https']), [200, ''], 'with https, pages open');
    is($leads('/sign-in?go=2', []), [301, "$secure/sign-in?go=2"], 'as soon as https has been seen, http leads there');
    is($leads('/.well-known/acme-challenge/token', [])[0], 200, 'the certificate can still be renewed');
    $change($config);

    // Both signing in and sending a form go through all rules
    $olivia->post('/do/publish', ['kind' => 'post', 'text' => '<p>Written behind this server</p>', 'audience' => 'everyone', '_form' => '1']);
    is(str_contains($guest->open(parse_url($olivia->url, PHP_URL_PATH))->text(), 'Written behind this server'), true, 'what is posted can be read');

    // Programs send their key with a header that some servers keep to themselves. A wrong key is refused, no key is a guest
    $program = new Visitor('Program', $place->url);
    is($program->request('GET', '/api/posts?as=numbers', null, 200)->status, 200, 'a program can read without a key');
    foreach (['Authorization: Bearer collective_wrong', 'X-API-Key: collective_wrong'] as $header) { is($program->request('GET', '/api/posts', null, 401, [$header])->status, 401, strtok($header, ':') . ' arrives'); }
    $olivia->post('/do/make_key', ['title' => 'Program', 'can' => 'some', 'actions' => ['like', 'publish'], 'password' => 'violets and roses', '_form' => '1']);
    preg_match('/collective_[\w-]{40,}/', $olivia->body, $match);
    is(count($match), 1, 'the key is shown');
    is(preg_match('/collective_[\w-]{40,}/', $olivia->open(substr($olivia->url, strlen($place->url)))->body), 0, 'but only once');
    // Not even another website in between is a reason to refuse it, but without a key it is
    $program->request('POST', '/api/do/publish', '{"kind":"post","text":"Written by a program","audience":"everyone"}', 200, ["Authorization: Bearer $match[0]", 'Content-Type: application/json', 'Origin: https://elsewhere.example', 'Sec-Fetch-Site: cross-site']);
    is([$program->json()['ok'], $program->json()['message'], $program->headers['access-control-allow-origin'] ?? ''], [true, 'Published. Everyone can see it.', '*'], 'a program does something');
    is($olivia->request('POST', '/api/do/publish', '{"kind":"post","text":"By cookie"}', null, ['Content-Type: application/json'])->status, 401, 'a cookie does not count for programs');
    is([$guest->open('/api/posts')->status, $guest->headers['access-control-allow-origin'] ?? ''], [200, ''], 'without a key, no other website can read along');
    is(count(json_decode($guest->body, true)['ideas']), 2, 'the list has what was posted');
    is($place->errors(), '', 'nothing has gone wrong');
};

part('php', static function () use ($ask) { $ask((new Place())->serve()); });
$programs = ['apache' => $find('apache2', 'httpd'), 'nginx' => $find('nginx'), 'caddy' => $find('caddy'), 'lighttpd' => $find('lighttpd')];
foreach ($programs as $name => $program) {
    if (! $program || ! $fpm) { if (! isset($options['part'])) { echo "--  $name is not installed here", $program ? ', or PHP-FPM is not' : '', "\n"; } continue; }
    $begin = static function (string $find = '', string $put = '') use ($starts, $name, $program, $fpm): Place {
        $place = new Place();
        $socket = "$place->folder.sock";
        file_put_contents("$place->folder.fpm", "[global]\nerror_log = $place->folder.log\n[www]\n" . (posix_getuid() === 0 ? "user = www-data\ngroup = www-data\n" : '') . "listen = $socket\nlisten.mode = 0666\npm = static\npm.max_children = 6\nphp_admin_value[opcache.enable] = 0\nenv[NO_PROXY] = *\nphp_admin_value[sendmail_path] = \"" . $place->mailer() . "\"\n");
        if (posix_getuid() === 0) { exec('chown -R www-data ' . escapeshellarg($place->folder)); }
        [$configuration, $command] = $starts[$name]($place, $program, $socket);
        file_put_contents("$place->folder.conf", $find === '' ? $configuration : str_replace($find, $put, $configuration));
        $place->runs([$fpm, '-F', '-y', "$place->folder.fpm"]);
        for ($i = 0; $i < 200 && ! file_exists($socket); $i++) { usleep(25000); }
        return $place->runs($command)->waits();
    };
    part($name, static fn () => $ask($begin()));
    if ($name !== 'apache') { continue; }
    part('a host that refuses the rules', static function () use ($begin) {
        $place = $begin('AllowOverride All', 'AllowOverride AuthConfig');
        $guest = new Visitor('Guest', $place->url);
        is($guest->open('/install.php')->sees('Set up your network')->status, 200, 'the page opens although the server refuses the rules');
        is([is_file("$place->folder/.htaccess"), $guest->open('/install.php')->status], [false, 200], 'they have been taken back');
        file_put_contents("$place->folder/.htaccess", "# of the host\n");
        is([$guest->open('/install.php')->status, file_get_contents("$place->folder/.htaccess")], [200, "# of the host\n"], 'what somebody else has written there is as before');
        is(str_contains($place->errors(), 'refuses the rules'), true, 'the list of errors says so');
    });
}
if (exec('docker image inspect --format "{{.Id}}" collective 2>/dev/null')) {
    part('container', static function () use ($ask) {
        // The folder of the test takes the place of the one for the data, so that the test can look into it
        $place = new Place();
        chmod($place->folder, 0777);
        $extra = [];
        foreach (['.well-known/acme-challenge/token', '.secret', '.git/config'] as $name) {
            if (! is_dir(dirname("$place->folder/$name"))) { mkdir(dirname("$place->folder/$name"), 0777, true); }
            touch("$place->folder/$name");
            array_push($extra, '-v', "$place->folder/$name:/var/www/html/$name:ro");
        }
        $place->runs(['docker', 'run', '--rm', '--name', basename($place->folder), '-p', "127.0.0.1:$place->port:80", '-v', "$place->folder:/data", ...$extra, 'collective'])->waits();
        register_shutdown_function(static fn () => exec('docker rm -f ' . basename($place->folder) . ' 2>/dev/null'));
        for ($i = 0; $i < 100 && ! @file_get_contents("$place->url/collective-rewrite-test"); $i++) { usleep(100000); }
        $ask($place);
        // What is started every five minutes
        exec('docker exec -u www-data ' . basename($place->folder) . ' php /var/www/html/cron.php 2>&1', $said, $code);
        is([$code, $said], [0, []], 'what is due every five minutes can be done');
    });
} elseif (! isset($options['part'])) { echo "--  the container has not been built here\n"; }
finish();
