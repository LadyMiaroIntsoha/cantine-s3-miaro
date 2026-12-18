#!/bin/bash
# Rejoue les jeux d'essai du niveau 1. Le site doit tourner (composer start).
url=http://localhost:8000/reserver

t() {   # t NUMERO ATTENDU client menu couverts debut fin
    php bin/init-db.php > /dev/null
    rep=$(curl -s -X POST "$url" \
        --data-urlencode "client=$3" --data-urlencode "menu=$4" \
        --data-urlencode "couverts=$5" --data-urlencode "date_debut=$6" \
        --data-urlencode "date_fin=$7" --data-urlencode "date_jour=2026-03-02")
    if [ "$2" = "OK" ]; then n=$(echo "$rep" | grep -c "enregistrée"); else n=$(echo "$rep" | grep -c "$2 :"); fi
    if [ "$n" -ge 1 ]; then echo "ok     $1"; else echo "ECHEC  $1 (attendu : $2)"; fi
}

t N1-01 R1 ""   classique 20 2026-04-10 2026-04-10
t N1-02 R1 "   " classique 20 2026-04-10 2026-04-10
t N1-03 R1 "$(printf 'a%.0s' {1..41})" classique 20 2026-04-10 2026-04-10
t N1-04 R1 Rakoto classique 0    2026-04-10 2026-04-10
t N1-05 R1 Rakoto classique 51   2026-04-10 2026-04-10
t N1-06 R1 Rakoto classique abc  2026-04-10 2026-04-10
t N1-07 R1 Rakoto classique 12,5 2026-04-10 2026-04-10
t N1-08 R1 Rakoto poulet    20   2026-04-10 2026-04-10
t N1-09 OK Rakoto classique 50   2026-04-20 2026-04-20
t N1-10 R2 Rakoto classique 20   2026-04-12 2026-04-11
t N1-11 R2 Rakoto classique 20   2026-02-30 2026-02-30
t N1-12 R2 Rakoto classique 20   10/04/2026 10/04/2026
t N1-13 R2 Rakoto classique 20   2026-04-10 2026-04-15
t N1-14 OK Rakoto classique 20   2026-04-27 2026-05-01
t N1-15 R3 Rakoto classique 20   2026-03-02 2026-03-02
t N1-16 R3 Rakoto classique 20   2026-03-03 2026-03-03
t N1-17 OK Rakoto classique 20   2026-03-04 2026-03-04
t N1-18 OK Rakoto classique 10   2026-03-11 2026-03-11
t N1-19 R4 Rakoto classique 11   2026-03-11 2026-03-11
t N1-20 OK Rakoto classique 10   2026-03-12 2026-03-14
t N1-21 R4 Rakoto classique 11   2026-03-12 2026-03-14
t N1-22 OK Rakoto classique 40   2026-03-10 2026-03-10
t N1-23 R4 Rakoto classique 11   2026-03-08 2026-03-12
t N1-24 OK Rakoto classique 50   2026-03-20 2026-03-22