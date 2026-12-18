#!/usr/bin/env bash
set -euo pipefail

site=/var/www/joinly-simple-deploy
repo="$site/source.git"
remote=https://github.com/wabo822/Joinly.git
hostname=joinly.wangjiahan.com

exec 9>"$site/deploy.lock"
flock -n 9 || exit 0

if [[ ! -d "$repo" ]]; then
	git init --quiet --bare "$repo"
fi
git --git-dir="$repo" fetch --quiet --depth=1 --no-tags "$remote" refs/heads/main
revision=$(git --git-dir="$repo" rev-parse --verify 'FETCH_HEAD^{commit}')
release="$site/releases/$revision"
previous=$(readlink "$site/current")
if [[ "$previous" == "$release" ]]; then
	exit 0
fi

staging=$(mktemp -d "$site/.stage.XXXXXXXX")

activate() {
	ln -sfn -- "$1" "$staging/current"
	mv -Tf -- "$staging/current" "$site/current"
}

cleanup() {
	local result=$?
	if (( result != 0 )) && [[ $(readlink "$site/current") == "$release" ]]; then
		activate "$previous"
		printf 'Restored Joinly release %s after a failed health check.\n' "${previous##*/}" >&2
	fi
	rm -rf -- "$staging"
}

trap cleanup EXIT
trap 'exit 143' TERM
trap 'exit 130' INT

if [[ ! -d "$release" ]]; then
	mkdir -m 755 "$staging/site"
	git --git-dir="$repo" archive "$revision" | tar -xf - -C "$staging/site" --no-same-owner
	test -z "$(find "$staging/site" -type l -print -quit)"
	test -f "$staging/site/index.php"
	test -f "$staging/site/config.php"
	find "$staging/site" -type f -name '*.php' -exec php -n -l {} + >/dev/null
	mv -T -- "$staging/site" "$release"
fi

activate "$release"
for path in / /activites.php /forum.php; do
	status=$(curl --fail --silent --show-error --noproxy '*' --resolve "$hostname:443:127.0.0.1" \
		--connect-timeout 2 --max-time 8 --write-out '%{http_code}' -o "$staging/page.html" "https://$hostname$path")
	test "$status" = 200
	grep -qi '</html>' "$staging/page.html"
done

printf 'Deployed Joinly %s\n' "$revision"
# Keep the serving release and the previous one for rollback.
find "$site/releases" -mindepth 1 -maxdepth 1 -type d \
	! -name "$revision" ! -name "${previous##*/}" -exec rm -rf -- {} +
