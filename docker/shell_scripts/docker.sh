#!/bin/bash
set -e

get_num_of_docker_containers() {
  local NUM_OF_GROUP=1
  NUM_OF_CONTAINERS=$(docker compose -f "$ROOT_DIR/$DOCKER_DIR/$COMPOSE_FILE" config | grep -c container_name)
  echo "$((NUM_OF_GROUP + NUM_OF_CONTAINERS))"
}

get_num_of_docker_containers_created() {
  docker compose -f "$ROOT_DIR/$DOCKER_DIR/$COMPOSE_FILE" ps | wc -l
}

get_num_of_docker_containers_running() {
  docker compose -f "$ROOT_DIR/$DOCKER_DIR/$COMPOSE_FILE" ps --status running | wc -l
}

docker_start() {
  sudo docker compose -f "$ROOT_DIR/$DOCKER_DIR/$COMPOSE_FILE" start
}

docker_stop() {
  sudo docker compose -f "$ROOT_DIR/$DOCKER_DIR/$COMPOSE_FILE" stop
}

docker_up() {
  sudo docker compose -f "$ROOT_DIR/$DOCKER_DIR/$COMPOSE_FILE" -p "$COMPOSE_PROJECT_NAME" up -d
}

docker_down() {
  local OPTIONS=$1
  # shellcheck disable=SC2086
  sudo docker compose -f "$ROOT_DIR/$DOCKER_DIR/$COMPOSE_FILE" down $OPTIONS
}

get_docker_compose_ver() {
  docker compose version 2>/dev/null | sed 's/.*v\([0-9.]*\)$/\1/'
}

install_docker_compose() {
  sudo apt update
  sudo rm -f /usr/local/bin/docker-compose
  curl -L "https://github.com/docker/compose/releases/download/$DOCKER_COMPOSE_VERSION/docker-compose-$(uname -s)-$(uname -m)" >docker-compose
  sudo chmod +x docker-compose
  sudo mv docker-compose /usr/local/bin
}

restore_database() {
  DOCKER_CONTAINER=$(docker compose -f "$ROOT_DIR/$DOCKER_DIR/$COMPOSE_FILE" ps -q "$DOCKER_DB_SERVICE")
  docker exec -i "$DOCKER_CONTAINER" mysql -u"$DB_USERNAME" -p"$DB_PASSWORD" <"$DUMP_FILE" || error_exit
}
