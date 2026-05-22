# Explication du code ligne par ligne

Ce document est un journal technique vivant. Il doit être mis à jour à chaque lot de développement afin d'expliquer les fichiers ajoutés ou modifiés dans Eduverse.

Les fichiers générés automatiquement par Laravel ou Vite ne sont pas expliqués entièrement lorsqu'ils restent inchangés. Les parties réellement ajoutées pour Eduverse sont expliquées ligne par ligne ou par petits blocs cohérents.

## Lot 1 : Authentification, rôles, classes, upload et base frontend

### 1. Structure officielle

Les applications générées sont maintenant utilisées dans le dossier officiel :

```text
eduverse-platform/
├── backend/
├── frontend/
└── ai-service/
```

Le développement doit continuer dans ces dossiers et non dans les anciens dossiers racine.

## Backend Laravel

### 2. `database/migrations/2014_10_12_000000_create_users_table.php`

Rôle du fichier : créer la table `users`.

Explication des lignes ajoutées :

```php
$table->string('role')->default('student');
```

Cette ligne ajoute une colonne `role`. Elle permet de distinguer les utilisateurs `student`, `teacher` et `admin`. La valeur par défaut est `student`, ce qui évite de créer un utilisateur sans rôle.

```php
$table->boolean('is_active')->default(true);
```

Cette ligne ajoute une colonne `is_active`. Elle permet de désactiver un compte sans supprimer l'utilisateur de la base de données. La valeur par défaut est `true`, donc un compte nouvellement créé est actif.

### 3. `database/migrations/2026_05_22_000001_create_classrooms_table.php`

