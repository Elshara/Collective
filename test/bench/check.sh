#!/bin/bash
# Runs the tests side by side, as many as this computer has the programs for, and says in one line each how they went.
#
#     bash test/bench/check.sh           everything: before every save (about a minute)
#     bash test/bench/check.sh quick     only the examples, the names and the documents (about ten seconds)
#     bash test/bench/check.sh tests     everything but the web servers, and with the smallest PHP too: what GitHub does
#
# What failed is shown; the complete answers are in $BENCH/out.
cd "$(dirname "$0")/../.." || exit 1
PORT=${BASE_PORT:-33306}
OUT=${BENCH:-/tmp/collective-bench}/out; mkdir -p "$OUT"; rm -f "$OUT"/*.txt
bad=0; names=(); pids=()
run() { local name=$1; shift; names+=("$name"); ("$@" > "$OUT/$name.txt" 2>&1) & pids+=($!); }
later() { sleep "$1"; shift; "$@"; }
# On the data base server, with tables of its own for each test: base PREFIX command …
base() { local prefix=$1; shift; TEST_PREFIX=$prefix TEST_DSN="mysql:host=127.0.0.1;port=$PORT;dbname=site;charset=utf8mb4" TEST_USER=site TEST_PASSWORD=sitepw "$@"; }

for f in $(git ls-files -mo --exclude-standard | grep '\.php$' | grep -v '^test/words/'); do [ -f "$f" ] && { php -d short_open_tag=1 -l "$f" 2>&1 | grep -v '^No syntax' && bad=1; }; done
for f in $(git ls-files -mo --exclude-standard | grep '^collective/.*\.js$'); do [ -f "$f" ] && { node --check --input-type=module < "$f" || bad=1; }; done

for n in 1 2 3 4; do run "words-$n" php test/words.php --part=$n/4; done
run needs php test/needs.php
run docs php build/docs.php --check
run runtime php test/runtime/run.php
if [ "$1" != quick ]; then
    HAS_BASE=$(PORT=$PORT php -r 'try { new PDO("mysql:host=127.0.0.1;port=" . getenv("PORT") . ";dbname=site", "site", "sitepw"); echo 1; } catch (Throwable $e) { }')
    run move php test/move.php
    run rights php test/rights.php
    run rights-other php test/rights.php --seed=$((RANDOM + 1))
    for part in kinds:1/2 kinds:2/2 actions; do run "forms-${part//[:\/]/-}" php test/forms.php --part=$part; done
    for part in suggested asked; do run "examples-$part" php test/examples.php --part=$part; done
    for who in guest ada cora olivia; do run "listen-$who" php test/listen.php --as=$who; done
    if [ "$HAS_BASE" ]; then
        for n in 1 2 3 4; do run "words-base-$n" base unit_ php test/words.php --part=$n/4; done
        run move-base base move_ php test/move.php
        run rights-base base rights_ php test/rights.php --rounds=4
        run install later 14 base unit_ php test/install.php
    else echo "Without a data base server: bash test/bench/start.sh starts one"; run install later 14 php test/install.php; fi
    if [ "$1" = tests ]; then run listen-small php -n -d memory_limit=512M -d extension=mbstring -d extension=pdo -d extension=pdo_sqlite -d extension=ctype test/listen.php
    else run servers later 26 php test/servers.php; fi
fi
for i in "${!pids[@]}"; do wait "${pids[$i]}" || { bad=1; echo "=== ${names[$i]}"; grep -A8 -E 'FAILED|Fatal|problem' "$OUT/${names[$i]}.txt" | cut -c1-400 | head -30; }; done
for name in "${names[@]}"; do printf '%-14s %s\n' "$name" "$(tail -n 1 "$OUT/$name.txt" | cut -c1-160)"; done
[ $bad = 0 ] && echo "All is well" || { echo "SOMETHING IS WRONG"; exit 1; }
