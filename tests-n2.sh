#!/bin/bash
# Rejoue les jeux d'essai de prix (N2-01 à N2-09). Le site doit tourner (composer start).
url=http://localhost:8000/reserver

p() { # p NUMERO MONTANT_ATTENDU menu couverts debut fin
    php bin/init-db.php > /dev/null
    rep=$(curl -s -X POST "$url" \
        --data-urlencode "client=Rakoto" --data-urlencode "menu=$3" \
        --data-urlencode "couverts=$4" --data-urlencode "date_debut=$5" \
        --data-urlencode "date_fin=$6" --data-urlencode "date_jour=2026-03-02")
    if echo "$rep" | grep -qF "montant $2 Ar"; then echo "ok $1"; else echo "ECHEC $1 (attendu : $2 Ar)"; fi
}

p N2-01 "60 000"  classique 20 2026-04-10 2026-04-10
p N2-02 "90 000"  zebu      10 2026-04-13 2026-04-14
p N2-03 "30 000"  classique 10 2026-03-07 2026-03-07
p N2-04 "33 000"  classique 10 2026-03-06 2026-03-06
p N2-05 "5 000"   zebu       1 2026-03-05 2026-03-05
p N2-06 "297 000" classique 33 2026-05-05 2026-05-07
p N2-07 "270 000" classique 25 2026-05-12 2026-05-15
p N2-08 "425 300" zebu      21 2026-05-18 2026-05-22
p N2-09 "467 800" zebu      21 2026-03-04 2026-03-08