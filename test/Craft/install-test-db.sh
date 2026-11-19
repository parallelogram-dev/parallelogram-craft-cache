#!/usr/bin/env bash
# Installs Craft for the Cache plugin's Craft suite: a separate install under
# the pca_ table prefix in the craft_images_test database, from the sandbox's
# project config. Run from the sandbox project. The suite's bootstrap installs
# the plugin itself, without writing to the sandbox's project config files.
# The site name matches the sandbox's project config, so installing doesn't
# rewrite its YAML. The admin account is never used, so its password is
# random and not kept.
set -euo pipefail

export CRAFT_DB_DATABASE="${CRAFT_TEST_DB_DATABASE:-craft_images_test}"
export CRAFT_DB_TABLE_PREFIX="pca_"
export CRAFT_APP_ID="parallelogram-cache-tests"

if php craft install/check | grep -q "Craft is installed"; then
    echo "The Cache test install is already there."
    exit 0
fi

php craft install/craft \
    --interactive=0 \
    --username=tester \
    --email=tester@example.test \
    --password="$(openssl rand -hex 24)" \
    --site-name="Parallelogram Images tests" \
    --site-url="http://localhost" \
    --language=en
