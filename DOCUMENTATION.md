# GMAO PRO — documentation

## Architecture

- `routes/web.php` : routes web et accès protégés par authentification/rôle.
- `app/Models` : utilisateurs, équipements, distributions, maintenances et journal.
- `app/Http/Controllers` : authentification et opérations métier validées côté serveur.
- `database/migrations` : schéma de l’application et compatibilité avec les tables PHP existantes.
- `resources/views` : vues Blade responsive en français.
- `resources/css/app.css` : entrée Tailwind CSS 4, compilée par Vite.

## Données existantes

La base historique utilise les tables `users`, `services`, `equipements`, `maintenances`, `distributions` et `logs`. Les migrations Laravel conservent ces noms, créent les tables absentes et ajoutent les colonnes de compatibilité manquantes. La base doit exister avant `php artisan migrate`. Les retours arrière ne suppriment que les tables créées par Laravel. Sauvegardez-la avant la première migration et n’exécutez pas `migrate:fresh` sur une base contenant des données.

## Rôles

- `admin` : accès à la gestion des comptes et au journal d’activité.
- `technicien` : accès aux équipements, distributions, maintenances et à son profil.

Les actions sur les ressources métier restent disponibles aux deux rôles, comme dans l’application d’origine.

## Création d’un administrateur

Définissez `ADMIN_USERNAME` et `ADMIN_PASSWORD` (12 caractères minimum) dans l’environnement privé, puis exécutez `php artisan db:seed --class=AdminUserSeeder`. Le seeder crée un compte seulement si le nom n’existe pas déjà.

## Commandes utiles

```powershell
php artisan migrate
php artisan route:list
php artisan test
npm run dev
npm run build
```

Ne déployez jamais `.env` et changez tout mot de passe initial faible avant la mise en service.
