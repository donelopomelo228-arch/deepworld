#!/usr/bin/env bash
# Source from repo root:
#   source devops/env.sh
# Sets JAVA_HOME (local .tools or system) and Cargo PATH for this shell.

if [ -n "${BASH_SOURCE[0]:-}" ]; then
  _DW_ENV_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
elif [ -n "${ZSH_VERSION:-}" ]; then
  _DW_ENV_DIR="$(cd "$(dirname "${(%):-%x}")" && pwd)"
else
  _DW_ENV_DIR="$(cd "$(dirname "$0")" && pwd)"
fi
ROOT="$(cd "${_DW_ENV_DIR}/.." && pwd)"
unset _DW_ENV_DIR

if [ -f "${HOME}/.cargo/env" ]; then
  # shellcheck disable=SC1091
  . "${HOME}/.cargo/env"
fi

if [ -z "${JAVA_HOME:-}" ]; then
  if [ -d /usr/lib/jvm/java-17-openjdk ]; then
    export JAVA_HOME=/usr/lib/jvm/java-17-openjdk
  else
    _jdk="$(find "${ROOT}/.tools" -maxdepth 1 -type d -name 'jdk-17*' 2>/dev/null | head -1 || true)"
    if [ -n "${_jdk}" ] && [ -x "${_jdk}/bin/java" ]; then
      export JAVA_HOME="${_jdk}"
    fi
    unset _jdk
  fi
fi

if [ -n "${JAVA_HOME:-}" ]; then
  case ":${PATH}:" in
    *":${JAVA_HOME}/bin:"*) ;;
    *) export PATH="${JAVA_HOME}/bin:${PATH}" ;;
  esac
fi

_gradle_home="${ROOT}/.tools/gradle-8.8"
if [ -x "${_gradle_home}/bin/gradle" ]; then
  case ":${PATH}:" in
    *":${_gradle_home}/bin:"*) ;;
    *) export PATH="${_gradle_home}/bin:${PATH}" ;;
  esac
fi
unset _gradle_home

echo "DeepWorld env:"
echo "  ROOT=${ROOT}"
echo "  JAVA_HOME=${JAVA_HOME:-<not set>}"
command -v java >/dev/null && java -version 2>&1 | head -1
command -v gradle >/dev/null && echo "  gradle $(gradle -v 2>/dev/null | sed -n 's/^Gradle \([0-9].*\)/\1/p' | head -1)"
command -v rustc >/dev/null && echo "  rustc $(rustc --version)"
if command -v docker >/dev/null; then
  echo "  docker $(docker --version)"
else
  echo "  docker: not installed (run: sudo bash devops/setup-host.sh)"
fi
