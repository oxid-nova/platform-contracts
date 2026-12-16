#!/usr/bin/env sh
# Runs bin/contracts-breaking inside the tools image, as CI does. Arguments are passed on.
set -eu

GATE=bin/contracts-breaking exec "$(dirname "$0")/pre-commit-check.sh" "$@"
