#!/usr/bin/env bash
# Usage: run.sh <plugin checkout> <output dir>
set -u -o pipefail

[ $# -eq 2 ] || { echo "Usage: $0 <plugin checkout> <output dir>" >&2; exit 64; }
checkout=$(cd "$1" && pwd -P) || exit
psalm=$checkout/vendor/bin/psalm
[ -x "$psalm" ] || { echo "Missing $psalm, run composer install" >&2; exit 1; }
mkdir -p "$2" && out=$(cd "$2" && pwd -P) || exit
corpus=${PSALM_WP_CORPUS:-${XDG_CACHE_HOME:-$HOME/.cache}/psalm-plugin-wordpress-corpus}
mkdir -p "$corpus" && corpus=$(cd "$corpus" && pwd -P) || exit

# The paths go into the XML config and into patterns unescaped.
case $checkout$out$corpus in
    *[!A-Za-z0-9_./-]*) echo "Unsupported character in a path: $checkout $out $corpus" >&2; exit 1 ;;
esac

: > "$out/issues.txt" || exit
status=0
while read -r repo sha; do
    name=${repo#*/}
    dir=$corpus/$name-$sha

    if [ ! -d "$dir" ]; then
        tmp=$(mktemp -d "$corpus/tmp.XXXXXX") || exit
        if ! { git -C "$tmp" init -q \
            && git -C "$tmp" fetch -q --depth 1 "https://github.com/$repo" "$sha" \
            && git -C "$tmp" checkout -q FETCH_HEAD; }; then
            rm -rf "$tmp"
            echo "Cannot fetch $repo $sha" >&2
            exit 1
        fi
        [ -d "$dir" ] || mv "$tmp" "$dir"
        rm -rf "$tmp"
    fi

    {
        echo '<?xml version="1.0"?>'
        echo '<psalm errorLevel="1" findUnusedCode="false" resolveFromConfigFile="false">'
        echo "<projectFiles><directory name=\"$dir\"/><ignoreFiles>"
        find "$dir" -type d \( -name vendor -o -name node_modules -o -name tests -o -name test -o -name phpunit \) \
            -prune -exec printf '<directory name="%s"/>\n' {} \;
        echo '</ignoreFiles></projectFiles>'
        echo '<plugins><pluginClass class="PsalmWordPress\Plugin"/></plugins></psalm>'
    } > "$out/$name.xml"

    # The corpus has no vendor directory: the checkout is the root, so its autoloader loads the plugin.
    # One thread, because several report different hooks from run to run (#100).
    "$psalm" --root="$checkout" -c "$out/$name.xml" --threads=1 --no-cache --no-progress --output-format=json \
        > "$out/$name.json" 2> "$out/$name.log" < /dev/null
    code=$?

    # Psalm exits with 0 or 2 after a complete analysis.
    if { [ $code -eq 0 ] || [ $code -eq 2 ]; } && jq -e 'type == "array"' "$out/$name.json" > /dev/null 2>&1; then
        # Messages have corpus paths relative to the checkout, so they are replaced with any prefix.
        jq -r --arg name "$name" --arg sha "$sha" --arg checkout "$checkout" '.[]
            | "\(.file_path):\(.line_from) \(.type): \(.message | gsub("\n"; " "))"
            | gsub("[^ \u0027]*/\($name)-\($sha)"; $name) | split($checkout) | join("<checkout>")' \
            "$out/$name.json" >> "$out/issues.txt" || exit
        echo "$name: $(jq length "$out/$name.json") issues"
    else
        echo "$name:0 CRASH: Psalm exit code $code" >> "$out/issues.txt"
        echo "$name: CRASH, Psalm exit code $code, see $out/$name.log and $out/$name.json" >&2
        status=1
    fi
done <<'EOF'
woocommerce/action-scheduler 67fb3c3630fe20b427eb12d8589f14fde8254832
Yoast/duplicate-post d544992ce2be0d26d1046f6e059c0a1a120f19fb
wp-cli/entity-command d94bd6b5b824ce2337898cf1d6b1a0e1bd0ae6ba
WordPress/performance 64e60b33bb0cbfdfd4fd0b292becd3d8b6b89403
johnbillion/query-monitor a50627730fa80ec7e68cf34fd5afa068a02c1fcc
WordPress/two-factor 244e4d86e280d3887615c0e7786de17b5db81243
johnbillion/user-switching d2f40d5c4f9fcaad3a4c3f08b7f8d5be488ff34f
WordPress/wordpress-importer 2fd6589b4db2e1551ea7826f1ebe2dcc3db9f362
EOF

LC_ALL=C sort -o "$out/issues.txt" "$out/issues.txt" || exit
sed -E 's/^[^:]*:[0-9]+ ([A-Za-z]+):.*/\1/' "$out/issues.txt" | LC_ALL=C sort | uniq -c | LC_ALL=C sort -k1,1nr -k2 > "$out/types.txt" || exit
exit $status
