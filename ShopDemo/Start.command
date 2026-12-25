#!/bin/sh
set -eu

here=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
work=$(CDPATH= cd -- "$here/../.." && pwd)
homework="$HOME/Documents/ChatGPT/production"
runtime="$HOME/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/bin/node"

for root in "$work" "$homework"; do
  if [ -d "$root/.college-deps/shop/node_modules/express" ]; then
    NODE_PATH="$root/.college-deps/shop/node_modules"
    export NODE_PATH
    break
  fi
done

cd "$here"
if [ -x "$runtime" ]; then
  exec "$runtime" demo.cjs "${1:---open}"
elif command -v node >/dev/null 2>&1; then
  exec node demo.cjs "${1:---open}"
else
  printf '%s\n' 'Для локальной демонстрации нужен Node.js 24 с node:sqlite.'
  exit 1
fi
