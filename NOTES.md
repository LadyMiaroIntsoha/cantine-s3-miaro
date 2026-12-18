# NOTES du binôme

## Le binôme

|            | Nom et prénom                       | Numéro d'étudiant | Identifiant GitHub ou GitLab |
| ---------- | ----------------------------------- | ----------------- | ---------------------------- |
| Étudiant A | RANDRIAMANIVO Andriamanivo Miarosoa | ETU004747         | LadyMiaroIntsoha             |
| Étudiant B |                                     | ETU               |                              |

Adresse du dépôt public : https://github.com/LadyMiaroIntsoha/cantine-s3-miaro

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)

---

## Réponses aux questions de réflexion

### Niveau 1

1. Un contrôle du navigateur (champ « nombre », champ « date ») s'exécute chez l'utilisateur, donc il peut être contourné : on désactive le JavaScript, on modifie la page avec les outils du navigateur, ou on envoie la requête avec un autre outil que le navigateur (`curl`, par exemple). Le serveur reçoit alors n'importe quoi. Seul le code PHP, qui tourne sur le serveur, ne peut pas être contourné : c'est lui qui doit protéger la base. Les contrôles du navigateur servent seulement à aider l'utilisateur.
2. Les réservations annulées sont écartées dans la requête SQL de `couvertsReserves()`, par la condition `statut = 'confirmee'` du `WHERE`. C'est le seul endroit du code où la règle est appliquée.Si on l'oubliait, une annulation ne libérerait jamais ses places. Dans les données de démonstration, le 10 mars, le Collège Andohalo a 80 couverts confirmés et Rasoa Hanta en avait 50, annulés. Avec l'oubli, le site compterait 130 couverts, alors que la cuisine n'en prépare que 80. Mme Hanta verrait des demandes refusées avec le message « complet » pour des jours où il reste de la place, et elle perdrait des clients et de l'argent.
3. Quand une saisie viole plusieurs règles à la fois, il faut savoir lequel des messages s'affiche. L'énoncé impose R1, R2, R3, R4, puis le premier refus s'affiche seul. L'ordre a aussi une raison technique : R4 compte les couverts jour par jour, ce qui suppose des dates valides et un nombre de couverts correct. Contrôler R4 avant R1 et R2 reviendrait à chercher en base le « 2026-02-30 » ou « abc » couverts. Pour l'exemple demandé, pensez à une saisie avec un nom vide **et** une date de fin avant la date de début : lequel des deux messages apparaît ?

### Niveau 2

1. En PHP, `0.1 + 0.2 == 0.3` donne `false`, car `0.1 + 0.2` vaut `0.30000000000000004`. Les nombres à virgule sont stockés en binaire de façon approchée, et les petites erreurs s'accumulent dans les calculs. Pour de l'argent, ce n'est pas acceptable. Avec des Ariary entiers et `intdiv`, les calculs sont exacts : 10 % de 30 000 donne toujours 3 000, et l'arrondi à la centaine ne dépend d'aucune approximation.
2. Avec une suppression, on perdrait d'abord la trace de la réservation : qui l'avait faite, pour quelles dates et quel menu, ce qui est utile en cas de litige. On perdrait aussi le montant d'origine, la date d'annulation et le remboursement versé. Par exemple, après l'annulation de la n° 1, la ligne reste avec son montant de 648 000 Ar et son remboursement de 648 000 Ar. Sans cette ligne, Mme Hanta ne pourrait plus justifier ce qu'elle a remboursé.
3. Si le code lisait l'horloge du serveur, les résultats changeraient chaque jour : un test réussi aujourd'hui échouerait demain. Avec une date fournie, les tests sont reproductibles : N2-09 donne toujours 467 800 Ar. On peut aussi simuler d'autres jours sans attendre, comme pour N2-14 où j'ai utilisé le 2026-03-06 pour tester une annulation à 5 jours.
