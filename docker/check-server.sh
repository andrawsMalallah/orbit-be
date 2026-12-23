#!/usr/bin/env bash
# Used by .github/workflows/server-check.yml against a running container named "api".
set -euo pipefail

base_url=http://localhost:10000
work_dir=$(mktemp -d)

expect() {
    local description=$1 expected=$2 actual=$3

    if [ "$expected" != "$actual" ]; then
        echo "FAILED: $description (expected '$expected', got '$actual')"
        exit 1
    fi
    echo "ok: $description"
}

status_of() {
    curl --silent --output /dev/null --write-out '%{http_code}' \
        --header 'Accept: application/json' "$@"
}

expect 'PHP version' 8.4.28 "$(docker exec api php -r 'echo PHP_VERSION;')"
expect 'does not run as root' www-data "$(docker exec api whoami)"
expect 'home goes to the site' 302 "$(status_of "$base_url/")"
expect 'public projects' 200 "$(status_of "$base_url/api/projects")"
expect 'missing project' 404 "$(status_of "$base_url/api/projects/none")"
expect 'hidden files' 404 "$(status_of "$base_url/.env")"
expect 'PHP version is not shown' 0 "$(curl --silent --head "$base_url/api/projects" | grep -ci 'x-powered-by' || true)"

token=$(curl --silent --request POST "$base_url/api/admin/login" \
    --header 'Accept: application/json' --header 'CF-Connecting-IP: 198.51.100.1' \
    --data-urlencode 'email=admin@gmail.com' --data-urlencode 'password=11111111' \
    | jq --raw-output .token)

# Creates a project with a thumbnail, and a cover image when a second picture is given.
save_project() {
    local slug
    slug="check-$(date +%s%N)"
    status_of --request POST "$base_url/api/admin/projects" --header "Authorization: Bearer $token" \
        --form name=Check --form "slug=$slug" --form status=live \
        --form "thumbnail=@$1;type=image/png" ${2:+--form "cover_image=@$2;type=image/png"}
}

# A real 1x1 PNG followed by filler, to reach an exact size.
make_picture() {
    echo 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' \
        | base64 --decode > "$2"
    truncate --size "$1" "$2"
}

make_picture 5M "$work_dir/five.png"
make_picture 5500K "$work_dir/over-five.png"
make_picture 9M "$work_dir/nine.png"
make_picture 13M "$work_dir/thirteen.png"
expect '5 MB picture is accepted' 201 "$(save_project "$work_dir/five.png")"
expect 'two 5 MB pictures are accepted' 201 "$(save_project "$work_dir/five.png" "$work_dir/five.png")"
expect '5.4 MB picture is refused' 422 "$(save_project "$work_dir/over-five.png")"
expect '9 MB picture is refused' 422 "$(save_project "$work_dir/nine.png")"
expect '13 MB picture is refused' 413 "$(save_project "$work_dir/thirteen.png")"

picture=$(docker exec api sh -c 'ls storage/app/public/uploads | head -n 1')
expect 'picture can be opened' 200 "$(status_of "$base_url/storage/uploads/$picture")"

docker exec api sh -c 'echo "<?php echo 1 + 1;" > storage/app/public/uploads/script.php'
expect 'script in uploads does not run' 404 "$(status_of "$base_url/storage/uploads/script.php")"

for attempt in 1 2 3 4 5 6; do
    last_status=$(status_of --request POST "$base_url/api/admin/login" \
        --header 'CF-Connecting-IP: 203.0.113.5' --header "X-Forwarded-For: 192.0.2.$attempt" \
        --data-urlencode "email=person$attempt@example.com" --data-urlencode 'password=wrong')
done
expect 'forged address does not avoid the login limit' 429 "$last_status"

# 500 requests, 20 at a time: far more than this site will see.
failed_requests=$(seq 500 | xargs -P 20 -I{} curl --silent --max-time 30 --output /dev/null \
    --write-out '%{http_code}\n' "$base_url/api/projects" | grep -vc '^200$' || true)
expect 'busy period without errors' 0 "$failed_requests"
expect 'never ran out of memory' false "$(docker inspect --format '{{.State.OOMKilled}}' api)"

echo "Memory after the busy period: $(docker stats --no-stream --format '{{.MemUsage}}' api)"
