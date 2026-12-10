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
    fLog "Skipping apt package installation (--skip-packages)."
    return 0
  fi
  fLog "Installing Debian packages (Apache2, PHP-FPM, MariaDB, git, OpenSSL, curl, rsync, python3)..."
  export DEBIAN_FRONTEND=noninteractive
  apt-get update -qq >> "${cLogFile}" 2>&1
  apt-get install -y -qq apache2 mariadb-server php-fpm php-mysql php-mbstring php-xml php-curl php-zip git openssl curl rsync python3 python3-pymysql >> "${cLogFile}" 2>&1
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

fDetectPhpVersion() {
  php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;'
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
  printf '  CliDen Core installed. Select a Country Module:\n' > /dev/tty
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
  fLog "Starting CliDen Core installation/update on Debian."
  fEnsurePackages
  fEnsureSourceTree

  if ! id "${cAppUser}" >/dev/null 2>&1; then
    useradd --system --home-dir "${cAppBase}" --shell /usr/sbin/nologin "${cAppUser}"
    fLog "Created system user ${cAppUser}."
  fi

  mkdir -p "${cWebDir}" "${cCfgDir}/tls" "${cAppBase}/db" "${cAppBase}/sessions"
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

  systemctl enable --now mariadb >> "${cLogFile}" 2>&1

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

  local vPhpVer=""
  vPhpVer="$(fDetectPhpVersion)"
  local vFpmSock="/run/php/php${vPhpVer}-fpm-cliden.sock"
  sed -e "s|__PHP_FPM_SOCK__|${vFpmSock}|g" -e "s|__WEB_USER__|www-data|g" -e "s|__WEB_GROUP__|www-data|g" \
    "${vSrcDir}/deploy/templates/php-fpm-cliden.conf" > "/etc/php/${vPhpVer}/fpm/pool.d/cliden.conf"
  sed -e "s|__PHP_FPM_SOCK__|${vFpmSock}|g" \
    "${vSrcDir}/deploy/templates/apache-cliden-debian.conf" > /etc/apache2/sites-available/cliden.conf

  a2enmod ssl rewrite headers proxy proxy_fcgi >> "${cLogFile}" 2>&1
  a2dissite 000-default >> "${cLogFile}" 2>&1 || true
  a2ensite cliden >> "${cLogFile}" 2>&1
  apache2ctl configtest >> "${cLogFile}" 2>&1

  php "${cWebDir}/deploy/cli/cliden-ctl.php" migrate >> "${cLogFile}" 2>&1
  php "${cWebDir}/deploy/cli/cliden-ctl.php" bootstrap-admin admin "${vAdminPass}" >> "${cLogFile}" 2>&1

  if [ -n "${vModulesSource}" ]; then
    php "${cWebDir}/deploy/cli/cliden-ctl.php" setting:set modules.local_source "${vModulesSource}" >> "${cLogFile}" 2>&1
  fi

  systemctl enable --now "php${vPhpVer}-fpm" >> "${cLogFile}" 2>&1
  systemctl restart "php${vPhpVer}-fpm" >> "${cLogFile}" 2>&1
  systemctl enable --now apache2 >> "${cLogFile}" 2>&1
  systemctl restart apache2 >> "${cLogFile}" 2>&1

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
      php "${cWebDir}/deploy/cli/cliden-ctl.php" module:install "${vCountryModule}" "--source=${vModulesSource}" >> "${cLogFile}" 2>&1
    else
      php "${cWebDir}/deploy/cli/cliden-ctl.php" module:install "${vCountryModule}" >> "${cLogFile}" 2>&1
    fi
    chown -R "${cAppUser}:${cAppUser}" "${cWebDir}/modules"
    fLog "Country module ${vCountryModule} installed successfully."
  fi

  fLog "CliDen installation complete. Credentials stored in ${cCredFile} (0600)."
  return 0
}

if ! fMain "$@"; then
  echo "Installation failed. Review ${cLogFile}." >&2
  exit 1
fi
