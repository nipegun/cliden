#!/bin/bash

set -euo pipefail

cLogFile="/root/webapp-install.log"
cCredFile="/root/webapp-credentials.txt"
cAppUser="cliden"
cAppBase="/opt/cliden"
cWebDir="${cAppBase}/webapp"
cCfgDir="${cAppBase}/config"
cDefaultCoreRepoUrl="https://github.com/nipegun/cliden.git"
cDefaultRepoUrl="https://github.com/nipegun/cliden-modules"

vCoreRepoUrl="${cDefaultCoreRepoUrl}"
vCoreBranch="main"
vSrcDir=""
vCountryModule=""
vModulesSource=""
vSkipCountry="0"
vSkipPackages="0"
vTempSql=""
vTempRepoDir=""

fDetectLocalSource() {
  local vScriptPath="${BASH_SOURCE[0]:-}"
  if [ -n "${vScriptPath}" ] && [ -f "${vScriptPath}" ]; then
    local vCandidate=""
    vCandidate="$(cd "$(dirname "${vScriptPath}")/../.." && pwd)"
    if [ -d "${vCandidate}/backend" ] && [ -d "${vCandidate}/frontend" ] && [ -d "${vCandidate}/deploy" ]; then
      vSrcDir="${vCandidate}"
    fi
  fi
}

fCleanup() {
  if [ -n "${vTempSql}" ] && [ -f "${vTempSql}" ]; then
    rm -f "${vTempSql}"
  fi
  if [ -n "${vTempRepoDir}" ] && [ -d "${vTempRepoDir}" ]; then
    rm -rf "${vTempRepoDir}"
  fi
}

trap fCleanup EXIT

fLog() {
  local pMsg="$1"
  printf '[%s] %s\n' "$(date -u +%Y-%m-%d@%H-%M-%S.000)" "${pMsg}" | tee -a "${cLogFile}"
}

fGenSecret() {
  openssl rand -base64 32 | tr -dc 'A-Za-z0-9' | head -c 32
}

fParseArgs() {
  while [ $# -gt 0 ]; do
    case "$1" in
      --country)
        vCountryModule="${2:-}"
        shift 2
        ;;
      --modules-source)
        vModulesSource="${2:-}"
        shift 2
        ;;
      --core-repo)
        vCoreRepoUrl="${2:-${cDefaultCoreRepoUrl}}"
        shift 2
        ;;
      --branch)
        vCoreBranch="${2:-main}"
        shift 2
        ;;
      --skip-country)
        vSkipCountry="1"
        shift
        ;;
      --skip-packages)
        vSkipPackages="1"
        shift
        ;;
      *)
        fLog "Unknown argument: $1"
        shift
        ;;
    esac
  done
}

fEnsurePackages() {
  if [ "${vSkipPackages}" = "1" ]; then
    fLog "Skipping apk package installation (--skip-packages)."
    return 0
  fi
  fLog "Installing Alpine packages (Apache2, PHP84-FPM, MariaDB, git, OpenSSL, curl, rsync, python3)..."
  apk update >> "${cLogFile}" 2>&1
  apk add --no-cache apache2 apache2-ssl apache2-proxy mariadb mariadb-client \
    php84 php84-fpm php84-pdo php84-pdo_mysql php84-mbstring php84-json php84-session php84-openssl php84-curl php84-zip \
    git openssl curl rsync python3 py3-pymysql >> "${cLogFile}" 2>&1
}

fEnsureSourceTree() {
  if [ -n "${vSrcDir}" ] && [ -d "${vSrcDir}/backend" ]; then
    fLog "Using local CliDen source directory: ${vSrcDir}"
    return 0
  fi
  if ! command -v git >/dev/null 2>&1; then
    fLog "ERROR: git is required to download CliDen directly from ${vCoreRepoUrl}."
    return 1
  fi
  vTempRepoDir="$(mktemp -d /tmp/cliden-core-XXXXXX)"
  chmod 700 "${vTempRepoDir}"
  fLog "Cloning CliDen directly from repository (${vCoreRepoUrl}, branch ${vCoreBranch})..."
  GIT_TERMINAL_PROMPT=0 git clone --depth=1 --single-branch --branch "${vCoreBranch}" "${vCoreRepoUrl}" "${vTempRepoDir}" >> "${cLogFile}" 2>&1
  vSrcDir="${vTempRepoDir}"
}

