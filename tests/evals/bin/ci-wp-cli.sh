#!/usr/bin/env sh
# wp-env volume mappings cannot mount into PHP conf.d; heavy WooCommerce wp eval needs more than 128M CLI default.
set -e
exec php -d memory_limit=512M "$(command -v wp)" "$@"