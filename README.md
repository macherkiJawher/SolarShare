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
   php artisan storage:link
   npm run build
   ```

4. Démarrer le serveur :

   ```sh
   php artisan serve
   ```

L’inscription et la connexion utilisent Laravel UI. La vérification de l’adresse e-mail et la réinitialisation du mot de passe utilisent des codes OTP à 6 chiffres, hachés en base et temporaires. Les comptes reçoivent le rôle `user` par défaut. Avec `MAIL_MAILER=log`, SolarShare n’écrit volontairement pas les codes dans les journaux et ne les envoie pas; un transport SMTP doit être configuré pour tester ces parcours.

## MySQL sous Windows

Avec XAMPP, ouvrir le panneau de contrôle XAMPP (dans cette installation, `C:\xampp2\xampp-control.exe`) et cliquer sur **Start** pour MySQL. Vérifier ensuite le port depuis PowerShell :

```powershell
Test-NetConnection 127.0.0.1 -Port 3306
```

Consultez `php artisan migrate:status` pour connaître l’état réel des migrations de votre environnement. La migration `create_email_otp_challenges_table` ajoutée en Phase 13 doit être appliquée avant d’utiliser la vérification et la réinitialisation par OTP. Elle n’est pas exécutée automatiquement par les tests ou par cette documentation.

Le fichier `database/database.sqlite` a été conservé. Il contient le schéma SQLite initial du scaffold Laravel, antérieur aux colonnes SolarShare `phone`, `address` et `role`. L’environnement configuré utilise MySQL. Ne réutilisez pas ce fichier SQLite sans traiter explicitement cette divergence de schéma.

## Autorisations

Le middleware `admin` est enregistré dans Laravel 12 et protège les routes `/admin`. Les visiteurs sont redirigés vers la connexion et les comptes non-admin reçoivent une réponse 403. `EquipmentPolicy` et `ReservationPolicy` sont explicitement enregistrées; elles encadrent la propriété et les actions métier.

## Interfaces SolarShare

L’interface publique utilise `resources/views/layouts/front.blade.php` et l’espace administrateur utilise `resources/views/layouts/admin.blade.php`. Le design est construit avec Bootstrap 5, Sass et les entrées Vite existantes.

- Pages publiques : `/`, `/equipment`, `/equipment/{equipment}` et `/assistant`.
- Pages réservées aux comptes connectés et vérifiés : `/home`, `/profile/edit`, `/reservations`, `/reservations/received`, `/reservations/{reservation}`, `/equipment/{equipment}/reservations/create`, `/my-equipment` et `/equipment/create`. Le profil permet de modifier les coordonnées et le mot de passe; changer l’adresse e-mail relance sa vérification.
- Pages d’administration (compte vérifié avec le rôle `admin` requis) : `/admin`, `/admin/users`, `/admin/equipment`, `/admin/reservations` et `/admin/reviews`. Les décisions administratives sur les équipements et les réservations respectent les transitions autorisées et conservent leur historique.

Le catalogue affiche les équipements disponibles enregistrés en base; les annonces d’un propriétaire restent dans son espace jusqu’à validation. Les données de démonstration du catalogue ont été retirées. Les indicateurs du tableau de bord admin restent des exemples de présentation. SolarBot utilise Gemini lorsqu’il est configuré et disponible, sinon une réponse de secours Laravel; les réponses du chat affichent leur source. Les cartes de recommandation et calculs restent produits par Laravel.

Pour prévisualiser les interfaces en local, lancer le serveur Laravel et le serveur Vite dans deux terminaux :

```sh
php artisan serve
```

```sh
npm run dev
```

Les tables `users`, `sessions` et `password_reset_tokens` sont maintenant créées; le transport de session configuré en base peut donc fonctionner. Le front office est accessible sur `/`. Pour consulter le back office, connecter un compte vérifié auquel le rôle `admin` a été attribué hors du formulaire d’inscription.

## Modèle de données (Phase 4)

- `equipments` appartient à `users` via `owner_id`; les équipements utilisent SoftDeletes et un statut contrôlé (`DRAFT`, `PENDING`, `AVAILABLE`, `UNAVAILABLE`, `SUSPENDED`).
- `reservations` référence `equipments` et `users` via `equipment_id` et `renter_id`. Le prix journalier est conservé comme snapshot; les statuts contrôlés sont `PENDING`, `ACCEPTED`, `REJECTED`, `CANCELLED` et `COMPLETED`.
- Les suppressions physiques de propriétaires, locataires ou équipements associés à des réservations sont restreintes afin de préserver l’historique.
- Les factories produisent des données pour les tests. Aucun seeder de démonstration n’a été ajouté et aucun enregistrement métier n’a été inséré dans MySQL.
- Les propriétaires peuvent créer, modifier et archiver leurs équipements depuis `/my-equipment`. Les annonces sont créées au statut `PENDING`; seules celles au statut `AVAILABLE` apparaissent dans le catalogue public.
- Les demandes de réservation utilisent des périodes à date de fin exclusive : du 12 au 13 correspond à un jour. Le montant est calculé en centimes à partir du prix en base. Les décisions du propriétaire sont transactionnelles; les réservations acceptées qui se chevauchent sont refusées.
- Les locataires gèrent leurs demandes depuis `/reservations`; les propriétaires traitent les demandes reçues depuis `/reservations/received`. L’acceptation, le refus et l’annulation disposent de routes `PATCH` dédiées et ne permettent pas de modifier librement le statut.
- Les nouvelles images acceptées (JPG, PNG, WEBP, 5 Mo maximum, type MIME vérifié) sont enregistrées dans `storage/app/public/equipments`; MySQL conserve leur chemin relatif. Les URLs du disque `public` sont relatives à l’origine courante (`/storage/...`), indépendamment de `APP_URL` et du port local. Les anciens fichiers `equipment-images/...` restent pris en charge et ne sont pas déplacés automatiquement. Exécutez `php artisan storage:link` une fois pour les servir depuis le navigateur.

Les tests automatisés utilisent SQLite en mémoire. Le pilote `pdo_mysql` est disponible; les cinq migrations MySQL sont appliquées et les tables métier sont vides. Les clés étrangères utilisent `RESTRICT` pour préserver l’historique. Sur cet environnement, `php artisan db:show` ne peut pas lire `performance_schema.session_status`; les métadonnées ont été vérifiées directement via `SHOW CREATE TABLE` et `information_schema`.

## Courriels

Les codes de vérification d’adresse et de réinitialisation sont envoyés par le système de notifications Laravel et ne sont jamais inclus dans une URL. Les valeurs en base sont des hashes; le code expire après 10 minutes, est invalidé après usage et est limité à cinq tentatives. Les paramètres `OTP_EXPIRES_MINUTES`, `OTP_MAX_ATTEMPTS`, `OTP_RESEND_COOLDOWN_SECONDS` et `OTP_RESET_SESSION_MINUTES` sont documentés dans `.env.example`. La commande `otp:prune`, planifiée quotidiennement, nettoie les challenges expirés.

Le mailer de journal `MAIL_MAILER=log` n’est volontairement pas utilisé pour les OTP, car il enregistrerait le code en clair dans `storage/logs/laravel.log`. Configurez un transport SMTP dans le `.env` local non versionné (`MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` et `MAIL_FROM_NAME`) pour recevoir les codes. Ne placez jamais de secrets SMTP dans Git ou dans `.env.example`.

`APP_URL` doit correspondre à l’URL publique de l’application pour les liens absolus générés par Laravel. Les URLs des images du disque `public` restent relatives à l’origine courante.

L’ancienne vérification signée `/email/verify/{id}/{hash}` et le parcours de réinitialisation par lien `/password/reset/{token}` ne sont plus utilisés. Le POST `/password/email` conserve son URL pour demander un code OTP; `password.update` n’accepte plus de lien ou de jeton URL et exige une étape OTP validée dans la session. La table historique `password_reset_tokens` reste présente afin de ne pas supprimer de données; elle n’est plus lue par le nouveau parcours.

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
