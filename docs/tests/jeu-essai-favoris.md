# Jeu d'essai – Favoris

- Issue : 10.1 (Épic 10 : FavoriteService)
- Date : 1er décembre 2026
- Auteure : Meiko
- Fichier de tests : `tests/Controller/FavoriteControllerTest.php`
- Commande : `docker compose exec php php bin/phpunit`

## Objectif

Décrire et vérifier le comportement **actuel** des favoris, **avant** de déplacer la logique métier dans `FavoriteService` (issue 10.2).

Chaque cas est vérifié par un **test fonctionnel automatisé** (`WebTestCase`). Après la refactorisation, ces tests doivent rester verts : cela prouve que le comportement n'a pas changé.

## Données de test

- Base de données de test : `app_test` (séparée de la base de développement `app`)
- Données chargées avec les fixtures : `php bin/console --env=test doctrine:fixtures:load`
- Utilisatrice des tests : `john@example.com`
- Recette des tests : la première recette de la base
- Chaque test prépare lui-même son état de départ (il supprime ou crée le favori si nécessaire), pour pouvoir être lancé plusieurs fois.

## Cas de test

| N° | Cas | Préconditions | Action | Résultat attendu | Test automatisé | Statut |
|---|---|---|---|---|---|---|
| 1 | Ajouter une recette aux favoris pour 1 personne | Connectée, recette pas en favori | Ouvrir la page de la recette, cliquer sur « Ajouter aux favoris » | Redirection vers `/recipe`. Le favori est enregistré avec `person = 1`. | `testUserCanAddRecipeToFavoritesForOnePerson` | OK |
| 2 | Ajouter une recette aux favoris pour 3 personnes | Connectée, recette pas en favori | Mettre 3 dans le champ `person_count`, cliquer sur « Ajouter aux favoris » | Redirection vers `/recipe`. Le favori est enregistré avec `person = 3`. | `testUserCanAddRecipeToFavoritesForThreePeople` | OK |
| 3 | Retirer une recette des favoris | Connectée, recette en favori | Ouvrir la page de la recette, cliquer sur « ♥ » | Redirection vers `/recipe`. Le favori est supprimé. | `testUserCanRemoveRecipeFromFavorites` | OK |
| 4 | Ajouter deux fois la même recette (double clic, ou deux onglets) | Connectée, recette pas en favori | Envoyer deux fois le même formulaire d'ajout | Redirection vers `/recipe`. Un seul favori en base (pas de doublon). | `testAddingSameRecipeTwiceDoesNotCreateDuplicate` | OK |
| 5 | Jeton CSRF invalide (test de sécurité) | Connectée, recette pas en favori | Remplacer la valeur du champ `_token` par une valeur invalide, puis envoyer le formulaire | Redirection vers `/recipe`. Aucun favori n'est enregistré. | `testInvalidCsrfTokenDoesNotAddFavorite` | OK |
| 6 | Accès à la page des favoris sans être connectée (test de sécurité) | Déconnectée | Ouvrir `/favorite` | Redirection vers `/login`. | `testAnonymousUserIsRedirectedToLogin` | OK |

## Résultat de l'exécution

    OK (9 tests, ... assertions)

(9 tests au total : les 6 cas ci-dessus et 3 tests existants – `SmokeTest`, `LoginPageTest`, `ViewHistoryControllerTest`.)

## Remarques

- **Cas 5 :** si le jeton CSRF est invalide, rien n'est enregistré, mais l'utilisatrice ne voit **aucun message d'erreur**. Elle ne sait pas que l'action a échoué. À étudier pendant l'issue 10.2 ou 10.3.
- **Cas 4 :** le doublon est évité par une vérification dans le contrôleur. En cas de deux requêtes exactement simultanées, cette vérification ne suffit pas (conflit d'accès). Une contrainte UNIQUE en base de données est prévue (issue 10.5).
- **Nombre de personnes :** aujourd'hui, aucune limite n'est vérifiée côté serveur (une valeur de 0 ou de 99 serait enregistrée). La règle 1 à 10 sera ajoutée dans l'issue 10.3, avec de nouveaux cas de test.
- **Données de test :** chaque test supprime ou crée lui-même le favori dont il a besoin. Un outil qui remet la base dans son état initial après chaque test (`dama/doctrine-test-bundle`) pourra simplifier cela.