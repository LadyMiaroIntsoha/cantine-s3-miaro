#!/bin/bash
# Rejoue les jeux d'essai d'annulation (N2-10 à N2-19). Le site doit tourner (composer start).

a() { # a NUMERO ID DATE_DU_JOUR ATTENDU   (ATTENDU = un montant, ou R8 pour un refus)
    php bin/init-db.php > /dev/null
    rep=$(curl -s -X POST "http://localhost:8000/annuler/$2" --data-urlencode "date_jour=$3")
    if [ "$4" = "R8" ]; then
        if echo "$rep" | grep -qF "R8 :"; then echo "ok $1"; else echo "ECHEC $1 (attendu : refus R8)"; fi
    else
        if echo "$rep" | grep -qF "remboursement de $4 Ar"; then echo "ok $1"; else echo "ECHEC $1 (attendu : $4 Ar)"; fi
    fi
}

a N2-10 1  2026-03-02 648000
a N2-11 6  2026-03-02 120000
a N2-12 7  2026-03-02 30000
a N2-13 8  2026-03-02 27000
a N2-14 2  2026-03-06 202500
a N2-15 3  2026-03-02 0
a N2-16 9  2026-03-02 0
a N2-17 5  2026-03-02 R8
a N2-18 4  2026-03-02 R8
a N2-19 99 2026-03-02 R8