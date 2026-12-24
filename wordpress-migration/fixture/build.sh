#!/usr/bin/env bash
# Builds the site inside its container. `make up` and `make reset` run it.

set -euo pipefail
cd /var/www/html

wp core install --quiet --skip-email --url=https://spallravel.example \
  --title='Spall & Ravel Associates' --admin_user=admin --admin_email=office@example.com \
  --admin_password=practice-only
wp theme activate --quiet spall-2014
wp plugin activate --quiet --all --exclude=polylang
wp redirection database install --quiet
wp --require=/fixture/seeder/command.php spall seed
# In 2024 the site gets a second language. Each step needs what the one before it switched on.
wp plugin activate --quiet polylang
wp --require=/fixture/seeder/command.php spall languages
wp --require=/fixture/seeder/command.php spall german
# In a run of its own: the rules for projects and offices need the permalinks already set.
wp rewrite flush --quiet
