#!/bin/sh
set -eu

if [ "$#" -gt 0 ] && { [ "$1" = "/usr/bin/supervisord" ] || [ "$1" = "supervisord" ]; }; then
    if [ -z "$PORT" ]; then PORT=8080; fi
    export PORT
    envsubst '$PORT' < /etc/nginx/templates/default.conf.template > /etc/nginx/conf.d/aolms.conf
fi

exec "$@"