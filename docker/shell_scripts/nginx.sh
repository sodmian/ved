#!/bin/bash
set -e

write_nginx_config() {
  local VARIABLES=$1
  local CONFIG_NAME=$2
  envsubst "$VARIABLES" <"$CONFIG_NAME.template" >"$CONFIG_NAME.conf"
}

copy_nginx_config_to_localhost() {
  local CONFIG_NAME=$1
  local CONFIG_NAME_FOR_LOCALHOST=$2
  sudo cp "$CONFIG_NAME.conf" "/etc/nginx/conf.d/$CONFIG_NAME_FOR_LOCALHOST.conf"
}

remove_nginx_config_from_localhost() {
  local CONFIG_NAME=$1
  sudo rm "/etc/nginx/conf.d/$CONFIG_NAME.conf"
}

nginx_restart() {
  sudo service nginx restart
}
