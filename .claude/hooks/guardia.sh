#!/bin/bash
# Candados para Claude: bloquea tocar secretos y migraciones ya publicadas,
# y revisa la sintaxis de cada .php editado.
# Uso: guardia.sh antes|despues   (recibe el JSON del hook por stdin)
f=$(python3 -c 'import json,sys; print(json.load(sys.stdin).get("tool_input",{}).get("file_path",""))' 2>/dev/null)
[ -z "$f" ] && exit 0
b=$(basename "$f")
cd "${CLAUDE_PROJECT_DIR:-.}" 2>/dev/null || exit 0

if [ "$1" = antes ]; then
  case "$b" in
    config.ejemplo.php|.env.example) ;;
    config-*.php|*.key|*.pem|.env|.env.*|secrets.*|credentials*.json)
      echo "Bloqueado: $b guarda contraseñas o claves. Edítalo a mano, fuera del repo." >&2; exit 2 ;;
  esac
  case "$f" in
    */migraciones/*.sql)
      if git ls-files --error-unmatch "$f" >/dev/null 2>&1; then
        echo "Bloqueado: $b es una migración ya publicada. Crea una nueva con el siguiente número." >&2; exit 2
      fi ;;
  esac
fi

if [ "$1" = despues ] && [[ "$f" == *.php ]] && command -v php >/dev/null; then
  out=$(php -l "$f" 2>&1) || { echo "Error de sintaxis PHP en $b: $out" >&2; exit 2; }
fi
exit 0
