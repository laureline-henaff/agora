#!/usr/bin/env bash
# Vérifie que les pages de l'application s'affichent sans erreur SQL avec la
# base migrée (variables AGORA_DB_* pour la connexion).
# Utilisation : tests/smoke.sh [port]
set -euo pipefail

cd "$(dirname "$0")/.."
PORT="${1:-8099}"
SORTIE="$(mktemp -d)"
php -S "127.0.0.1:$PORT" >"$SORTIE/serveur.log" 2>&1 &
PID=$!
trap 'kill $PID 2>/dev/null || true; rm -rf "$SORTIE"' EXIT

for _ in $(seq 1 20); do
  curl -s -o /dev/null "http://127.0.0.1:$PORT/index.php" && break
  sleep 0.25
done

echecs=0

# verifier <page> <texte attendu>... : code 200, aucune erreur PHP/SQL, textes présents
verifier() {
  local page="$1"; shift
  local code
  code=$(curl -s -o "$SORTIE/page.html" -w '%{http_code}' "http://127.0.0.1:$PORT/$page")
  local probleme=""
  [ "$code" = "200" ] || probleme="code HTTP $code"
  if grep -qE 'Echec|Fatal error|Warning:|Notice:|Deprecated:' "$SORTIE/page.html"; then
    probleme="$(grep -oE '(Echec|Fatal error|Warning:|Notice:|Deprecated:)[^<]{0,200}' "$SORTIE/page.html" | head -1)"
  fi
  for attendu in "$@"; do
    grep -qF "$attendu" "$SORTIE/page.html" || probleme="${probleme:-« $attendu » absent de la page}"
  done
  if [ -n "$probleme" ]; then
    echo "ÉCHEC  $page : $probleme"
    echecs=$((echecs + 1))
  else
    echo "ok     $page"
  fi
}

# interdit <page> : la page ne doit pas être exécutée depuis le web
interdit() {
  local code
  code=$(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:$PORT/$1")
  if [ "$code" = "403" ]; then echo "ok     $1 (403)"; else echo "ÉCHEC  $1 : code HTTP $code au lieu de 403"; echecs=$((echecs + 1)); fi
}

verifier index.php "Liste des congrès"
verifier congres.php "Lyon" "Nantes"
verifier activites.php "Visite guidee" "Diner de gala"
interdit bin/migrate.php

if grep -q 'Atelier sans congres' <(curl -s "http://127.0.0.1:$PORT/activites.php"); then
  echo "ÉCHEC  activites.php : affiche une activité proposée par aucun congrès"
  echecs=$((echecs + 1))
fi

exit $echecs
