# SolarShare

Plateforme de location et de partage d’équipements énergétiques, construite avec Laravel 12, Blade, Bootstrap 5 et MySQL.

## Prérequis

- PHP 8.2 ou supérieur avec les extensions Laravel requises, notamment `pdo_mysql`
- Composer
- Node.js et npm
- MySQL

## Installation locale

1. Créer une base de données MySQL nommée `solarshare`.
2. Copier `.env.example` vers `.env`, puis ajuster `DB_USERNAME` et `DB_PASSWORD` selon votre configuration MySQL.
3. Installer les dépendances et initialiser l’application :

   ```sh
   composer install
   php artisan key:generate
   npm install
   php artisan migrate
   npm run build
   ```

4. Démarrer le serveur :

   ```sh
   php artisan serve
   ```

L’inscription, la connexion, la réinitialisation du mot de passe et la vérification de l’adresse e-mail sont fournies par le scaffolding Laravel UI. Les comptes reçoivent le rôle `user` par défaut. Les e-mails sont configurés sur le journal local (`MAIL_MAILER=log`) jusqu’à la configuration d’un serveur de messagerie.

## MySQL sous Windows

Avec XAMPP, ouvrir le panneau de contrôle XAMPP (dans cette installation, `C:\xampp2\xampp-control.exe`) et cliquer sur **Start** pour MySQL. Vérifier ensuite le port depuis PowerShell :

```powershell
Test-NetConnection 127.0.0.1 -Port 3306
```

La base `solarshare` de cet environnement a été créée vide. Aucune migration n’a encore été exécutée sur MySQL ; `php artisan migrate:status` indique donc que la table de suivi des migrations n’existe pas.

Le fichier `database/database.sqlite` a été conservé. Il contient le schéma SQLite initial du scaffold Laravel, antérieur aux colonnes SolarShare `phone`, `address` et `role`. L’environnement configuré utilise MySQL. Ne réutilisez pas ce fichier SQLite sans traiter explicitement cette divergence de schéma.

## Autorisations

Le middleware `admin` est enregistré dans Laravel 12 et protège les routes `/admin`. Les visiteurs sont redirigés vers la connexion et les comptes non-admin reçoivent une réponse 403. Le fournisseur d’authentification est enregistré pour les mappings explicites ; Laravel peut aussi découvrir les Policies suivant la convention `App\Models\Equipment` / `App\Policies\EquipmentPolicy`. Les entités métier et leurs Policies restent à créer dans une phase ultérieure.

## Interfaces SolarShare

L’interface publique utilise `resources/views/layouts/front.blade.php` et l’espace administrateur utilise `resources/views/layouts/admin.blade.php`. Le design est construit avec Bootstrap 5, Sass et les entrées Vite existantes.

- Pages publiques : `/`, `/equipment`, `/equipment/{slug}` et `/assistant`.
- Pages réservées aux comptes connectés et vérifiés : `/home`, `/profile/edit` et `/reservations`.
- Pages d’administration (compte vérifié avec le rôle `admin` requis) : `/admin`, `/admin/users`, `/admin/equipment` et `/admin/reservations`.

Les cartes du catalogue et les indicateurs du tableau de bord admin sont explicitement signalés comme exemples de démonstration. Les autres listes affichent un état vide. Aucune donnée n’est enregistrée en base et aucun modèle, CRUD ou migration Equipment/Reservation n’a été ajouté. L’assistant est une maquette et n’est pas connecté à Gemini.

Pour prévisualiser les interfaces en local, lancer le serveur Laravel et le serveur Vite dans deux terminaux :

```sh
$env:SESSION_DRIVER = 'file'
php artisan serve
```

```sh
npm run dev
```

Dans l’environnement actuel, MySQL ne possède pas encore les tables de l’application et le transport de session configuré en base ne peut donc pas servir les pages. La variable PowerShell ci-dessus utilise temporairement des sessions fichiers, sans modifier `.env` ni la configuration MySQL. Les opérations d’authentification nécessitent toujours que les migrations existantes soient appliquées à une base de développement. Le front office est accessible sur `/`. Pour consulter le back office, connecter un compte vérifié auquel le rôle `admin` a été attribué hors du formulaire d’inscription.

## Courriels

En développement, `MAIL_MAILER=log` conserve les notifications dans les journaux locaux. Pour envoyer de vrais e-mails, configurez dans le fichier `.env` local, non versionné, `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` et `MAIL_FROM_NAME`. Utilisez les paramètres et identifiants fournis par votre service SMTP ; ne placez jamais de secrets SMTP dans Git ou dans `.env.example`.

`APP_URL` doit correspondre exactement à l’URL publique de l’application, avec le bon protocole et le bon domaine. Les liens de vérification sont signés ; un changement d’URL ou de clé d’application invalide les liens déjà envoyés.

Pour lancer les tests :

```sh
php artisan test
```

## Laravel

The Laravel framework is a web application framework with expressive, elegant syntax. Laravel takes the pain out of common web development tasks and provides tools for robust applications.

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
