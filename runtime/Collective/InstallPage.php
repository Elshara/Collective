<?php
/**
 * The page that sets up the network: checks the server, asks for the database, the name of the network and its owner,
 * and says what to do next. It is what people see first after uploading the files. See install.php.
 */
final class Collective_InstallPage {

    /** Name of the file with the code that people need when the database is not on this server */
    const CODE_FILE = 'install-code.php';

    /** @var array  what is wrong with the form, by field; HTML */
    private static $problems = array();

    public static function run(): void {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        header("Content-Security-Policy: default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; script-src 'unsafe-inline'; connect-src 'self' https:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        if (Collective_Config::installed()) { self::installed(); return; }
        if (Collective_Installer::directory() !== '') { self::wrongFolder(); return; }
        @set_time_limit(120);
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && self::install()) { return; }
        self::form();
    }

    // Installing -----------------------------------------------------------------------------------

    /** Uses the form. @return bool  whether an answer has been sent */
    private static function install(): bool {
        $input = array_map(static fn ($value) => is_string($value) ? $value : '', $_POST);
        $database = ($input['kind'] ?? '') === 'sqlite' ? array('dsn' => 'sqlite:' . self::sqlitePath(), 'prefix' => 'co_')
                : array('host' => $input['db_host'] ?? '', 'name' => $input['db_name'] ?? '', 'user' => $input['db_user'] ?? '', 'password' => $input['db_password'] ?? '', 'prefix' => $input['db_prefix'] ?? '');
        if (($input['kind'] ?? '') !== 'sqlite' && ! self::isNear($input['db_host'] ?? '') && ! hash_equals(self::code(), strtolower(trim($input['code'] ?? '')))) {
            self::$problems['code'] = 'The database is on another server. To show that this website is yours, open the file <code>xn_private/' . self::CODE_FILE
                    . '</code> in the file manager of your hosting account and copy the code from it.';
            return false;
        }
        try {
            self::$problems = Collective_Installer::install(array('db' => $database, 'url' => self::address(), 'name' => $input['name'] ?? '', 'owner' => $input['owner'] ?? '', 'email' => $input['email'] ?? '',
                    'password' => $input['password'] ?? '', 'timezone' => $input['timezone'] ?? '', 'locale' => $input['locale'] ?? ''));
        } catch (Throwable $e) {
            Collective_Errors::log($e);
            self::$problems = array('general' => 'The network could not be set up: ' . self::h($e->getMessage()));
        }
        if (self::$problems) { usleep(500000); return false; } // nobody can try many passwords quickly
        @unlink(self::codePath());
        Collective_Installer::finish((string) Collective_Settings::get('app.owner'));
        header('Location: /install.php', true, 303);
        return true;
    }

    /** The address of the website as the browser knows it. */
    private static function address(): string {
        return (Collective_Request::sentSecurely() ? 'https://' : 'http://') . Collective_Request::sentHost();
    }

