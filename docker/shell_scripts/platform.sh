#!/bin/bash
set -e

get_os() {
  [[ $(is_win) ]] && echo 'Windows' || echo 'Linux'
}

get_linux_host_path() {
  echo '/etc/hosts'
}

get_win_host_path() {
  echo 'Windows\\System32\\drivers\\etc\\hosts'
}

is_win() {
  uname -a | grep -q microsoft-standard-WSL2 && echo true || echo false
}
