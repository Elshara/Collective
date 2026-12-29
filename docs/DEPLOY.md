# Putting a network on a host

This guide is for whoever sets up a network and looks after it. You do not have to know how to program. Everything in it
has been tried; where that is not so, it says so.

The parts about hosts, web servers and commands are written by the program itself, from the same words that it shows you
on the screen. So the guide and the program always say the same.

* [In short](#in-short)
* [What a host needs](#what-a-host-needs)
* [Where to click](#where-to-click)
* [In a file or in a database](#in-a-file-or-in-a-database)
* [An address of its own](#an-address-of-its-own)
* [The original of 2008, live](#the-original-of-2008-live)
* [A web server of your own](#a-web-server-of-your-own)
* [In a container](#in-a-container)
* [In a terminal, or without anybody watching](#in-a-terminal-or-without-anybody-watching)
* [Doing things in a terminal](#doing-things-in-a-terminal)
* [Doing things with a program](#doing-things-with-a-program)
* [Work that is due regularly](#work-that-is-due-regularly)
* [E-mail](#e-mail)
* [Https](#https)
* [Large files](#large-files)
* [A new version](#a-new-version)
* [Safe copies](#safe-copies)
* [Moving, and getting back in](#moving-and-getting-back-in)
* [The file with the settings](#the-file-with-the-settings)
* [When something does not work](#when-something-does-not-work)

## In short

1. **Upload one file.** It is called `install.php` and is on the page of the project on GitHub. Open the file manager of
   your host, go to the main folder of your domain or subdomain, and upload it there.
2. **Open it**, for example https://garden.example/install.php. One click gets the rest of the program, which takes a
   few seconds.
3. **Answer four questions.** The page asks for the name of the network, your name, your e-mail address and a new
   password. More can be chosen, but nothing else has to be.
4. **That is all.** You are in your network, and it suggests what to do first.

In a terminal, one line does the same, in the folder of your domain:

    curl -LO https://raw.githubusercontent.com/Elshara/Collective/refs/heads/claude/sleepy-brown-290l4w/install.php && php install.php

Some hosts do not let PHP connect to others. Then get the whole program on GitHub ("Code", "Download ZIP"), upload the
ZIP file and unpack it ("Extract" or "Unzip"). The file `index.php` has to be directly in the folder of your domain.
Whoever has PHP on their own computer can make a much smaller ZIP file, with only what a network needs: `php
build/package.php collective.zip`.

The page also says what your host offers, and what is missing. A missing part only switches off what needs it. Later,
you find the same under "Settings", "System", with the clicks that put it right.

If you come back more than an hour after the upload, the page asks for a code. It is in a file on your server, and the
page says in which one. In this way, nobody else can set up the network while you are away.

## What a host needs

PHP 8.1 or newer, 100 MB of space, and a web server that passes addresses on to the network: Apache and LiteSpeed do
that by themselves, others need [a few lines](#a-web-server-of-your-own). A database is not needed.

<!-- made: needs -->

Without these parts, the network cannot run. Nearly every host has them:

* `mbstring`, `ctype`, `filter`: Names and texts in every language work.
* `openssl` or `sodium`: Secrets are kept encrypted, and messages to other networks are signed.
* `pdo_sqlite` or `pdo_mysql`: The data is kept in a file on the server, or in a database.

With these, it can do more. Without one of them, only what belongs to it is switched off:

* `dom`, `libxml`, `SimpleXML`, `xmlreader`, `zlib`: Feeds, calendars, tables and packed archives can be read and
  written.
* `gd`: Pictures get small copies that load fast.
* `curl`: The network can talk to others: previews of links, feeds, other networks.
* `intl`: Names in all scripts get addresses that can be read.

<!-- /made -->

Videos are shown as they were uploaded; the network does not make smaller copies of them yet. The picture at the
beginning of a video is made by the browser of whoever uploads it.

## Where to click

The names of the pages differ a little from host to host. These are the usual ones.

<!-- made: hosts -->

### hPanel, the panel of Hostinger

* **The version of PHP:** In hPanel, open the dashboard of the website, then “PHP Configuration”, and choose PHP
  8.4.
* **A part of PHP that is missing:** In hPanel, open the dashboard of the website, then “PHP Configuration”,
  “PHP extensions”, and tick “intl”.
* **A limit of PHP:** In hPanel, open the dashboard of the website, then “PHP Configuration”, “PHP options”,
  and set `memory_limit` to 256M.
* **A database:** In hPanel, open the dashboard of the website, then “Databases”, and create a database with its
  user.
* **A subdomain:** In hPanel, open the dashboard of the website, then “Subdomains”, and create
  community.example.com. As its folder, enter the one with the files.
* **https:** In hPanel, open the dashboard of the website, then “SSL”, and install the free one.
* **Regular work:** In hPanel, open the dashboard of the website, then “Cron Jobs”, and add one that runs every
  five minutes.

### cPanel

* **The version of PHP:** In cPanel, open “MultiPHP Manager” or “Select PHP Version”, and choose PHP 8.4.
* **A part of PHP that is missing:** In cPanel, open “Select PHP Version”, then “Extensions”, and tick
  “intl”. If there is no such page, ask your host to switch it on.
* **A limit of PHP:** In cPanel, open “MultiPHP INI Editor”, or “Select PHP Version” and then “Options”,
  and set `memory_limit` to 256M.
* **A database:** In cPanel, the “Database Wizard” creates a database and its user. Give the user all privileges.
* **A subdomain:** In cPanel, open “Domains”, choose “Create A New Domain” and enter community.example.com. As
  its document root, enter the one with the files.
* **https:** In cPanel, open “SSL/TLS Status” and choose “Run AutoSSL”.
* **Regular work:** In cPanel, open “Cron Jobs” and choose “Once Per Five Minutes”.

### Plesk

* **The version of PHP:** In Plesk, open “PHP Settings” of the website, and choose PHP 8.4.
* **A part of PHP that is missing:** In Plesk, whoever runs the server switches on “intl”, under “Tools &
  Settings”, “PHP Settings”. If you do not see that page, ask your host.
* **A limit of PHP:** In Plesk, open “PHP Settings” of the website, and set `memory_limit` to 256M.
* **A database:** In Plesk, open “Databases” of the website and choose “Add Database”. The user is created on
  the same page.
* **A subdomain:** In Plesk, choose “Add Subdomain” and enter community.example.com. As its document root, enter
  the one with the files.
* **https:** In Plesk, open “SSL/TLS Certificates” of the website, and install the free one from Let’s Encrypt.
* **Regular work:** In Plesk, open “Scheduled Tasks” of the website and add a task that runs every five minutes:
  “Cron style”, `*/5 * * * *`

### DirectAdmin

* **The version of PHP:** In DirectAdmin, open “Select PHP version”, and choose PHP 8.4.
* **A part of PHP that is missing:** In DirectAdmin, open “Select PHP version”, then “Extensions”, and tick
  “intl”. If there is no such page, ask your host to switch it on.
* **A limit of PHP:** In DirectAdmin, open “Select PHP version”, then “Options”, and set `memory_limit` to
  256M.
* **A database:** In DirectAdmin, open “MySQL Management” and create a database. The user is created on the same
  page.
* **A subdomain:** In DirectAdmin, open “Subdomain Management” and create community.example.com. Its folder has to
  be the one with the files.
* **https:** In DirectAdmin, open “SSL Certificates”, and choose the free one from Let’s Encrypt.
* **Regular work:** In DirectAdmin, open “Cron Jobs” and add one that runs every five minutes: enter `*/5` as the
  minute, and `*` everywhere else.

### Docker

* **The version of PHP:** Build the container from an image with PHP 8.4, such as php:8.4-apache.
* **A part of PHP that is missing:** The container that comes with the program has “intl”. In one of your own, add
  this line to the Dockerfile and build it again: `RUN docker-php-ext-install intl`
* **A limit of PHP:** Set `memory_limit` to 256M in a file in /usr/local/etc/php/conf.d/ of the container.
* **A database:** Add a container with MariaDB, and hand its address over in the variable DATABASE_URL:
  `mysql://user:password@host/name`
* **https:** Start the network with `DOMAIN=your.address docker compose --profile web up -d` and it gets a certificate
  by itself. In front of a container of your own, a proxy such as Caddy or Traefik does that.
* **Regular work:** The container that comes with the program does this by itself. For one of your own, let the
  scheduler of the server start this every five minutes, with `docker exec` and the name of the container in front of
  it.

### Debian or Ubuntu

* **The version of PHP:** On the server, install PHP 8.4, for example with the packages from deb.sury.org.
* **A part of PHP that is missing:** On the server, enter this, and then restart PHP: `sudo apt install php8.4-intl`
* **A limit of PHP:** On the server, set `memory_limit` to 256M in the file php.ini, and then restart PHP.
* **A database:** On the server, install MariaDB with `sudo apt install mariadb-server`, and create a database and its
  user with `sudo mariadb`.
* **https:** On the server, “certbot” gets a free certificate and renews it: `sudo apt install certbot`
* **Regular work:** On the server, enter `crontab -e` and add the line below.

### Red Hat, Alma, Rocky or Fedora

* **The version of PHP:** On the server, install PHP 8.4, for example with the packages from rpms.remirepo.net.
* **A part of PHP that is missing:** On the server, enter this, and then restart PHP: `sudo dnf install php-intl`
* **A limit of PHP:** On the server, set `memory_limit` to 256M in the file php.ini, and then restart PHP.
* **A database:** On the server, install MariaDB with `sudo dnf install mariadb-server`, and create a database and its
  user with `sudo mariadb`.
* **https:** On the server, “certbot” gets a free certificate and renews it: `sudo dnf install certbot`
* **Regular work:** On the server, enter `crontab -e` and add the line below.

<!-- /made -->

## In a file or in a database

If you do not choose anything, the network keeps its data in a file on the server. That needs no preparation, and it is
quick: sixty people who post at the same moment wait less than half a second.

A database of the host, MySQL 5.7 or MariaDB 10.3 or newer, is better if many people write all the time, or if several
servers share the work. Create a database and its user at your host first. Then, on the page with the four questions,
open "More options", choose "In a database of the host", and enter their names and the password. The address of the
database server is usually `localhost`.

Later, a network can move from one to the other by [taking everything along](#safe-copies). A button for that is
planned.

PostgreSQL and other databases do not work yet.

## An address of its own

A network lives at the main address of a domain, such as `example.com`, or of a subdomain, such as
`community.example.com`. It cannot live in a folder of another website, such as `example.com/community`. If you open the
page there, it explains how to give that folder a subdomain.

The folder of a subdomain may lie beside the folder of the main domain or inside of it: each goes by its own rules, and
whoever opens the inner one through the outer address is led to its own.

Several networks on one host each get a folder and an address of their own. They can share one database, if each has
other first letters for the names of its tables ("More options" on the page with the questions).

## The original of 2008, live

The edition of 2008, with which all of this began, still runs in full: its own steps for setting up, its main page with
boxes in columns, its thirty themes, photos, videos, music, a forum, events, groups, blogs and notes. Whoever has missed
it can give it a stage of its own, beside a network of the new edition:

1. **Give it an address.** In the panel of your host, make a subdomain such as `original.example.com`
   ([Where to click](#where-to-click)), with a folder of its own.
2. **Put one file into that folder:** the newest `install.php`. A network of the new edition has one in its main folder,
   which every update keeps up to date, so you can copy it from there. A file that was downloaded before 29 December
   2026 does not know the original.
3. **Open it with** `?edition=2008` **at its end**, for example https://original.example.com/install.php?edition=2008.
   One click gets the program, and then come the same four questions.
4. **Its own steps follow**, as they were: what the network is about, its features, its look, and "Launch now". Until the
   launch, everybody else only reads that it is not ready yet. "Private" in the first step keeps it for those whom you
   invite.

In a terminal, `php install.php --edition=2008` does the same.

It gets new versions by itself, about once an hour while somebody visits it. It stays as it was: what is new goes into
the new edition, and here only what is broken gets repaired. The two have nothing to do with each other. Each has its own
folder, its own accounts and its own data, and whoever deletes the folder has taken the original away again. Where a
network is already set up, the address does nothing.

## A web server of your own

These are the lines that a web server needs. All of them have been tried with the same questions: does the network get
every address that it should answer, can nobody read the settings and the data, is nothing executed that somebody has
uploaded? The test is `php test/servers.php`, and starts whatever web server is installed on your computer.

<!-- made: servers -->

### Apache and LiteSpeed

The network writes its rules into the file `.htaccess` itself, and changes only its own lines there. The server has to
follow them: `mod_rewrite` has to be switched on, and the configuration needs `AllowOverride All` for this folder. On
shared hosting, that is nearly always so.

### nginx

This web server does not read “.htaccess”. Put these lines into the “server” part of its configuration, or
into the field for nginx rules in the panel of your host, and load it again.

```
index index.php;
client_max_body_size 64m;

# Styles and scripts: their addresses change with every version
location ~ ^/collective/[0-9a-f]+/(?<file>(?:Look|Scripts)/[\w/-]+\.(?:css|js|svg|png|woff2))$ { expires 1y; try_files /collective/$file @network; }

# Nobody may read source code, settings or hidden files, and only three files may be executed
location ~* ^/(?:private|runtime|lib|widgets|instances|xn_private|xn|test|tests|build|tmp|docs|OpenSocial)(?:/|$) { rewrite ^ /index.php last; }
location ~ ^/\.well-known/ { try_files $uri @network; }
location ~ /\. { rewrite ^ /index.php last; }
location ~ ^/(?:index|install|cron)\.php$ {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    fastcgi_pass unix:/run/php/php-fpm.sock; # as in the present configuration of your server
}
location ~* \.(?:php\d?|phtml|phar|inc|cgi|pl|py|sh|sql|sqlite|log|ini|lock|md)(?:$|/) { rewrite ^ /index.php last; }

# A picture in another size is made on request
location ~ ^/files/ {
    if ($args ~ "(?:^|&)(?:width|height|size|crop)=") { rewrite ^ /index.php last; }
    expires 1y;
    add_header X-Content-Type-Options nosniff;
    try_files $uri @network;
}

location / { try_files $uri @network; }
location @network { rewrite ^ /index.php last; }
```

### Caddy

This web server does not read “.htaccess”. Put these lines into the part for this address in your “Caddyfile”,
and load it again.

```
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
        not path_regexp (?i)^/+(?:private|runtime|lib|widgets|instances|xn_private|xn|test|tests|build|tmp|docs|OpenSocial)(?:/|$)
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
```

### lighttpd

This web server does not read “.htaccess”. Put these lines into its configuration, and start it again.

```
server.modules += ("mod_rewrite", "mod_setenv", "mod_deflate", "mod_fastcgi")
index-file.names = ()
dir-listing.activate = "disable"

url.rewrite-once = (
    # Only these three files may be executed
    "^/(?:index|install|cron)\.php(?:$|\?)" => "$0",
    # Styles and scripts: their addresses change with every version
    "^/collective/[0-9a-f]{8}/((?:Look|Scripts)/[\w/-]+\.(?:css|js|svg|png|woff2))(?:$|\?)" => "/collective/$1",
    # Nobody may read source code, settings or hidden files
    "(?i)^/+(?:private|runtime|lib|widgets|instances|xn_private|xn|test|tests|build|tmp|docs|OpenSocial)(?:[/?]|$)" => "/index.php${qsa}",
    "^[^?]*/\.(?!well-known/)" => "/index.php${qsa}",
    "(?i)^[^?]*\.(?:php\d?|phtml|phar|inc|cgi|pl|py|sh|sql|sqlite|log|ini|lock|md)(?:[/?]|$)" => "/index.php${qsa}",
    # A picture in another size is made on request
    "^/files/[^?]*\?(?:.*&)?(?:width|height|size|crop)=" => "/index.php${qsa}"
)
url.rewrite-if-not-file = ("" => "/index.php${qsa}")

$HTTP["url"] =~ "^/(?:collective|files)/" {
    setenv.set-response-header = ("Cache-Control" => "public, max-age=31536000", "X-Content-Type-Options" => "nosniff")
}
deflate.mimetypes = ("text/", "application/json", "application/xml", "image/svg+xml")
deflate.allowed-encodings = ("gzip")

fastcgi.server = (".php" => (("socket" => "/run/php/php-fpm.sock", "broken-scriptfilename" => "enable")))
```

### PHP’s own server

Start it with the file that knows the rules: `php -S localhost:8000 index.php`

<!-- /made -->

The internet server of Windows (IIS) has not been tried.

## In a container

With Docker, one command makes the network with everything it can use, and starts it:

    docker compose up -d

It answers at http://localhost:8000 and asks the four questions. For another port, begin with `PORT=9000`.

On a server that has an address of its own, this also gets a certificate, renews it by itself, and answers at your
domain:

    DOMAIN=garden.example docker compose --profile web up -d

The settings, the data and the uploaded files are in the volume `network`. Everything else can be thrown away and built
again, for example for a new version: `docker compose up -d --build`.

A container has no program for e-mail. Enter [an account](#e-mail) that sends the letters.

## In a terminal, or without anybody watching

Whoever prefers a terminal gets the same questions there, or answers them all at once:

<!-- made: terminal -->

```
Sets up the network. Without anything behind it, it asks four questions.

  php install.php
  php install.php --name="Garden Friends" --owner="Ada Lovelace" --email=ada@example.com --url=https://garden.example

What can stand behind it:
  --name        Name of the network.
  --owner       Your name.
  --email       Your e-mail address.
  --password    A new password. Without it, one is made up and shown once.
  --look        Colours. One of these: garden, harbor, sky, berry, clay, paper, ink, lavender, sunrise, moss, midnight, arcade. Usually garden.
  --data        Where is the data kept? One of these: file, mysql. Usually file.
  --database    Name of the database.
  --user        User name of the database.
  --secret      Password of the database.
  --host        Address of the database server. Usually localhost.
  --prefix      How the names of the tables begin. Usually co_.
  --formats     What is in it at first? One of these: none, all. Usually none.
  --language    Language. One of these: en, ar, bg, bn, ca, cs, cy, da, de, el, eo, es, et, eu, fa, fi, fr, ga, gl, he, hi, hr, hu, hy, id, is, it, ja, ka, ko, lt, lv, mk, ms, nl, no, pl … Usually en.
  --time-zone   Time zone. One of these: Africa/Abidjan, Africa/Accra, Africa/Addis_Ababa, Africa/Algiers, Africa/Asmara, Africa/Bamako, Africa/Bangui, Africa/Banjul, Africa/Bissau … Usually UTC.
  --url         Address of the website.
  --cron        This server wakes the network every five minutes.
  --edition=2008 Sets up the original of 2008 instead of the new edition.

Each can also be a variable of the environment, such as COLLECTIVE_NAME. A database is recognised in DATABASE_URL.

Later, “php install.php repair” helps if the network has moved, if nobody can sign in, or if the database has changed.
```

<!-- /made -->

On hosts that hand over everything in variables, the network sets itself up with the first visit. It needs at least
`COLLECTIVE_NAME`, `COLLECTIVE_OWNER`, `COLLECTIVE_EMAIL`, `COLLECTIVE_PASSWORD` and `COLLECTIVE_URL`. If one of them is
missing, the page with the questions shows the others already filled in.

## Doing things in a terminal

Hosts with a terminal, often called "SSH" or "Terminal" in their panel, have a second way to do everything. In the
folder of the network:

    php collective.php help

<!-- made: commands -->

```
See something
  posts  a list; “help lists” names all of them
  posts --words=roses --sort=popular  filtered and sorted
  17  one idea, by its number, its address, or its title in quotation marks
  /manage/system  any page of the network, as a text

Do something
  post "The roses are out"  something new: post, article, sentence, photo …
  like 17  something with an idea; “help actions” names everything
  tag 17 18 --add=roses  with several at once
  undo  takes back what was done last

More
  as ada like 17  as somebody else
  posts as csv  in another form: numbers, archive, atom, book, csv, folders, geojson, html, ics, json, json_feed, kml, markdown, opml, rss, text, vcf, wordpress, workbook
  posts as numbers | php collective.php tag - --add=roses  “-” takes what the command before has found
  help post  every question of something

Without anything behind it, it asks what you want to do.
```

<!-- /made -->

What is missing is asked, one question at a time: `php collective.php event` asks for a name and for the time. The
commands are given as the owner of the network, with all rights; `as ada` in front does it as somebody else, with
theirs. They stand in the history like everything that is done on a page, and "undo" takes them back.

Files of the server can be used as answers: `--file=/home/ada/rose.jpg`. A hyphen stands for what the command before has
found or written: `php collective.php posts --words=roses as numbers | php collective.php tag - --add=roses`.

In a script, where nobody can be asked, a command ends with 0 if it has worked, and otherwise with 1 and the reason. `as
json` gives the answer to programs. In a container: `docker compose exec network php collective.php help`.

## Doing things with a program

Programs reach the network below `/api`, on every host, and nothing has to be switched on. Members make a key for each
program under "Settings", "Keys for programs"; who may do that is decided under "People", "Permissions", with the action
"Make a key".

    curl https://your-network.example/api/photos?tags=roses -H "Authorization: Bearer YOUR-KEY"
    curl https://your-network.example/api/do/publish -H "Authorization: Bearer YOUR-KEY" \
        -H "Content-Type: application/json" -d '{"kind": "post", "text": "Hello"}'

`https://your-network.example/api?as=text` explains the rest in plain words, and `/api` alone does so for programs that
understand OpenAPI. A key can be used 300 times in five minutes.

If a right key is answered as if none had been sent, the web server keeps the header "Authorization" to itself. The
rules that come with the network hand it on; behind other rules, or if the website has a password of the host in front
of it, send the key as `X-API-Key: YOUR-KEY` instead. Use https, because everybody on the way could read the key
otherwise.

## Work that is due regularly

Notices, e-mail, smaller pictures, imports and the like are done in the background while people use the network. That
works by itself on nearly every host.

If you want it to work when nobody is there as well, let your host start one command every five minutes. Under "Settings",
"System" you find it ready to copy, for a server that starts programs and for one that can only open an address. Where
to enter it is in [Where to click](#where-to-click), at "Regular work".

## E-mail

At first, letters are handed to the server itself. Many hosts allow that, but such letters often land among the unwanted
ones, and some hosts throw them away.

It is better to use a mailbox. Create one at your host, such as `hello@example.com`. Then open "Settings", "System",
"E-mail", choose "Settings for e-mail", and enter its address and password. The network finds the mail server by itself,
sends you a letter to try it, and only keeps the settings if that has worked. Accounts of other providers work in the
same way; some want a password of its own for programs.

So that others accept your letters, your domain should name the servers that may send for it (SPF) and sign what it
sends (DKIM). Most panels switch both on with one click, under "E-mail" and a name such as "Deliverability" or
"Authentication".

Hosts allow only so many letters per hour. The network sends 200, and keeps the rest for the next hour. The number is
among the settings for e-mail.

## Https

Get a certificate at your host; it is free nearly everywhere. If https works when you set up the network, the page moves
there by itself. Otherwise, open "Settings", "System" later: there is a button that switches the network to https. It
first looks whether the certificate is right, so that nobody is locked out. From then on, all old addresses lead to the
new ones.

If a service such as Cloudflare stands in front of your website, tell the network in which line it hands over the
address of the visitor: `'client_address_header' => 'CF-Connecting-IP'` in [the file with the
settings](#the-file-with-the-settings). Otherwise, all visitors would share one address, and somebody who tries out
passwords would stop everybody. A proxy on the same server, or in the next container, is recognised by itself.

## Large files

Files are sent in small parts, so the limits of PHP for uploads do not matter in a browser with scripts. The largest
file is 512 MB, or `max_upload_mb` in [the file with the settings](#the-file-with-the-settings). Without scripts, the
limits `upload_max_filesize` and `post_max_size` of PHP count.

Large pictures need memory: 256 MB as `memory_limit` are enough for photos from any phone.

## A new version

A network that was set up with the file `install.php` alone knows where the program is developed, and can get new
versions itself: under "Settings", "System", with one click. The setting "New versions of the program" says whether it
does so at once and by itself, only tells you, or does not look. What is new stands under "Help", "What is new". In a
terminal, `php collective.php update` does the same.

Nothing changes before all of the new version has arrived and PHP can read every file of it. If a file is damaged one
day, open `install.php` on your network: it offers to get the program anew. Contents and settings stay as they are.

If you have uploaded the program yourself, you upload new versions as well:

1. Make [a safe copy](#safe-copies).
2. Upload the files of the new version over the old ones. The folders `private` and `files` keep what is yours; no file
   of the new version replaces anything in them. One ZIP file that you unpack in the file manager of your host is the
   quickest way.
3. Open your network. The first page brings the data up to date, which usually takes less than a second.

The package that `build/package.php` makes has a list of its files, `collective/files.txt`. With it, the network looks
after itself while a new version arrives, however long that takes:

* From the moment when the new list is there until the last file has arrived, visitors are asked to come back in a few
  minutes. Under "Is it your network?", the page says which files are still missing.
* Files that came with the old version and are not needed any more are removed. A file that you have changed stays, and
  so does everything that you have added.
* If a file never arrives, the network goes on without it after half an hour, and says so under "Settings", "System".

Every day, and whenever you open "Settings", "System", the network compares its files with the list: is one missing, has
one been changed, is there one that nobody has published? In a terminal, `sha256sum --check --quiet
collective/files.txt` says the same.

## Safe copies

**Everything as one file.** Under "Export", the owner can choose the whole network: people, spaces, everything that
has been posted, comments, likes, files, settings and addresses. The file can be read with other programs, and a network
can be filled with it again, also on another host or with another database. Passwords and private messages are not in
it: people choose a new password with a letter.

**An exact copy.** Copy the folder `private`, the folder `files`, and the database if you use one. The safe copies that
your host makes every day contain all of that. If the data is in a file and you copy it by hand, do it while nobody is
writing, because a copy that is made in the middle of a change may not be whole.

## Moving, and getting back in

To move to another host, copy everything to it, also the folders `private` and `files`, and the database if you use one.
Then open the page `install.php` at the new address. It shows that the network has been set up, and what it can put
right. If the database is another one there, that and the new address are put right in one step:

<!-- made: repairs -->

* **The network has moved here.** It still sends everybody to its old address. From now on, it uses the one at which
  you are reading this.
* **I cannot sign in any more.** The owner of the network gets a new password. If a second step was needed for signing
  in, it is switched off.
* **The database has moved, or has a new password.** Enter only what has changed.

<!-- /made -->

Each of them asks for a code from the file `private/install-code.php`, which only you can open. So it helps you, and
nobody else. In a terminal, the same is `php install.php repair` with `--url`, `--password`, or the new values of the
database.

If somebody else was faster than you and has set up the network on your host, delete the folder `private` and open the
page again: it begins anew.

## The file with the settings

Nearly everything is set in the network itself. What has to be known before the data can be read is in the file
`private/config.php`. The network writes it. If you change it by hand, keep a copy: a missing comma stops everything,
until it is there again. Some hosts take up to a minute until they notice a change.

* `installed`, `started`: whether the network has been set up, and when that began.
* `edition`: which of the two is being set up here, `new` or `2008`. Later, the network itself knows it.
* `url`: its address. `earlier`: the addresses it had before, so that links in older posts still find their way.
* `folder`: the folder inside `private` with the data, the list of errors and unfinished work. Nobody can guess its
  name.
* `secret`: all keys are made from it. If it is lost, everybody has to sign in again, and whatever was kept encrypted,
  such as second steps for signing in and keys of other services, has to be set up again.
* `cron_key`: opens the address for the regular work.
* `db`: where the data is: `dsn`, `user`, `password`, and `prefix`, the first letters of the names of its tables.
* `mail`: how letters are sent: `transport` (`mail` is the server itself, `smtp` an account, `log` writes them into the
  file `path`, to try things out), `host`, `port`, `secure`, `user`, `password`, `from`, `per_hour`.
* `client_address_header`: the line in which a proxy hands over the address of the visitor, see [Https](#https).
* `max_upload_mb`: the largest file, usually 512. `max_image_side`: pictures that are longer than this many pixels are
  made smaller when they are uploaded, usually 2560.
* `debug`: with `true`, browsers load styles and scripts anew with each page, for people who change them.

These can also be handed over in the environment: `COLLECTIVE_CONFIG`, the path of this file, and `COLLECTIVE_FILES`,
the folder for uploads.

## When something does not work

First look at "Settings", "System". It checks the server every day, and says what is wrong and what to do about it. The
latest errors are at the bottom of that page, and in the file `error.log` in the folder with the data.

**Only the first page opens, all others are not found.** The web server does not pass addresses on to the network. See
[A web server of your own](#a-web-server-of-your-own).

**It says "Not all files are there yet".** The page names the files that are missing. If the upload is still going on,
wait until it has finished. Otherwise, upload everything once more; an FTP program can skip what is already there.

**It says "The settings of this website cannot be read".** Something is wrong in `private/config.php`, and the page says
in which line. Put the copy from before there again, or add what is missing: mostly a comma or a quotation mark.

**The page is empty, or shows only "500".** The version of PHP may be too old, or the host does not follow a line in the
file `.htaccess`. Look at the list of errors of your host.

**It says "The network cannot reach its data at the moment".** The database does not answer, or its password has
changed. See [Moving, and getting back in](#moving-and-getting-back-in).

**Nobody gets letters.** Under "Settings", "System", let the network send you one. See [E-mail](#e-mail).

**A large photo does not get smaller copies.** PHP does not have enough memory for it: set `memory_limit` to 256M.

**It asks for a code.** The upload was more than an hour ago. The page says in which file the code is.
