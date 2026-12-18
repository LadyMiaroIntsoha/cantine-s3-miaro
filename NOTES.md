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
2. Quand une saisie viole plusieurs règles à la fois, il faut savoir lequel des messages s'affiche. L'énoncé impose R1, R2, R3, R4, puis le premier refus s'affiche seul. L'ordre a aussi une raison technique : R4 compte les couverts jour par jour, ce qui suppose des dates valides et un nombre de couverts correct. Contrôler R4 avant R1 et R2 reviendrait à chercher en base le « 2026-02-30 » ou « abc » couverts.
3. 

### Niveau 2

1. 
2. 
3. 