fPromptCountryModule() {
  if [ "${vSkipCountry}" = "1" ] || [ -n "${vCountryModule}" ]; then
    return 0
  fi
  if [ ! -e /dev/tty ]; then
    fLog "No interactive TTY detected; skipping country prompt (use --country country-es-ES)."
    return 0
  fi
  printf '\n=========================================================\n' > /dev/tty
  printf '  CliDen Core installed on Alpine. Select Country Module:\n' > /dev/tty
  printf '  1) country-es-ES  (Spain - Spanish + RGPD/347/VeriFactu)\n' > /dev/tty
  printf '  2) country-es-AR  (Argentina - Spanish AR + AFIP/Obras Sociales)\n' > /dev/tty
  printf '  3) None           (Keep English base only; install later in UI)\n' > /dev/tty
  printf '=========================================================\n' > /dev/tty
  printf 'Choice [1-3]: ' > /dev/tty
  local vChoice=""
  IFS= read -r vChoice < /dev/tty || true
  case "${vChoice}" in
    1) vCountryModule="country-es-ES" ;;
    2) vCountryModule="country-es-AR" ;;
    *) vCountryModule="" ;;
  esac
}

fMain() {
  if [ "$(id -u)" -ne 0 ]; then
    echo "Run as root." >&2
    return 1
  fi
  umask 077
  touch "${cLogFile}"
  chmod 600 "${cLogFile}"

  fDetectLocalSource
  fParseArgs "$@"
  fLog "Starting CliDen Core installation/update on Alpine Linux."
  fEnsurePackages
  fEnsureSourceTree

  if ! id "${cAppUser}" >/dev/null 2>&1; then
    addgroup -S "${cAppUser}"
    adduser -S -D -H -h "${cAppBase}" -s /sbin/nologin -G "${cAppUser}" "${cAppUser}"
    fLog "Created system user ${cAppUser}."
  fi

  mkdir -p "${cWebDir}" "${cCfgDir}/tls" "${cAppBase}/db" "${cAppBase}/sessions" /run/mysqld
  chmod 755 "${cAppBase}" "${cWebDir}"
  chmod 750 "${cCfgDir}"
  chmod 700 "${cCfgDir}/tls" "${cAppBase}/db" "${cAppBase}/sessions"

  local vDbPass=""
  local vAdminPass=""
  if [ -f "${cCredFile}" ] && grep -q '^MariaDB user/database: cliden$' "${cCredFile}"; then
    vDbPass="$(sed -n 's/^MariaDB password: //p' "${cCredFile}" | head -n 1 || true)"
    vAdminPass="$(sed -n 's/^Web password: //p' "${cCredFile}" | head -n 1 || true)"
  fi
  if [ -z "${vDbPass}" ]; then
    vDbPass="$(fGenSecret)"
  fi
  if [ -z "${vAdminPass}" ]; then
    vAdminPass="$(fGenSecret)"
  fi

  if [ ! -d /var/lib/mysql/mysql ]; then
    /etc/init.d/mariadb setup >> "${cLogFile}" 2>&1
  fi
  rc-update add mariadb default >> "${cLogFile}" 2>&1 || true
  rc-service mariadb start >> "${cLogFile}" 2>&1 || true

  vTempSql="$(mktemp /tmp/cliden-db-XXXXXX.sql)"
  chmod 600 "${vTempSql}"
  printf "CREATE DATABASE IF NOT EXISTS cliden CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n" > "${vTempSql}"
  printf "CREATE USER IF NOT EXISTS 'cliden'@'localhost' IDENTIFIED BY '%s';\n" "${vDbPass}" >> "${vTempSql}"
  printf "ALTER USER 'cliden'@'localhost' IDENTIFIED BY '%s';\n" "${vDbPass}" >> "${vTempSql}"
  printf "GRANT ALL PRIVILEGES ON cliden.* TO 'cliden'@'localhost';\n" >> "${vTempSql}"
  printf "CREATE USER IF NOT EXISTS 'cliden'@'127.0.0.1' IDENTIFIED BY '%s';\n" "${vDbPass}" >> "${vTempSql}"
  printf "ALTER USER 'cliden'@'127.0.0.1' IDENTIFIED BY '%s';\n" "${vDbPass}" >> "${vTempSql}"
  printf "GRANT ALL PRIVILEGES ON cliden.* TO 'cliden'@'127.0.0.1';\n" >> "${vTempSql}"
  printf "FLUSH PRIVILEGES;\n" >> "${vTempSql}"
  mariadb < "${vTempSql}"
  rm -f "${vTempSql}"
  vTempSql=""
  fLog "Configured MariaDB database and user 'cliden'."

  rsync -a --delete --exclude='modules/' --exclude='backend/config/' "${vSrcDir}/backend" "${vSrcDir}/frontend" "${vSrcDir}/deploy" "${vSrcDir}/composer.json" "${cWebDir}/"
  mkdir -p "${cWebDir}/modules" "${cWebDir}/backend/config"

  local vDbSock="/run/mysqld/mysqld.sock"
  sed -e "s|__DB_SOCKET__|${vDbSock}|g" -e "s|__DB_PASSWORD__|${vDbPass}|g" \
    "${vSrcDir}/deploy/templates/database.local.php.tpl" > "${cWebDir}/backend/config/database.local.php"
  chown -R "${cAppUser}:${cAppUser}" "${cWebDir}" "${cAppBase}/db" "${cAppBase}/sessions"
  chmod 755 "${cAppBase}" "${cWebDir}" "${cWebDir}/frontend" "${cWebDir}/frontend/public"
  find "${cWebDir}/frontend/public" -type d -exec chmod 755 {} +
  find "${cWebDir}/frontend/public" -type f -exec chmod 644 {} +
  chmod 750 "${cWebDir}/backend" "${cWebDir}/backend/config" "${cWebDir}/modules"
  chmod 640 "${cWebDir}/backend/config/database.local.php"

  if [ ! -f "${cCfgDir}/tls/cliden.crt" ] || [ ! -f "${cCfgDir}/tls/cliden.key" ]; then
    openssl req -x509 -nodes -newkey rsa:2048 -days 825 \
      -keyout "${cCfgDir}/tls/cliden.key" -out "${cCfgDir}/tls/cliden.crt" \
      -subj "/CN=cliden.local" >> "${cLogFile}" 2>&1
    chmod 600 "${cCfgDir}/tls/cliden.key"
    chmod 644 "${cCfgDir}/tls/cliden.crt"
    fLog "Generated self-signed TLS certificate."
  fi

  local vFpmSock="/run/php-fpm-cliden.sock"
  sed -e "s|__PHP_FPM_SOCK__|${vFpmSock}|g" -e "s|__WEB_USER__|apache|g" -e "s|__WEB_GROUP__|apache|g" \
    "${vSrcDir}/deploy/templates/php-fpm-cliden.conf" > /etc/php84/php-fpm.d/cliden.conf
  cp "${vSrcDir}/deploy/templates/apache-cliden-alpine.conf" /etc/apache2/conf.d/cliden.conf

  local vPhpBin="php84"
  if ! command -v "${vPhpBin}" >/dev/null 2>&1; then
    vPhpBin="php"
  fi
  "${vPhpBin}" "${cWebDir}/deploy/cli/cliden-ctl.php" migrate >> "${cLogFile}" 2>&1
  "${vPhpBin}" "${cWebDir}/deploy/cli/cliden-ctl.php" bootstrap-admin admin "${vAdminPass}" >> "${cLogFile}" 2>&1

  if [ -n "${vModulesSource}" ]; then
    "${vPhpBin}" "${cWebDir}/deploy/cli/cliden-ctl.php" setting:set modules.local_source "${vModulesSource}" >> "${cLogFile}" 2>&1
  fi

  rc-update add php-fpm84 default >> "${cLogFile}" 2>&1 || true
  rc-service php-fpm84 restart >> "${cLogFile}" 2>&1
  rc-update add apache2 default >> "${cLogFile}" 2>&1 || true
  rc-service apache2 restart >> "${cLogFile}" 2>&1

  {
    printf 'URL: https://localhost/\n'
    printf 'Web user: admin\n'
    printf 'Web password: %s\n' "${vAdminPass}"
    printf 'System user: %s\n' "${cAppUser}"
    printf 'MariaDB user/database: cliden\n'
    printf 'MariaDB password: %s\n' "${vDbPass}"
    printf 'Modules repository: %s\n' "${cDefaultRepoUrl}"
  } > "${cCredFile}"
  chmod 600 "${cCredFile}"

  fPromptCountryModule
  if [ -n "${vCountryModule}" ]; then
    fLog "Installing selected country module: ${vCountryModule}..."
    if [ -n "${vModulesSource}" ]; then
      "${vPhpBin}" "${cWebDir}/deploy/cli/cliden-ctl.php" module:install "${vCountryModule}" "--source=${vModulesSource}" >> "${cLogFile}" 2>&1
    else
      "${vPhpBin}" "${cWebDir}/deploy/cli/cliden-ctl.php" module:install "${vCountryModule}" >> "${cLogFile}" 2>&1
    fi
    chown -R "${cAppUser}:${cAppUser}" "${cWebDir}/modules"
    fLog "Country module ${vCountryModule} installed successfully."
  fi

  fLog "CliDen Alpine installation complete. Credentials stored in ${cCredFile} (0600)."
  return 0
}

if ! fMain "$@"; then
  echo "Installation failed. Review ${cLogFile}." >&2
  exit 1
fi
