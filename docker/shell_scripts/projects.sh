#!/bin/bash
set -e

# Sources
for source in ./docker/shell_scripts/projects/*.sh; do
  # shellcheck source=./docker/shell_scripts/projects/*.sh
  . "${source}"
done

LIST_OF_PROJECTS=("$DOCKER_FRONTEND_SERVICE" "$DOCKER_BACKEND_SERVICE" "$DOCKER_ERP_SERVICE")

get_num_of_existing_projects() {
  local count=0
  for project in "${LIST_OF_PROJECTS[@]}"; do
    if [[ $(project_dir_exists "$project") = true ]]; then
      ((count++))
    fi
  done
  echo "$count"
}

project_dir_exists() {
  local PROJECT_DIR=$1
  [[ -d "$ROOT_DIR/$PROJECT_DIR" ]] && echo true || echo false
}

overwrite_project_dir() {
  local PROJECT_DIR=$1

  echo -e "\n\033[93mПапка проекта \"$PROJECT_DIR\" уже существует!\033[0m\n"
  read -erp 'Выполнить повторное клонирование? (y/n): ' VALUE

  [[ ! $VALUE ]] && exit

  OVERWRITE_PROJECT_DIR=$([[ $VALUE = 'y' ]] && echo true || echo false)
}

remove_project_dir() {
  local PROJECT_DIR=$1
  sudo rm -rf "${ROOT_DIR:?}/$PROJECT_DIR"
}

clone_project() {
  local PROJECT_NAME=$1
  git clone --branch=develop "https://$GIT_HOST/$GIT_PROJECT_GROUP/$PROJECT_NAME.git" "$ROOT_DIR/$PROJECT_NAME"
}

project_cloning_process() {
  local PROJECT_DIR=$1

  HAS_PROJECT_DIR=$(project_dir_exists "$PROJECT_DIR")
  [[ $HAS_PROJECT_DIR = true ]] && overwrite_project_dir "$PROJECT_DIR"

  if [[ $HAS_PROJECT_DIR = false || $OVERWRITE_PROJECT_DIR = true ]]; then
    remove_project_dir "$PROJECT_DIR" && clone_project "$PROJECT_DIR"
  fi
}

init_project() {
  local PROJECT_DIR=$1

  project_cloning_process "$PROJECT_DIR"

  cd "$ROOT_DIR/$PROJECT_DIR"

  [[ -f package.json ]] && npm i && mkdir "$ROOT_DIR/$PROJECT_DIR/node_modules/.cache"
  [[ -f composer.json ]] && composer i --ignore-platform-reqs

  replace_project_env_file "$PROJECT_DIR" && fill_project_env_file "$PROJECT_DIR"
}

update_nginx_config_for_project() {
  local PROJECT_NAME=$1
  key=$(echo "$PROJECT_NAME" | cut -d'_' -f2 | tr '[:lower:]' '[:upper:]')

  local DOCKER_SERVICE="DOCKER_${key}_SERVICE"
  local PROJECT_HOST="${key}_HOST"
  local PROJECT_PORT="${key}_PORT"

  cd "$ROOT_DIR/$DOCKER_DIR/${!DOCKER_SERVICE}"
  export NGINX_HOST=${!PROJECT_HOST}
  export NGINX_PORT=${!PROJECT_PORT}
  write_nginx_config "'\$NGINX_HOST,\$NGINX_PORT'" 'nginx.local' "${!DOCKER_SERVICE}"
  copy_nginx_config_to_localhost 'nginx.local' "${!DOCKER_SERVICE}"

  if [[ -f "$ROOT_DIR/$DOCKER_DIR/${!DOCKER_SERVICE}/nginx.docker.template" ]]; then
    export DOCKER_HOST=${!DOCKER_SERVICE}
    write_nginx_config "'\$NGINX_HOST,\$DOCKER_HOST'" 'nginx.docker' "${!DOCKER_SERVICE}"
  fi
}
