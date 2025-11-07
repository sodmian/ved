#!/bin/bash
set -e

git_credentials_file_created() {
  [[ -f $GIT_CREDENTIALS_FILE ]] && echo true || echo false
}

create_git_credentials_file() {
  touch "$GIT_CREDENTIALS_FILE"
}

init_git_config() {
  git config --global http.sslverify false
  git config --global credential.helper "store --file $GIT_CREDENTIALS_FILE"
}
