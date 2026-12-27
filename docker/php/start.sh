#!/bin/sh
# Docker reads files from Windows slowly, and vendor/ has thousands of them. So the
# app uses a copy inside Docker, made again when Composer has changed the original.
set -e

for file in installed.json autoload_static.php; do
    if ! cmp -s "/vendor-source/composer/$file" "vendor/composer/$file"; then
        echo "Copying vendor/ into Docker, about a minute..."
        find vendor -mindepth 1 -delete
        # The checked files last, so a copy that was stopped halfway is made again.
        tar -C /vendor-source --exclude=./composer/installed.json -cf - . | tar -C vendor -xf -
        cp /vendor-source/composer/installed.json vendor/composer/installed.json
        echo "vendor/ is ready."
        break
    fi
done

exec "$@"
