#!/bin/bash
set -e

CLONING_PROJECTS_AND_DOCKER_UP="Клонировать проекты, создать и запустить контейнеры Docker"
DOCKER_UP='Создать и запустить контейнеры Docker'
DOCKER_DOWN='Остановить и удалить контейнеры, сети Docker'
DOCKER_START='Запустить контейнеры Docker'
DOCKER_STOP='Остановить контейнеры Docker'
DOCKER_DOWN_WITH_RMI_V_OPTIONS="Остановить и удалить контейнеры, сети, а также тома и образы Docker"
CLONING_PROJECTS="Клонировать проекты"
DELETING_PROJECTS="Удалить проекты"
RESTORE_DATABASE='Восстановить базу данных из резервной копии'
SET_PROJECT_ENV_VARS="Обновить переменные окружения проектов"
UPDATE_NGINX_CONFIG_FOR_PROJECTS="Обновить конфигурации Nginx для проектов"

menu_options=()

get_menu_options() {
  local NUM_OF_EXISTING_PROJECTS=$1
  local NUM_OF_DOCKER_CONTAINERS=$2
  local NUM_OF_DOCKER_CONTAINERS_CREATED=$3
  local NUM_OF_DOCKER_CONTAINERS_RUNNING=$4

  # Не все проекты клонированы
  if [[ NUM_OF_EXISTING_PROJECTS -lt ${#LIST_OF_PROJECTS[*]} ]]; then
    if [[ NUM_OF_DOCKER_CONTAINERS_CREATED -lt NUM_OF_DOCKER_CONTAINERS ]]; then # Не все контейнеры созданы
      menu_options+=("$CLONING_PROJECTS_AND_DOCKER_UP" "$CLONING_PROJECTS")
    elif [[ NUM_OF_DOCKER_CONTAINERS_RUNNING -lt NUM_OF_DOCKER_CONTAINERS ]]; then # Не все контейнеры запущены
      menu_options+=("$CLONING_PROJECTS" "$DOCKER_DOWN" "$DOCKER_DOWN_WITH_RMI_V_OPTIONS")
    else
      menu_options+=("$CLONING_PROJECTS" "$DOCKER_STOP" "$DOCKER_DOWN" "$DOCKER_DOWN_WITH_RMI_V_OPTIONS")
    fi
  else
    if [[ NUM_OF_DOCKER_CONTAINERS_CREATED -lt NUM_OF_DOCKER_CONTAINERS ]]; then # Не все контейнеры созданы
      menu_options+=("$DOCKER_UP" "$DELETING_PROJECTS")
    elif [[ NUM_OF_DOCKER_CONTAINERS_RUNNING -lt NUM_OF_DOCKER_CONTAINERS ]]; then # Не все контейнеры запущены
      menu_options+=("$DOCKER_START" "$DOCKER_DOWN" "$DOCKER_DOWN_WITH_RMI_V_OPTIONS" "$DELETING_PROJECTS")
    else
      menu_options+=(
        "$DOCKER_STOP"
        "$DOCKER_DOWN"
        "$DOCKER_DOWN_WITH_RMI_V_OPTIONS"
        "$DELETING_PROJECTS"
        "$RESTORE_DATABASE"
      )
    fi

    menu_options+=("$SET_PROJECT_ENV_VARS" "$UPDATE_NGINX_CONFIG_FOR_PROJECTS")
  fi
}

show_menu() {
  PS3='Выберите один из пунктов: '

  select opt in "${menu_options[@]}"; do
    case $opt in
    "$DOCKER_UP" | "$CLONING_PROJECTS" | "$CLONING_PROJECTS_AND_DOCKER_UP")
      if [[ $opt = "$CLONING_PROJECTS" || $opt = "$CLONING_PROJECTS_AND_DOCKER_UP" ]]; then
        # Git
        [[ $(git_credentials_file_created) = false ]] && create_git_credentials_file

        init_git_config

        # Projects
        for project in "${LIST_OF_PROJECTS[@]}"; do
          show_status_msg "Clone $project project" 'START'
          init_project "$project"
          show_status_msg "Clone $project project" 'DONE'
        done
      fi

      if [[ $opt = "$DOCKER_UP" || $opt = "$CLONING_PROJECTS_AND_DOCKER_UP" ]]; then
        # Nginx
        show_status_msg 'Write Nginx config' 'START'
        for project in "${LIST_OF_PROJECTS[@]}"; do
          update_nginx_config_for_project "$project"
        done
        nginx_restart
        show_status_msg 'Write Nginx config' 'DONE'

        # Docker Compose
        DOCKER_COMPOSE_INSTALLED_VERSION=$(get_docker_compose_ver)

        if [[ $DOCKER_COMPOSE_INSTALLED_VERSION != "$DOCKER_COMPOSE_VERSION" ]]; then
          show_status_msg 'Install Docker Compose' 'START'
          install_docker_compose
          show_status_msg "$(docker compose version)" 'DONE'
        fi

        show_status_msg 'Create and start containers' 'START'
        docker_up
        show_status_msg 'Create and start containers' 'DONE'

        # Notification
        local host_path=''
        if [[ $(get_os) = 'Windows' ]]; then
          host_path=$(get_win_host_path)
        else
          host_path=$(get_linux_host_path)
        fi

        show_msg_about_adding_host "$(get_os)" "$host_path"
      fi
      break
      ;;
    "$DOCKER_DOWN" | "$DOCKER_DOWN_WITH_RMI_V_OPTIONS")
      local options=''
      local msg='Stop and remove containers, networks'

      if [[ $opt = "$DOCKER_DOWN_WITH_RMI_V_OPTIONS" ]]; then
        options='--rmi all -v'
        msg+=", volumes, and images"
      fi

      show_status_msg "$msg" 'START'
      docker_down "$options"
      show_status_msg "$msg" 'DONE'
      break
      ;;
    "$DOCKER_START")
      show_status_msg 'Start services' 'START'
      docker_start
      show_status_msg 'Start services' 'DONE'
      break
      ;;
    "$DOCKER_STOP")
      show_status_msg 'Stop services' 'START'
      docker_stop
      show_status_msg 'Stop services' 'DONE'
      break
      ;;
    "$DELETING_PROJECTS")
      for project in "${LIST_OF_PROJECTS[@]}"; do
        show_status_msg "Delete $project project" 'START'
        remove_project_dir "$project"
        remove_nginx_config_from_localhost "$project"
        show_status_msg "Delete $project project" 'DONE'
      done
      break
      ;;
    "$RESTORE_DATABASE")
      read -erp "Укажите путь к файлу: " DUMP_FILE

      if [[ -f $DUMP_FILE ]]; then
        show_status_msg 'Restore a database from a backup' 'START'
        show_loading_msg &
        restore_database
        remove_loading_msg
        show_status_msg 'Restore a database from a backup' 'DONE'
      fi
      break
      ;;
    "$SET_PROJECT_ENV_VARS")
      show_status_msg 'Update project environment variables' 'START'
      for project in "${LIST_OF_PROJECTS[@]}"; do
        replace_project_env_file "$project" && fill_project_env_file "$project"
      done
      show_status_msg 'Update project environment variables' 'DONE'
      break
      ;;
    "$UPDATE_NGINX_CONFIG_FOR_PROJECTS")
      show_status_msg 'Update Nginx config' 'START'
      for project in "${LIST_OF_PROJECTS[@]}"; do
        update_nginx_config_for_project "$project"
      done
      nginx_restart
      show_status_msg 'Update Nginx config' 'DONE'
      break
      ;;
    *) exit ;;
    esac
  done
}
