#!/usr/bin/env bash
# Installs php-parser into /tmp/phpcheck (needs registry.npmjs.org) and lists changed PHP files.
set -e
mkdir -p /tmp/phpcheck && cd /tmp/phpcheck && [ -d node_modules/php-parser ] || (npm init -y >/dev/null 2>&1 && npm i php-parser@3 --no-audit --no-fund --loglevel=error >/dev/null 2>&1)
cd - >/dev/null
(git diff --name-only; git ls-files --others --exclude-standard) | grep -E "\.php$" | sort -u > /tmp/phpcheck/files.txt
echo "listed $(wc -l < /tmp/phpcheck/files.txt) php files"
