#!/bin/bash
set -e

LOADING_MSG='Loading'
MAX_NUM_OF_POINTS_IN_LOADING_MSG=3

clear_loading_msg_line() {
  local backspace=''
  local space=''

  for ((i = 0; i < ${#LOADING_MSG} + MAX_NUM_OF_POINTS_IN_LOADING_MSG; i++)); do
    backspace+='\b'
    space+=' '
  done

  echo -ne "${backspace}${space}${backspace}"
}

show_loading_msg() {
  local DELAY=1

  while true; do
    echo -n "$LOADING_MSG"

    for ((i = 0; i < MAX_NUM_OF_POINTS_IN_LOADING_MSG; i++)); do
      sleep $DELAY
      echo -n '.'
      sleep $DELAY
    done

    clear_loading_msg_line
  done
}

remove_loading_msg() {
  clear_loading_msg_line
  kill $!
}

show_welcome_msg() {
  echo && printf '\033[91m*%.0s' {1..47}
  echo && printf '*%45s*' ''
  echo && printf "\033[91m*\033[0m%11s$WELCOME_MSG%11s\033[91m*"
  echo && printf '*%45s*' ''
  echo && printf '\033[91m*\033[0m%.0s' {1..47}
  echo && echo
}

show_status_msg() {
  local MSG=$1
  local status=$2

  [[ $status = 'START' ]] && status="\033[34m$status\033[0m" && echo
  [[ $status = 'DONE' ]] && status="\033[92m$status\033[0m"

  echo -e "$MSG... $status"
}

show_msg_about_adding_host() {
  local OS=$1
  local HOST_PATH=$2

  echo &&
    echo -e "\033[93mДля того чтобы добавить новые хосты в $OS, откройте файл \"$HOST_PATH\"" &&
    echo -e "в вашем текстовом редакторе и вставьте следующую строку:\033[0m\n"

  echo -n "127.0.0.1"
  for project in "${LIST_OF_PROJECTS[@]}"; do
    key=$(echo "$project" | cut -d'_' -f2 | tr '[:lower:]' '[:upper:]')
    local PROJECT_HOST="${key}_HOST"

    echo -n " ${!PROJECT_HOST}"
  done && echo && echo
}