    /**
     * Whether a database server is part of this website's hosting. Nobody else can have a database there, so that knowing
     * its password proves who is installing. Otherwise strangers who find a new website first could take it over with a
     * database of their own.
     */
    private static function isNear(string $host): bool {
        $host = trim(preg_replace('/:\d+$/', '', trim($host)));
        if ($host === '' || $host === 'localhost' || $host[0] === '/') { return true; }
        $addresses = filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) ? array(trim($host, '[]')) : (gethostbynamel($host) ?: array());
        if (! $addresses) { return true; } // there is no such server: the database part of the installer explains this
        foreach ($addresses as $address) {
            if ($address !== ($_SERVER['SERVER_ADDR'] ?? '') && filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) { return false; }
        }
        return true;
    }

    private static function codePath(): string { return dirname(Collective_Config::path()) . '/' . self::CODE_FILE; }

    /** Returns the code that only people with access to the files can read. */
    private static function code(): string {
        if (is_file(self::codePath()) && preg_match('/Code: (\w{10})/', (string) file_get_contents(self::codePath()), $match)) { return $match[1]; }
        $code = bin2hex(random_bytes(5));
        file_put_contents(self::codePath(), "<?php // Code: $code\n// Enter this code on the installation page. The file is removed when the network has been set up.\n");
        return $code;
    }

    /** Path of the database file, which nobody can guess if the server should show private files. */
    private static function sqlitePath(): string {
        $directory = dirname(Collective_Config::path());
        $files = glob($directory . '/network-*.sqlite');
        return $files ? $files[0] : $directory . '/network-' . bin2hex(random_bytes(8)) . '.sqlite';
    }

    // Pages ----------------------------------------------------------------------------------------

    private static function form(): void {
        $checks = Collective_Installer::checks();
        $isPossible = ! array_filter($checks, static fn ($check) => $check['status'] === 'bad');
        self::start('Set up your network');
        echo '<p class="lead">This takes about two minutes. You need a database, which you can create in the control panel of your hosting account.</p>';
        if (self::$problems) {
            echo '<div class="problem" role="alert" id="problems" tabindex="-1"><b>', count(self::$problems) === 1 ? 'Something needs your attention' : 'A few things need your attention', '</b><ul>';
            foreach (self::$problems as $field => $problem) { echo '<li>', isset(self::FIELDS[$field]) ? '<a href="#' . self::FIELDS[$field] . '">' . $problem . '</a>' : $problem, '</li>'; }
            echo '</ul></div>';
        }
        self::checkList($checks, $isPossible);
        if (! $isPossible) {
            echo '<p><a class="button" href="/install.php">Check again</a></p>';
            self::end();
            return;
        }
        $isSqlite = ($_POST['kind'] ?? '') === 'sqlite';
        echo '<form method="post" action="/install.php" id="form">';

        echo '<fieldset><legend>1. Database</legend>';
        if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            echo '<div class="choice"><label><input type="radio" name="kind" value="mysql"', $isSqlite ? '' : ' checked', '> <span><b>MySQL or MariaDB</b><small>For every real network. Included in practically all hosting plans.</small></span></label>',
                '<label><input type="radio" name="kind" value="sqlite"', $isSqlite ? ' checked' : '', '> <span><b>A file on this server</b><small>To try the program without creating a database, and for very small networks.</small></span></label></div>';
        }
        echo '<div id="mysql">',
            self::field('db_name', 'Name of the database', array('autocapitalize' => 'none', 'spellcheck' => 'false')),
            self::field('db_user', 'User name of the database', array('autocapitalize' => 'none', 'spellcheck' => 'false', 'autocomplete' => 'off')),
            self::field('db_password', 'Password of the database', array('type' => 'password', 'autocomplete' => 'off')),
            '<details', isset(self::$problems['db']) || isset(self::$problems['code']) || ($_POST['db_host'] ?? 'localhost') !== 'localhost' ? ' open' : '', '><summary>Server and table prefix</summary>',
            self::field('db_host', 'Address of the database server', array('value' => 'localhost', 'autocapitalize' => 'none', 'spellcheck' => 'false'), 'Nearly always <code>localhost</code>. Some hosts show another address next to the database.'),
            self::field('db_prefix', 'Start of the table names', array('value' => 'co_', 'autocapitalize' => 'none', 'spellcheck' => 'false'), 'Only important if other programs use the same database.'),
            '</details>';
        if (isset(self::$problems['code'])) { echo self::field('code', 'Code from the file', array('autocomplete' => 'off', 'autocapitalize' => 'none', 'spellcheck' => 'false')); }
        echo '</div></fieldset>';

        echo '<fieldset><legend>2. Your network</legend>',
            self::field('name', 'Name of the network', array('required' => true, 'maxlength' => 64), 'For example: Garden Friends. You can change it at any time.'),
            '<p class="field"><label>Address</label><output>', self::h(self::address()), '</output><small id="https"></small></p>',
            self::select('locale', 'Language', self::languages(), $_POST['locale'] ?? self::preferredLanguage()),
            self::select('timezone', 'Time zone', self::timezones(), $_POST['timezone'] ?? 'UTC'),
            '</fieldset>';

        echo '<fieldset><legend>3. Your account</legend><p>You will own the network: only you can change its settings, appoint administrators and remove it.</p>',
            self::field('owner', 'Your name', array('required' => true, 'autocomplete' => 'name', 'maxlength' => 100), 'Other members will see it.'),
            self::field('email', 'Your e-mail address', array('type' => 'email', 'required' => true, 'autocomplete' => 'email'), 'You sign in with it. Other members cannot see it.'),
            self::field('password', 'A new password', array('type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'minlength' => XN_Profile::SHORTEST_PASSWORD, 'maxlength' => XN_Profile::LONGEST_PASSWORD), 'At least ' . XN_Profile::SHORTEST_PASSWORD . ' characters. Several words are easy to remember and hard to guess.'),
            '</fieldset>';
        echo '<p class="buttons"><button type="submit" class="button" id="go">Set up the network</button> <span id="wait" hidden>One moment, the network is being set up …</span></p></form>';
        self::script(! isset($_POST['timezone']));
        self::end();
    }

    /** The field that a problem is about */
    private const FIELDS = array('db' => 'db_name', 'code' => 'code', 'name' => 'name', 'owner' => 'owner', 'email' => 'email', 'password' => 'password');

    private static function field(string $name, string $label, array $attributes = array(), string $help = ''): string {
        $attributes += array('type' => 'text', 'value' => '');
        // Passwords are not sent back
        $value = $attributes['type'] === 'password' ? '' : (is_string($_POST[$name] ?? null) ? $_POST[$name] : $attributes['value']);
        unset($attributes['value']);
        $isWrong = in_array($name, array_intersect_key(self::FIELDS, self::$problems), true);
        $html = '<p class="field' . ($isWrong ? ' wrong' : '') . '"><label for="' . $name . '">' . $label . '</label><input id="' . $name . '" name="' . $name . '" value="' . self::h($value) . '"';
        foreach ($attributes as $key => $attribute) { $html .= $attribute === true ? " $key" : " $key=\"" . self::h((string) $attribute) . '"'; }
        if ($help !== '') { $html .= ' aria-describedby="' . $name . '_help"'; }
        return $html . ($isWrong ? ' aria-invalid="true"' : '') . '>' . ($help === '' ? '' : '<small id="' . $name . '_help">' . $help . '</small>') . '</p>';
    }

    private static function select(string $name, string $label, array $options, $chosen): string {
        $html = '<p class="field"><label for="' . $name . '">' . $label . '</label><select id="' . $name . '" name="' . $name . '">';
        foreach ($options as $value => $text) { $html .= '<option value="' . self::h((string) $value) . '"' . ((string) $value === $chosen ? ' selected' : '') . '>' . self::h($text) . '</option>'; }
        return $html . '</select></p>';
    }

    /** @return array  names of the languages in themselves, by locale */
    private static function languages(): array {
        $names = array();
        foreach (XG_LanguageHelper::nonCustomLocalesAndNames() as $locale => $name) {
            if (is_file(NF_APP_BASE . "/lib/XG_MessageCatalog_$locale.php")) { $names[$locale] = $name; }
        }
        asort($names);
        return $names;
    }

    private static function preferredLanguage(): string {
        $locales = array_keys(self::languages());
        foreach (explode(',', (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')) as $wanted) {
            $wanted = strtolower(str_replace('-', '_', trim(explode(';', $wanted)[0])));
            if (strpos($wanted, 'en') === 0 && $wanted !== 'en_gb') { return 'en_US'; }
            foreach ($locales as $locale) { if (strtolower($locale) === $wanted) { return $locale; } }
            foreach (array_merge(array('es_ES', 'zh_CN'), $locales) as $locale) { if (strtok(strtolower($locale), '_') === strtok($wanted, '_')) { return $locale; } }
        }
        return 'en_US';
    }

    private static function timezones(): array {
        $names = array();
        foreach (DateTimeZone::listIdentifiers() as $name) { $names[$name] = str_replace('_', ' ', $name); }
        return $names;
    }

    private static function checkList(array $checks, bool $isPossible): void {
        $notes = array_filter($checks, static fn ($check) => $check['status'] !== 'good');
        echo '<details class="checks"', $isPossible ? '' : ' open', '><summary>', $isPossible ? ($notes ? 'Your server is ready, with a few notes' : 'Your server is ready') : 'Your server is not ready yet', '</summary><ul>';
        foreach ($checks as $check) { echo '<li class="', $check['status'], '"><b>', $check['name'], '</b> ', $check['text'], '</li>'; }
        echo '</ul></details><div id="server" class="problem" role="alert" hidden></div>';
    }

    /** What only the browser can find out: whether the server's rules work, whether it has a certificate, and the time zone. */
    private static function script(bool $chooseTimezone): void {
        $path = self::h(NF_APP_BASE);
        echo '<script>(function(){
var server = document.getElementById("server"), go = document.getElementById("go"), form = document.getElementById("form");
function stop(html) {
    server.innerHTML = html + "<p><label><input type=checkbox id=anyway> Install anyway</label></p>";
    server.hidden = false;
    go.disabled = true;
    document.getElementById("anyway").addEventListener("change", function() { go.disabled = ! this.checked; });
}
function get(path) { return fetch(path, {cache: "no-store"}).then(function(reply) { return reply.text(); }); }
get("/collective-rewrite-test").then(function(text) {
    if (text.trim() === "rewriting works") { return get("/xn_private/main-private-configuration.xml").then(function(text) {
        if (/^\s*<\?xml/.test(text)) { stop("<b>Your server shows private files.</b> <p>It ignores a part of the file <code>.htaccess</code>, so that everybody could read the settings. Ask your host to allow <code>.htaccess</code> files, or see <code>docs/DEPLOY.md</code> if the server is nginx.</p>"); }
    }); }
    stop("<b>The server does not use the file .htaccess.</b> <p>Without it, only the main page can be shown. Check that this file, whose name starts with a dot, has been uploaded to <code>' . $path . '</code>. Some file managers hide it. If it is there, ask your host to switch on <code>mod_rewrite</code> and <code>AllowOverride All</code>; for nginx, see <code>docs/DEPLOY.md</code>.</p>");
}).catch(function() {});
if (location.protocol === "http:" && ! /^(localhost|127\.|\[::1\])/.test(location.host)) {
    var secure = "https://" + location.hostname + "/install.php", note = document.getElementById("https");
    fetch("https://" + location.hostname + "/collective-rewrite-test", {mode: "no-cors", cache: "no-store"}).then(function() {
        note.innerHTML = "This website also has a secure address. <a href=\"" + secure + "\">Continue there</a>: browsers and search engines prefer it.";
    }, function() {
        note.textContent = "Without https, browsers call a website insecure and search engines rank it lower. Most control panels have free certificates, under a name such as SSL/TLS Status or Let\u2019s Encrypt. It is best to switch this on first and then to open this page again with https.";
    });
}
' . ($chooseTimezone ? 'try { var zone = Intl.DateTimeFormat().resolvedOptions().timeZone, list = document.getElementById("timezone"); if (list.querySelector("option[value=\"" + zone + "\"]")) { list.value = zone; } } catch (e) {}
' : '') . 'function showFields() {
    var chosen = form.elements.kind && form.querySelector("[name=kind]:checked").value === "sqlite";
    document.getElementById("mysql").hidden = !! chosen;
    ["db_name", "db_user"].forEach(function(name) { form.elements[name].required = ! chosen; });
}
form.addEventListener("change", showFields);
showFields();
form.addEventListener("submit", function() { setTimeout(function() { go.disabled = true; document.getElementById("wait").hidden = false; }); });
window.addEventListener("pageshow", function() { document.getElementById("wait").hidden = true; });
document.querySelectorAll("input[type=password]").forEach(function(field) {
    var button = document.createElement("button");
    button.type = "button"; button.className = "show"; button.textContent = "Show";
    button.addEventListener("click", function() { var isHidden = field.type === "password"; field.type = isHidden ? "text" : "password"; button.textContent = isHidden ? "Hide" : "Show"; field.focus(); });
    field.after(button);
});
var problems = document.getElementById("problems");
if (problems) { problems.focus(); }
})();</script>';
    }

    /** What the page says once there is a network: the next steps for the owner, nothing for others. */
    private static function installed(): void {
        Collective_Request::prepare();
        if (! XN_Profile::current()->isOwner()) {
            http_response_code(404);
            self::start('This network has been set up');
            echo '<p>There is nothing left to do here.</p><p><a class="button" href="/">Go to the network</a></p>';
            self::end();
            return;
        }
        $php = is_executable(PHP_BINDIR . '/php') ? PHP_BINDIR . '/php' : 'php';
        self::start('Your network is ready');
        echo '<p class="lead">', self::h((string) Collective_Settings::get('app.name')), ' is running at <b>', self::h(Collective_Request::origin()), '</b>, and you are signed in as its owner.</p>',
            '<p><a class="button" href="/">Choose features and appearance</a></p>',
            '<h2>One more thing: regular work</h2><p>The network sends e-mails and tidies up in the background while people visit it. So that this also happens when nobody is there, add a <b>cron job</b> in your control panel that runs every five minutes:</p>',
            '<pre>*/5 * * * * ', self::h($php . ' ' . NF_APP_BASE . '/cron.php'), '</pre><p>If your host only accepts addresses, use this one, and keep it to yourself:</p>',
            '<pre>', self::h(Collective_Request::origin() . '/cron.php?key=' . Collective_Config::get('cron_key')), '</pre>',
            '<h2>E-mail</h2><p>E-mails are sent from <b>', self::h(Collective_Mailer::sender()), '</b>. Under <a href="/main/site/system">Manage &rarr; System</a> you can send yourself a test, choose another sender and use the mail server of your host, which makes it less likely that e-mails end up as spam.</p>',
            '<h2>Good to know</h2><ul><li>This page is only shown to you. You can delete the file <code>install.php</code>, but you do not have to: it does nothing while the network exists.</li>',
            '<li>Your settings are in <code>xn_private/collective-config.php</code>, uploads in <code>files</code>, everything else in the database. Back up all three.</li></ul>';
        self::end();
    }

    private static function wrongFolder(): void {
        self::start('Nearly there: the network needs an address of its own');
        $host = preg_replace('/^www\./', '', preg_replace('/:\d+$/', '', Collective_Request::sentHost()));
        $folder = basename(Collective_Installer::directory());
        $name = trim((string) preg_replace('/[^a-z0-9-]+/', '-', strtolower($folder)), '-') ?: 'community';
        echo '<p>These files are in the folder <code>', self::h(Collective_Installer::directory()), '</code> of a website. The network has to be at the start of an address, such as <b>', self::h("$name.$host"), '</b>.</p>',
            '<ol><li>In the control panel of your hosting account, create the subdomain <b>', self::h("$name.$host"), '</b>.</li><li>As its folder, which is also called document root, enter<br><code>', self::h(NF_APP_BASE), '</code></li>',
            '<li>Open <b>https://', self::h("$name.$host"), '/install.php</b></li></ol><p>You can also move the files to the main folder of a domain that has no other website, often called <code>public_html</code>.</p>';
        self::end();
    }

    // Look -----------------------------------------------------------------------------------------

    private static function h(string $text): string { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }

    private static function start(string $title): void {
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>', $title, '</title><style>
:root{color-scheme:light dark;--text:#1f2a30;--soft:#5b6a66;--page:#fff;--back:#eef1ee;--line:#cfd8d3;--link:#1d6b52;--bad:#b3261e;--note:#8a5a00}
@media(prefers-color-scheme:dark){:root{--text:#e7ece9;--soft:#a3b0aa;--page:#1c2422;--back:#111715;--line:#3a4643;--link:#6fcaa8;--bad:#ff8a80;--note:#e8b45a}}
*{box-sizing:border-box}body{margin:0;background:var(--back);color:var(--text);font:1rem/1.6 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
main{max-width:42rem;margin:0 auto;padding:2rem 1.25rem 4rem}h1{margin:.5rem 0 .75rem;font-size:1.9rem;line-height:1.2}h2{margin:2rem 0 .4rem;font-size:1.15rem}
.lead{font-size:1.1rem}a{color:var(--link)}small{display:block;color:var(--soft);font-size:.87rem;line-height:1.45}
fieldset,.checks,.problem{margin:1.25rem 0;padding:1rem 1.25rem 1.25rem;border:1px solid var(--line);border-radius:12px;background:var(--page)}legend{padding:0 .4rem;margin-left:-.4rem;font-weight:650;font-size:1.1rem}
.field{position:relative;margin:.9rem 0 0}.field label{display:block;font-weight:600}input:not([type=radio]):not([type=checkbox]),select{width:100%;margin:.2rem 0;padding:.6rem .7rem;border:1px solid var(--line);border-radius:8px;background:var(--page);color:inherit;font:inherit}
input[type=password],.field input:has(+.show){padding-right:4.5rem}.show{position:absolute;right:.35rem;top:2.15rem;padding:.25rem .6rem;border:0;border-radius:6px;background:none;color:var(--link);font:inherit;cursor:pointer}
input:focus-visible,select:focus-visible,button:focus-visible,summary:focus-visible,a:focus-visible{outline:2px solid var(--link);outline-offset:1px}.wrong input{border-color:var(--bad)}output{display:block;font-size:1.05rem}
.choice{display:grid;gap:.6rem;margin:.6rem 0}.choice label{display:flex;gap:.7rem;padding:.7rem .9rem;border:1px solid var(--line);border-radius:8px;cursor:pointer}.choice label:has(:checked){border-color:var(--link)}.choice input{margin-top:.35rem}
details{margin-top:1rem}summary{cursor:pointer;font-weight:600}.checks{padding:.8rem 1.25rem}.checks ul{list-style:none;margin:.6rem 0 0;padding:0}.checks li{margin:.45rem 0;padding-left:1.6rem;position:relative}
.checks li::before{position:absolute;left:0;content:"\2713";color:var(--link);font-weight:700}.checks .bad::before{content:"\2715";color:var(--bad)}.checks .note::before{content:"!";color:var(--note);left:.3rem}
.problem{border-color:var(--bad)}.problem ul{margin:.4rem 0 0;padding-left:1.2rem}.problem a{color:inherit}.buttons{margin-top:1.5rem}
.button{display:inline-block;padding:.7rem 1.4rem;border:0;border-radius:999px;background:var(--link);color:var(--page);font:inherit;font-weight:650;text-decoration:none;cursor:pointer}.button:disabled{opacity:.5;cursor:default}
code,pre{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:.9em}code{overflow-wrap:anywhere}pre{padding:.8rem 1rem;overflow-x:auto;border:1px solid var(--line);border-radius:8px;background:var(--page)}[hidden]{display:none!important}
</style></head><body><main><h1>', $title, '</h1>';
    }

    private static function end(): void { echo '</main></body></html>'; }
}
