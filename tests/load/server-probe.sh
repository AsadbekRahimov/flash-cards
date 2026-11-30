#!/bin/sh
# Server probe for the Octane container: where does the CPU of a request go BEFORE the application code?
#
# Run on the host of the stack. Nothing is restarted and no application data is written; the 401 step leaves one rate-limiter
# key of 127.0.0.1 in Redis for a minute.
#     sh tests/load/server-probe.sh                 # containers lf-api and lf-app (docker-compose.coolify.yml)
#     API=app-api FPM=app sh tests/load/server-probe.sh
#
# Why: the k6 run of 2026-11-29 measured ~59 ms of lf-api CPU per request and 12-22 ms even for a 401. The same requests through
# the same Octane worker on glibc PHP 8.5 (NTS) cost 5-10 times less (401: ~1 ms, /me: ~5 ms, review: ~15 ms), so most of the cost
# is the runtime, not the code. The three numbers below say which part of the runtime:
#   1. pure PHP speed of the Octane image (ZTS on musl) against the php-fpm image (NTS on musl): reference on glibc (NTS, Xeon 2.1 GHz) is ~350-450 ms;
#   2. CPU of the container per request of GET /up (no middleware of the api, no database) and of a 401;
#   3. whether the container is throttled or short of memory (cgroup), and the steal time of the vCPUs.

set -eu

# Coolify names containers <service>-<uuid>: find them by the compose service label unless a name is given.
find_container() { docker ps -q --filter "label=com.docker.compose.service=$1" | head -n 1; }
API="${API:-$(find_container lf-api)}"
FPM="${FPM:-$(find_container lf-app)}"
N="${N:-400}"
[ -n "$API" ] || { echo "No running lf-api container: pass API=<container name or id>" >&2; exit 1; }
docker exec "$API" test -r /sys/fs/cgroup/cpu.stat || { echo "No /sys/fs/cgroup/cpu.stat in $API (cgroup v1?): steps 2-3 need cgroup v2" >&2; exit 1; }

BENCH='<?php
$t = hrtime(true);
$a = [];
for ($i = 0; $i < 300000; $i++) { $a[] = ["id" => $i, "name" => "w".$i, "tags" => [$i % 7, $i % 11]]; }
$s = 0;
foreach ($a as $row) { $s += strlen($row["name"]) + array_sum($row["tags"]); }
$m = array_map(static fn (array $r): string => md5($r["name"]), array_slice($a, 0, 100000));
usort($m, static fn (string $x, string $y): int => strcmp($x, $y));
$o = [];
for ($i = 0; $i < 200000; $i++) { $c = new stdClass; $c->v = $i; $o[$i % 5000] = $c; }
$j = json_decode(json_encode(array_slice($a, 0, 50000)), true);
printf("%s %s: %.0f ms\n", PHP_VERSION, PHP_ZTS ? "ZTS" : "NTS", (hrtime(true) - $t) / 1e6);
'

echo "== 1. Pure PHP speed (lower is better; glibc NTS reference: ~350-450 ms on a Xeon 2.1 GHz)"
for c in "$API" "${FPM:-lf-app}"; do
    if docker inspect "$c" >/dev/null 2>&1; then
        for run in 1 2 3; do
            printf '%s  ' "$c"
            printf '%s' "$BENCH" | docker exec -i "$c" php -d opcache.enable_cli=1
        done
    else
        echo "$c: no such container (set API= / FPM=)"
    fi
done

cpu_usec() { docker exec "$API" sh -c "sed -n 's/^usage_usec //p' /sys/fs/cgroup/cpu.stat"; }

per_request() {
    # $1 label, $2 path, $3 requests. Idle CPU of the container over the same time is subtracted.
    idle0=$(cpu_usec); sleep 5; idle1=$(cpu_usec)
    idle_per_s=$(( (idle1 - idle0) / 5 ))
    t0=$(date +%s%N); c0=$(cpu_usec)
    docker exec "$API" sh -c "i=0; while [ \$i -lt $3 ]; do curl -s -o /dev/null -H 'Accept: application/json' http://127.0.0.1:8000$2; i=\$((i+1)); done"
    c1=$(cpu_usec); t1=$(date +%s%N)
    wall_ms=$(( (t1 - t0) / 1000000 ))
    busy=$(( c1 - c0 - idle_per_s * wall_ms / 1000 ))
    echo "$1: $(( busy / $3 )) usec CPU per request ($3 requests in ${wall_ms} ms; curl itself is inside the number: ~1500-3000 usec)"
}

echo
echo "== 2. CPU of $API per request, one at a time"
per_request "GET /up (no api middleware, no database)" /up "$N"
# 50: the limiter of unauthorized requests answers 429 after 60 a minute.
per_request "GET /api/twa/me without a token (401)   " /api/twa/me 50

echo
echo "== 3. Limits and pressure of $API"
docker exec "$API" sh -c 'echo "cpu.max: $(cat /sys/fs/cgroup/cpu.max 2>/dev/null)"; grep -E "nr_throttled|throttled_usec" /sys/fs/cgroup/cpu.stat; echo "memory.max: $(cat /sys/fs/cgroup/memory.max)  memory.current: $(cat /sys/fs/cgroup/memory.current)"; echo "memory.events: $(tr "\n" " " < /sys/fs/cgroup/memory.events)"; echo "libc: $(ldd --version 2>&1 | head -n 1)"; echo "workers: ${OCTANE_WORKERS:-?}  GOMEMLIMIT: ${GOMEMLIMIT:-unset}"'
docker exec "$API" php -i | grep -E '^(opcache.enable|opcache.jit|zend.assertions|Thread Safety)' || true
echo "host: $(nproc) CPUs; steal since boot: $(awk '/^cpu /{printf "%.1f%%", 100*$9/($2+$3+$4+$5+$6+$7+$8+$9)}' /proc/stat)"

cat <<'EOF'

How to read it
- Step 1, lf-api several times slower than the glibc reference, or clearly slower than lf-app: the ZTS build on musl is the cost.
  FrankenPHP's own advice is a glibc image for production (Debian variant of dunglas/frankenphp) - docs/21 §3.1.
- Step 1 slow in BOTH containers: the vCPUs themselves are slow or stolen (see "steal") - a hosting matter, not the code.
- Step 2, GET /up far above ~3000 usec: the cost sits in FrankenPHP / Octane around the application, not in its middleware.
- Step 3, nr_throttled growing or memory.events "high"/"max" non-zero: the container limit is the brake - raise API_MEM_LIMIT.
EOF