Rôle du fichier : créer la table des classes.

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
```

Ces lignes importent les classes Laravel nécessaires pour écrire une migration.

```php
return new class extends Migration
```

Cette ligne déclare une migration anonyme, format standard dans Laravel 9.

```php
Schema::create('classrooms', function (Blueprint $table) {
```

Cette ligne demande à Laravel de créer une table appelée `classrooms`.

```php
$table->id();
```

Cette ligne crée la clé primaire auto-incrémentée.

```php
$table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
```

Cette ligne crée une clé étrangère vers `users`. Elle indique que chaque classe appartient à un enseignant. Si l'enseignant est supprimé, ses classes sont supprimées aussi.

```php
$table->string('name');
$table->text('description')->nullable();
```

Ces lignes stockent le nom et la description optionnelle de la classe.

```php
$table->string('invite_code')->unique();
```

Cette ligne stocke le code d'invitation unique utilisé par les étudiants pour rejoindre la classe.

```php
$table->unsignedTinyInteger('default_ai_level')->default(0);
```

Cette ligne stocke le niveau IA par défaut de la classe entre 0 et 100.

```php
$table->timestamps();
```

Cette ligne ajoute `created_at` et `updated_at`.

```php
Schema::dropIfExists('classrooms');
```

Cette ligne supprime la table si la migration est annulée.

### 4. `database/migrations/2026_05_22_000002_create_classroom_user_table.php`

Rôle du fichier : créer la table pivot entre classes et étudiants.

```php
Schema::create('classroom_user', function (Blueprint $table) {
```

Cette ligne crée la table pivot.

```php
$table->foreignId('classroom_id')->constrained()->cascadeOnDelete();
```

Cette ligne relie l'inscription à une classe.

```php
$table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
```

Cette ligne relie l'inscription à un étudiant stocké dans la table `users`.

```php
$table->timestamp('joined_at')->useCurrent();
```

Cette ligne mémorise la date d'inscription de l'étudiant dans la classe.

```php
$table->unique(['classroom_id', 'student_id']);
```

Cette ligne empêche un même étudiant de rejoindre deux fois la même classe.

### 5. `database/migrations/2026_05_22_000003_create_uploaded_files_table.php`

Rôle du fichier : stocker les métadonnées des fichiers téléversés.

```php
$table->foreignId('user_id')->constrained()->cascadeOnDelete();
```

Cette ligne relie le fichier à son propriétaire.

```php
$table->foreignId('classroom_id')->nullable()->constrained()->nullOnDelete();
```

Cette ligne relie éventuellement le fichier à une classe. Le champ est nullable, car un fichier peut être personnel. Si la classe est supprimée, le fichier reste mais son lien classe devient `null`.

```php
$table->string('original_name');
$table->string('stored_name');
$table->string('path');
```

Ces lignes stockent le nom original, le nom généré pour le stockage et le chemin privé du fichier.

```php
$table->string('mime_type')->nullable();
$table->unsignedBigInteger('size_bytes');
$table->string('status')->default('uploaded');
```

Ces lignes stockent le type MIME, la taille et le statut du fichier. Pour ce lot, le statut initial est `uploaded`.

### 6. `app/Models/User.php`

Rôle du fichier : représenter un utilisateur Laravel.

```php
'role',
'is_active',
```

Ces lignes ajoutent `role` et `is_active` dans `$fillable`, ce qui autorise leur remplissage contrôlé.

```php
'is_active' => 'boolean',
```

Cette ligne convertit automatiquement `is_active` en booléen PHP.

```php
public function teachingClassrooms()
```

Cette méthode retourne les classes créées par un enseignant.

```php
return $this->hasMany(Classroom::class, 'teacher_id');
```

Cette ligne indique qu'un utilisateur enseignant peut avoir plusieurs classes.

```php
public function enrolledClassrooms()
```

Cette méthode retourne les classes rejointes par un étudiant.

```php
return $this->belongsToMany(Classroom::class, 'classroom_user', 'student_id', 'classroom_id')
```

Cette ligne configure la relation plusieurs-à-plusieurs avec la table pivot `classroom_user`.

```php
public function uploadedFiles()
```

Cette méthode retourne les fichiers téléversés par l'utilisateur.

```php
public function isAdmin()
public function isTeacher()
public function isStudent()
```

Ces méthodes simplifient les vérifications de rôle dans les contrôleurs.

### 7. `app/Models/Classroom.php`

Rôle du fichier : représenter une classe pédagogique.

```php
protected $fillable = [...]
```

Ce bloc indique les champs qui peuvent être remplis par l'application.

```php
protected $casts = [
    'default_ai_level' => 'integer',
];
```

Ce bloc force `default_ai_level` à être manipulé comme entier.

```php
protected static function booted()
```

Cette méthode ajoute un comportement automatique au modèle.

```php
static::creating(function (Classroom $classroom) {
```

Cette ligne exécute une fonction juste avant la création d'une classe.

```php
if (! $classroom->invite_code) {
    $classroom->invite_code = static::generateInviteCode();
}
```

Ces lignes génèrent un code d'invitation si aucun code n'a été fourni.

```php
public static function generateInviteCode()
```

Cette méthode génère un code aléatoire unique.

```php
do {
    $code = strtoupper(Str::random(8));
} while (static::where('invite_code', $code)->exists());
```

Ce bloc génère un code de 8 caractères et recommence si le code existe déjà.

```php
public function teacher()
```

Cette méthode retourne l'enseignant propriétaire de la classe.

```php
public function students()
```

Cette méthode retourne les étudiants inscrits dans la classe.

```php
public function uploadedFiles()
```

Cette méthode retourne les fichiers associés à la classe.

### 8. `app/Models/UploadedFile.php`

Rôle du fichier : représenter un fichier téléversé.

```php
protected $fillable = [...]
```

Ce bloc autorise le remplissage des métadonnées du fichier.

```php
protected $casts = [
    'size_bytes' => 'integer',
];
```

Ce bloc convertit la taille du fichier en entier.

```php
public function user()
```

Cette méthode retourne le propriétaire du fichier.

```php
public function classroom()
```

Cette méthode retourne la classe associée au fichier, si elle existe.

### 9. `app/Http/Middleware/EnsureUserHasRole.php`

Rôle du fichier : protéger des routes selon le rôle.

```php
public function handle(Request $request, Closure $next, ...$roles)
```

Cette méthode reçoit la requête, la prochaine action à exécuter et les rôles autorisés.

```php
$user = $request->user();
```

Cette ligne récupère l'utilisateur connecté.

```php
if (! $user || ! $user->is_active || ! in_array($user->role, $roles, true)) {
```

Cette ligne refuse l'accès si l'utilisateur n'existe pas, si son compte est désactivé ou si son rôle n'est pas autorisé.

```php
abort(403, 'This action is not allowed for your role.');
```

Cette ligne renvoie une erreur HTTP 403.

```php
return $next($request);
```

Cette ligne laisse passer la requête si tout est autorisé.

### 10. `app/Http/Kernel.php`

Rôle du fichier : enregistrer les middlewares Laravel.

```php
'role' => \App\Http\Middleware\EnsureUserHasRole::class,
```

Cette ligne rend le middleware utilisable dans les routes avec le nom `role`.

### 11. `app/Http/Controllers/Api/AuthController.php`

Rôle du fichier : gérer l'inscription, la connexion, le profil et la déconnexion.

```php
public function register(Request $request)
```

Cette méthode crée un nouveau compte.

```php
$data = $request->validate([...]);
```

Ce bloc valide les champs reçus.

```php
'role' => ['required', Rule::in(['student', 'teacher'])],
```

Cette ligne empêche la création publique d'un compte administrateur.

```php
$user = User::create([...]);
```

Ce bloc crée l'utilisateur avec un mot de passe haché et un compte actif.

```php
return response()->json($this->tokenResponse($user), 201);
```

Cette ligne renvoie l'utilisateur et son token API avec le statut HTTP 201.

```php
public function login(Request $request)
```

Cette méthode authentifie un utilisateur existant.

```php
if (! $user || ! Hash::check($credentials['password'], $user->password)) {
```

Cette ligne vérifie que l'email existe et que le mot de passe est correct.

```php
if (! $user->is_active) {
```

Cette ligne bloque la connexion si le compte est désactivé.

```php
public function me(Request $request)
```

Cette méthode renvoie l'utilisateur connecté.

```php
public function logout(Request $request)
```

Cette méthode supprime le token courant pour déconnecter l'utilisateur.

```php
private function tokenResponse(User $user)
```

Cette méthode centralise la génération de la réponse contenant `user` et `token`.

### 12. `app/Http/Controllers/Api/ClassroomController.php`

Rôle du fichier : gérer les classes.

```php
public function index(Request $request)
```

Cette méthode liste les classes selon le rôle connecté.

```php
if ($user->isAdmin()) { ... }
elseif ($user->isTeacher()) { ... }
else { ... }
```

Ce bloc applique les règles de visibilité : admin voit tout, enseignant voit ses classes, étudiant voit ses inscriptions.

```php
public function store(Request $request)
```

Cette méthode crée une classe.

```php
$this->ensureTeacher($request);
```

Cette ligne garantit que seul un enseignant peut créer une classe.

```php
Classroom::create([...]);
```

Ce bloc crée la classe avec l'enseignant connecté comme propriétaire.

```php
public function show(Request $request, Classroom $classroom)
```

Cette méthode affiche une classe après vérification des droits.

```php
public function update(Request $request, Classroom $classroom)
```

Cette méthode modifie une classe si l'utilisateur est autorisé.

```php
public function destroy(Request $request, Classroom $classroom)
```

Cette méthode supprime une classe si l'utilisateur est autorisé.

```php
public function join(Request $request)
```

Cette méthode permet à un étudiant de rejoindre une classe avec un code.

```php
$classroom->students()->syncWithoutDetaching([...]);
```

Cette ligne inscrit l'étudiant sans créer de doublon.

```php
public function students(Request $request, Classroom $classroom)
```

Cette méthode retourne la liste des étudiants d'une classe.

Les méthodes privées `ensureTeacher`, `authorizeClassroomView` et `authorizeClassroomManagement` regroupent les règles d'autorisation.

### 13. `app/Http/Controllers/Api/FileController.php`

Rôle du fichier : gérer les uploads et téléchargements.

```php
private const ALLOWED_EXTENSIONS = [...]
```

Cette constante liste les extensions acceptées.

```php
public function index(Request $request)
```

Cette méthode liste les fichiers visibles par l'utilisateur.

```php
if ($user->isTeacher()) { ... } elseif ($user->isStudent()) { ... }
```

Ce bloc limite les fichiers selon le rôle.

```php
public function store(Request $request)
```

Cette méthode téléverse un fichier.

```php
$data = $request->validate([...]);
```

Ce bloc valide la présence du fichier, sa taille maximale et la classe optionnelle.

```php
$extension = strtolower($file->getClientOriginalExtension());
```

Cette ligne récupère l'extension du fichier.

```php
abort_unless(in_array($extension, self::ALLOWED_EXTENSIONS, true), 422, ...);
```

Cette ligne refuse les extensions non supportées.

```php
$path = $file->storeAs('uploads', $storedName, 'local');
```

Cette ligne stocke le fichier dans le disque Laravel local privé.

```php
UploadedFile::create([...]);
```

Ce bloc sauvegarde les métadonnées du fichier.

```php
public function download(Request $request, UploadedFile $file)
```

Cette méthode télécharge un fichier après vérification des droits.

```php
Storage::disk('local')->download($file->path, $file->original_name);
```

Cette ligne renvoie le fichier au navigateur avec son nom original.

Les méthodes privées `authorizeClassroomAccess` et `authorizeFileAccess` empêchent l'accès aux classes et fichiers non autorisés.

### 14. `routes/api.php`

Rôle du fichier : déclarer les endpoints API.

```php
Route::prefix('auth')->group(function () { ... });
```

Ce bloc déclare les routes publiques d'inscription et connexion.

```php
Route::middleware('auth:sanctum')->group(function () { ... });
```

Ce bloc protège les routes qui nécessitent un token Sanctum.

```php
Route::get('/classrooms', ...)
Route::post('/classrooms', ...)
Route::post('/classrooms/join', ...)
```

Ces lignes déclarent les endpoints de gestion des classes.

```php
Route::get('/files', ...)
Route::post('/files', ...)
Route::get('/files/{file}/download', ...)
```

Ces lignes déclarent les endpoints de gestion des fichiers.

### 15. `database/factories/UserFactory.php`

Rôle du fichier : créer des utilisateurs pour les tests.

```php
'role' => 'student',
'is_active' => true,
```

Ces lignes définissent les valeurs par défaut des utilisateurs de test.

```php
public function teacher()
```

Cette méthode crée facilement un enseignant dans les tests.

```php
public function admin()
```

Cette méthode crée facilement un administrateur dans les tests.

### 16. `database/seeders/DatabaseSeeder.php`

Rôle du fichier : insérer des données de développement.

```php
User::updateOrCreate(
    ['email' => 'admin@eduverse.test'],
    [...]
);
```

Ce bloc crée ou met à jour un compte administrateur local.

```php
'password' => Hash::make('password'),
```

Cette ligne hache le mot de passe de développement.

### 17. `phpunit.xml`

Rôle du fichier : configurer les tests.

```xml
<env name="APP_KEY" value="base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA="/>
```

Cette ligne donne une clé d'application fixe à l'environnement de test. Elle évite que les tests Laravel échouent avec une erreur de clé manquante.

```xml
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
```

Ces lignes demandent aux tests d'utiliser SQLite en mémoire. Cela permet de tester sans dépendre d'une base PostgreSQL locale.

## Frontend Vue.js

### 18. `src/main.js`

Rôle du fichier : démarrer l'application Vue.

```js
import { createPinia } from 'pinia'
```

Cette ligne importe Pinia pour gérer l'état global.

```js
import router from './router'
```

Cette ligne importe le routeur Vue.

```js
createApp(App).use(createPinia()).use(router).mount('#app')
```

Ce bloc crée l'application, active Pinia, active le routeur et monte l'application dans l'élément HTML `#app`.

### 19. `src/App.vue`

Rôle du fichier : composant racine.

```vue
<router-view />
```

Cette ligne affiche la page correspondant à la route actuelle.

### 20. `src/services/api.js`

Rôle du fichier : centraliser les appels HTTP.

```js
const api = axios.create({...})
```

Ce bloc crée un client Axios avec l'URL de base de l'API Laravel.

```js
const token = localStorage.getItem('eduverse_token')
```

Cette ligne récupère le token stocké côté navigateur.

```js
config.headers.Authorization = `Bearer ${token}`
```

Cette ligne ajoute automatiquement le token aux requêtes API.

```js
export function getErrorMessage(error)
```

Cette fonction transforme une erreur API en message lisible pour l'utilisateur.

### 21. `src/stores/auth.js`

Rôle du fichier : gérer l'authentification côté frontend.

```js
state: () => ({ token, user, loading })
```

Ce bloc définit les données d'authentification.

```js
isAuthenticated: (state) => Boolean(state.token)
```

Cette ligne indique si l'utilisateur est connecté.

```js
isTeacher / isStudent / isAdmin
```

Ces getters facilitent l'affichage selon le rôle.

```js
setSession(payload)
```

Cette action stocke le token et l'utilisateur dans Pinia et `localStorage`.

```js
clearSession()
```

Cette action supprime la session locale.

```js
register(form), login(form), fetchMe(), logout()
```

Ces actions appellent les endpoints Laravel correspondants.

### 22. `src/router/index.js`

Rôle du fichier : configurer la navigation.

```js
const routes = [...]
```

Ce tableau définit les routes : login, register, dashboard, classes et uploads.

```js
router.beforeEach((to) => { ... })
```

Ce bloc protège les routes privées et redirige les utilisateurs connectés hors des pages invité.

### 23. `src/components/AppLayout.vue`

Rôle du fichier : mise en page principale des pages connectées.

```js
const auth = useAuthStore()
```

Cette ligne récupère l'utilisateur connecté.

```js
const roleLabel = computed(() => { ... })
```

Ce bloc transforme le rôle technique en libellé affichable.

```js
async function logout()
```

Cette fonction appelle la déconnexion puis redirige vers login.

Le template contient la barre latérale, les liens de navigation, le bouton de déconnexion, le titre de page et le profil utilisateur.

### 24. Pages frontend

#### `src/pages/LoginPage.vue`

Cette page contient le formulaire de connexion. Elle appelle `auth.login(form)` puis redirige vers le dashboard.

#### `src/pages/RegisterPage.vue`

Cette page contient le formulaire d'inscription. Elle limite les rôles publics à étudiant ou enseignant.

#### `src/pages/DashboardPage.vue`

Cette page affiche des cartes différentes selon le rôle connecté.

#### `src/pages/ClassroomsPage.vue`

Cette page permet :

- à l'enseignant de créer une classe ;
- à l'étudiant de rejoindre une classe ;
- à tous les utilisateurs autorisés de consulter leurs classes.

#### `src/pages/UploadsPage.vue`

Cette page permet :

- de choisir un fichier ;
- d'associer éventuellement le fichier à une classe ;
- d'envoyer le fichier à Laravel ;
- de consulter les fichiers visibles par l'utilisateur.

### 25. `src/style.css`

Rôle du fichier : définir l'interface de base.

Les blocs principaux sont :

```css
:root
```

Définit la couleur principale, le fond et la police.

```css
.auth-page, .auth-panel, .form-card
```

Définissent les pages de connexion et inscription.

```css
.app-shell, .sidebar, .main-panel, .topbar
```

Définissent la mise en page de l'application connectée.

```css
.dashboard-grid, .split-layout, .item-list
```

Définissent les grilles et listes utilisées dans dashboard, classes et uploads.

```css
@media (max-width: 860px)
```

Adapte l'interface aux écrans plus petits.

## Tests ajoutés

### 26. `tests/Feature/AuthApiTest.php`

Ce fichier teste l'inscription, le refus du rôle admin public, la connexion, le profil et la déconnexion.

### 27. `tests/Feature/ClassroomApiTest.php`

Ce fichier teste la création de classe, l'inscription par code invitation et le refus d'accès à une classe non rejointe.

### 28. `tests/Feature/FileUploadApiTest.php`

Ce fichier teste l'upload valide, le refus d'une extension non supportée, le téléchargement par un enseignant autorisé et le refus d'un téléchargement non autorisé.

## Lot 2 : Passage du backend vers PostgreSQL

### 29. `config/database.php`

Rôle du fichier : définir les connexions de base de données disponibles pour Laravel.

```php
'default' => env('DB_CONNECTION', 'pgsql'),
```

Cette ligne indique que Laravel utilise PostgreSQL par défaut lorsque la variable `DB_CONNECTION` n'est pas définie. La connexion MySQL fournie par le squelette Laravel a été retirée pour éviter toute ambiguïté : Eduverse utilise PostgreSQL comme base relationnelle principale.

### 30. `.env.example`

Rôle du fichier : fournir un modèle de configuration local sans exposer les secrets réels.

```env
DB_CONNECTION=pgsql
# Use DB_HOST=database when Laravel runs inside Docker Compose.
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=eduverse
DB_USERNAME=postgres
DB_PASSWORD=postgres
```

Ces lignes configurent l'exemple d'environnement pour PostgreSQL. `pgsql` est le nom du driver Laravel, `5432` est le port standard de PostgreSQL, et `eduverse` devient le nom recommandé de la base de développement. Le commentaire rappelle que `DB_HOST` doit devenir `database` lorsque Laravel s'exécute dans Docker Compose.

Pré-requis local : PHP doit charger l'extension `pdo_pgsql`, sinon Laravel ne pourra pas ouvrir une connexion PostgreSQL même si la configuration du projet est correcte.

### 31. `config/queue.php`

Rôle du fichier : configurer les files d'attente et l'enregistrement des jobs échoués.

```php
'database' => env('DB_CONNECTION', 'pgsql'),
```

Cette ligne indique que les jobs échoués utilisent PostgreSQL comme connexion par défaut si aucune autre connexion n'est fournie.
