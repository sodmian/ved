#!/bin/bash
set -e

replace_project_env_file() {
  local PROJECT_DIR=$1

  local ENV_EXAMPLE_FILE="$ROOT_DIR/$PROJECT_DIR/.env.example"
  local ENV_FILE="$ROOT_DIR/$PROJECT_DIR/.env"

  [[ -f $ENV_EXAMPLE_FILE ]] && cp "$ENV_EXAMPLE_FILE" "$ENV_FILE"
}

fill_project_env_file() {
  local PROJECT_DIR=$1

  if [[ $PROJECT_DIR = "$DOCKER_ERP_SERVICE" ]]; then
    sed -i -e "s/\('DBHost'.*'\).*\('.*\)/\1$DB_HOST\2/" \
      -e "s/\('UserName'.*'\).*\('.*\)/\1$DB_USERNAME\2/" \
      -e "s/\('Password'.*'\).*\('.*\)/\1$DB_PASSWORD\2/" \
      -e "s|\('site_name'.*'\).*\('.*\)|\1http://$ERP_HOST/\2|" "$ROOT_DIR/$PROJECT_DIR/lib/dbdata.php"
  else
    # shellcheck source=/dev/null
    . "$ROOT_DIR/$DOCKER_DIR/$PROJECT_DIR/.env"

    while read -r line; do
      if [[ $line =~ ^[[:alpha:]_]+=.+ ]]; then
        key=${line%=*}
        value=${!key}

        sed -i "s|^\($key=\).*|\1$value|" "$ROOT_DIR/$PROJECT_DIR/.env"
      fi
    done <"$ROOT_DIR/$DOCKER_DIR/$PROJECT_DIR/.env"

    if [[ $PROJECT_DIR = "$DOCKER_BACKEND_SERVICE" ]]; then
      php "$ROOT_DIR/$PROJECT_DIR/artisan" key:generate && php "$ROOT_DIR/$PROJECT_DIR/artisan" jwt:secret
    fi
  fi
}
