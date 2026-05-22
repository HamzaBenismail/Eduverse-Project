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

## Lot 3 : Extraction de texte, service IA Python/Ollama et transformation en notes

### 32. `database/migrations/2026_05_22_000004_add_content_processing_fields_to_uploaded_files_table.php`

Rôle du fichier : ajouter les champs nécessaires au traitement des contenus téléversés.

```php
$table->longText('extracted_text')->nullable();
```

Cette ligne stocke le texte extrait depuis le fichier original.

```php
$table->json('extraction_metadata')->nullable();
$table->timestamp('extracted_at')->nullable();
```

Ces lignes stockent les informations techniques de l'extraction et sa date d'exécution.

```php
$table->string('notes_title')->nullable();
$table->longText('notes_markdown')->nullable();
```

Ces lignes stockent le titre et les notes techniques générées en Markdown.

```php
$table->json('notes_metadata')->nullable();
$table->timestamp('notes_generated_at')->nullable();
$table->text('processing_error')->nullable();
```

Ces lignes conservent les métadonnées IA, la date de génération et le dernier message d'erreur éventuel.

### 33. `app/Models/UploadedFile.php`

Les nouveaux champs ont été ajoutés à `$fillable` afin que Laravel puisse les mettre à jour de manière contrôlée.

```php
'extraction_metadata' => 'array',
'extracted_at' => 'datetime',
'notes_metadata' => 'array',
'notes_generated_at' => 'datetime',
```

Ces casts transforment automatiquement les colonnes JSON en tableaux PHP et les dates en objets date Laravel.

### 34. `config/services.php` et `.env.example`

```php
'ai_service' => [
    'url' => env('AI_SERVICE_URL', 'http://127.0.0.1:8001'),
    'timeout' => env('AI_SERVICE_TIMEOUT', 90),
],
```

Ce bloc déclare l'URL et le délai maximal du microservice Python. Le backend Laravel n'appelle pas Ollama directement : il passe par ce service interne.

```env
AI_SERVICE_URL=http://127.0.0.1:8001
AI_SERVICE_TIMEOUT=90
```

Ces variables permettent de changer l'adresse du service IA sans modifier le code.

### 35. `app/Services/AiContentService.php`

Rôle du fichier : centraliser les appels HTTP de Laravel vers le service Python.

```php
Storage::disk('local')->get($file->path);
```

Cette ligne lit le fichier depuis le stockage privé Laravel.

```php
'content_base64' => base64_encode($contents),
```

Cette ligne transforme le fichier en base64 pour l'envoyer proprement au service Python dans une requête JSON.

```php
$this->client()->post('/extract-text', [...]);
```

Cette ligne appelle l'endpoint Python responsable de l'extraction de texte.

```php
$this->client()->post('/generate-notes', [...]);
```

Cette ligne appelle l'endpoint Python responsable de la génération de notes via Ollama.

```php
Http::baseUrl(...)->timeout(...)->acceptJson()->asJson();
```

Ce bloc construit un client HTTP commun avec URL de base, délai maximal et format JSON.

### 36. `app/Http/Controllers/Api/FileController.php`

Trois nouvelles actions ont été ajoutées.

```php
public function extractText(...)
```

Cette méthode vérifie l'accès au fichier, confirme que le fichier existe sur le disque privé, puis déclenche l'extraction.

```php
public function generateNotes(...)
```

Cette méthode génère les notes techniques. Si le texte n'est pas encore extrait, elle lance d'abord l'extraction automatiquement.

```php
public function notes(...)
```

Cette méthode renvoie les notes générées pour l'affichage frontend.

```php
private function runTextExtraction(...)
```

Cette méthode privée évite de dupliquer la logique d'extraction entre l'endpoint d'extraction et l'endpoint de génération des notes.

Les statuts utilisés dans ce lot sont : `extracting`, `extracted`, `transforming`, `notes_ready` et `failed`.

### 37. `routes/api.php`

```php
Route::post('/files/{file}/extract-text', ...);
Route::post('/files/{file}/notes', ...);
Route::get('/files/{file}/notes', ...);
```

Ces routes ajoutent l'extraction, la transformation en notes et la consultation des notes.

### 38. `ai-service/app/main.py`

Rôle du fichier : exposer l'API FastAPI du service IA.

```python
load_dotenv()
```

Cette ligne charge les variables d'environnement du service IA.

```python
@app.post("/extract-text")
```

Cet endpoint reçoit un fichier encodé en base64 et renvoie le texte extrait.

```python
@app.post("/generate-notes")
```

Cet endpoint reçoit du texte déjà extrait et renvoie des notes techniques en Markdown.

### 39. `ai-service/app/schemas.py`

Ce fichier définit les schémas Pydantic des requêtes et réponses.

`ExtractTextRequest` valide le nom du fichier, son type MIME et son contenu base64.

`GenerateNotesRequest` valide le titre, le texte source et le niveau d'assistance IA.

`ExtractTextResponse` et `GenerateNotesResponse` structurent les réponses envoyées à Laravel.

### 40. `ai-service/app/services/extraction.py`

Rôle du fichier : extraire du texte depuis plusieurs formats.

```python
TEXT_EXTENSIONS = {...}
```

Ce bloc liste les fichiers lus comme texte simple : TXT, Markdown, JSON, HTML, CSS, JavaScript, Python, Java, C, C++, PHP.

```python
base64.b64decode(content_base64, validate=True)
```

Cette ligne reconstruit les octets du fichier à partir du JSON reçu.

```python
extract_pdf(...)
extract_docx(...)
extract_pptx(...)
```

Ces fonctions utilisent respectivement `pypdf`, `python-docx` et `python-pptx`.

```python
normalize_text(...)
```

Cette fonction nettoie les espaces inutiles et conserve un texte lisible pour l'IA.

### 41. `ai-service/app/services/ollama.py`

Rôle du fichier : construire le prompt et communiquer avec Ollama.

```python
OLLAMA_BASE_URL = os.getenv(...)
OLLAMA_MODEL = os.getenv(...)
```

Ces lignes rendent le modèle et l'adresse Ollama configurables.

```python
client.post("/api/generate", json={...})
```

Cette ligne appelle l'API locale d'Ollama.

```python
build_notes_prompt(...)
```

Cette fonction prépare un prompt pédagogique demandant des notes techniques structurées en français.

```python
fallback_notes(...)
```

Cette fonction produit une réponse de développement lorsque `AI_ALLOW_FALLBACK=true` et qu'Ollama n'est pas joignable.

### 42. `ai-service/requirements.txt` et `ai-service/.env.example`

Les paquets `pypdf`, `python-docx` et `python-pptx` ont été ajoutés pour l'extraction de fichiers pédagogiques.

Le fichier `.env.example` documente :

- `OLLAMA_BASE_URL` ;
- `OLLAMA_MODEL` ;
- `OLLAMA_TIMEOUT` ;
- `OLLAMA_MAX_CHARS` ;
- `OLLAMA_NUM_PREDICT` ;
- `OLLAMA_TEMPERATURE` ;
- `AI_ALLOW_FALLBACK`.

`OLLAMA_TIMEOUT` est volontairement inférieur à `AI_SERVICE_TIMEOUT` côté Laravel. Ainsi, si Ollama est trop lent, le service Python peut renvoyer une réponse de développement avant que Laravel ne coupe la requête.

### 43. `frontend/src/pages/UploadsPage.vue`

La page des uploads affiche maintenant les actions liées au traitement de contenu.

```js
extractText(file)
```

Cette fonction appelle Laravel pour extraire le texte d'un fichier.

```js
generateNotes(file)
```

Cette fonction appelle Laravel pour transformer le contenu en notes techniques.

```js
loadNotes(file)
```

Cette fonction récupère les notes générées et les affiche dans la page.

```js
statusLabel(status)
```

Cette fonction transforme les statuts techniques en libellés plus lisibles.

### 44. `frontend/src/style.css`

Des styles ont été ajoutés pour :

- les boutons secondaires ;
- les actions de fichier ;
- les erreurs de traitement ;
- le panneau de prévisualisation Markdown des notes.

### 45. `tests/Feature/FileUploadApiTest.php`

Deux tests ont été ajoutés.

```php
Http::fake([...]);
```

Cette ligne simule le service Python sans dépendre d'un vrai serveur IA pendant les tests.

Le premier test vérifie l'extraction de texte d'un fichier téléversé.

Le deuxième test vérifie la génération et la consultation des notes.

### 46. `ai-service/tests/test_ai_service.py`

Ce fichier teste directement le microservice Python.

Le premier test envoie un fichier texte encodé en base64 à `/extract-text` et vérifie que le texte est correctement extrait.

Le deuxième test force une URL Ollama locale indisponible et vérifie que le mode `AI_ALLOW_FALLBACK=true` produit quand même des notes Markdown de développement.

### 47. `.gitignore`

Les dossiers temporaires Python générés par les outils de test et de lint ont été ignorés :

- `pytest-cache-files-*` ;
- `eduverse-platform/ai-service/.tmp/`.

Cela évite que Git tente de suivre des caches locaux ou des dossiers temporaires verrouillés par Windows.

## Lot 4 : Génération d'évaluations, passage d'évaluations et correction automatique

### 48. `database/migrations/2026_05_22_000005_create_assessments_table.php`

Rôle du fichier : créer la table principale des évaluations.

```php
$table->foreignId('classroom_id')->constrained()->cascadeOnDelete();
$table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
```

Ces lignes relient chaque évaluation à une classe et à l'enseignant créateur.

```php
$table->foreignId('source_file_id')->nullable()->constrained('uploaded_files')->nullOnDelete();
```

Cette ligne garde le lien avec le fichier utilisé pour générer l'évaluation.

```php
$table->string('question_mode')->default('mixed');
```

Cette ligne stocke le type choisi par l'enseignant : `open`, `multiple_choice` ou `mixed`.

```php
$table->string('status')->default('draft');
$table->timestamp('published_at')->nullable();
```

Ces lignes permettent de garder une évaluation en brouillon ou de la publier pour les étudiants.

### 49. `database/migrations/2026_05_22_000006_create_assessment_questions_table.php`

Rôle du fichier : créer les questions d'une évaluation.

```php
$table->string('type');
```

Cette ligne distingue les QCM des questions ouvertes.

```php
$table->json('options')->nullable();
$table->string('correct_option')->nullable();
```

Ces lignes stockent les choix et la bonne réponse d'un QCM.

```php
$table->text('expected_answer')->nullable();
```

Cette ligne stocke la réponse attendue pour corriger une question ouverte.

### 50. `database/migrations/2026_05_22_000007_create_assessment_submissions_table.php`

Rôle du fichier : stocker les copies étudiantes et les réponses détaillées.

```php
$table->unique(['assessment_id', 'student_id']);
```

Cette ligne limite la première version à une copie par étudiant et par évaluation.

```php
$table->decimal('total_score', 6, 2);
$table->decimal('max_score', 6, 2);
```

Ces lignes stockent la note obtenue et la note maximale.

La table `assessment_answers` garde chaque réponse, son score, son feedback et les métadonnées de correction.

### 51. Modèles `Assessment`, `AssessmentQuestion`, `AssessmentSubmission`, `AssessmentAnswer`

Ces modèles représentent les nouvelles entités métier.

`Assessment` relie une évaluation à sa classe, son enseignant, son fichier source, ses questions et ses soumissions.

`AssessmentQuestion` stocke le type de question, l'énoncé, les options, la réponse attendue et les points.

`AssessmentSubmission` représente la copie d'un étudiant.

`AssessmentAnswer` représente une réponse corrigée.

### 52. `app/Services/AiContentService.php`

Deux méthodes ont été ajoutées.

```php
generateAssessment(array $payload)
```

Cette méthode appelle `/generate-assessment` sur le service Python.

```php
gradeOpenAnswer(array $payload)
```

Cette méthode appelle `/grade-open-answer` pour corriger une question ouverte.

### 53. `app/Http/Controllers/Api/AssessmentController.php`

Rôle du fichier : gérer tout le cycle d'une évaluation.

```php
index()
```

Cette méthode liste les évaluations visibles selon le rôle : l'enseignant voit ses évaluations, l'étudiant voit uniquement les évaluations publiées de ses classes.

```php
store()
```

Cette méthode permet à l'enseignant de générer une évaluation depuis un fichier déjà extrait ou transformé en notes.

```php
publish()
```

Cette méthode rend une évaluation visible aux étudiants.

```php
submit()
```

Cette méthode reçoit les réponses d'un étudiant, corrige les QCM dans Laravel et demande au service Python de corriger les questions ouvertes.

```php
gradeQuestion()
```

Cette méthode choisit la stratégie de correction selon le type de question.

```php
fallbackOpenAnswerGrade()
```

Cette méthode applique une correction heuristique par mots-clés si le service IA n'est pas disponible.

### 54. `routes/api.php`

Les routes suivantes ont été ajoutées :

```php
GET /api/assessments
POST /api/assessments
GET /api/assessments/{assessment}
POST /api/assessments/{assessment}/publish
POST /api/assessments/{assessment}/submit
GET /api/assessments/{assessment}/submissions
```

Elles couvrent la génération, la publication, le passage et la consultation des soumissions.

### 55. `ai-service/app/schemas.py`

Les schémas Pydantic suivants ont été ajoutés :

- `GenerateAssessmentRequest` ;
- `GeneratedQuestion` ;
- `GenerateAssessmentResponse` ;
- `GradeOpenAnswerRequest` ;
- `GradeOpenAnswerResponse`.

Ils garantissent que les échanges entre Laravel et Python restent structurés.

### 56. `ai-service/app/main.py`

Deux endpoints ont été ajoutés.

```python
@app.post("/generate-assessment")
```

Cet endpoint génère des questions selon le mode demandé : QCM, questions ouvertes ou mixte.

```python
@app.post("/grade-open-answer")
```

Cet endpoint corrige une réponse ouverte et retourne un score avec feedback.

### 57. `ai-service/app/services/ollama.py`

Le service Ollama gère maintenant :

- la génération de notes ;
- la génération d'évaluations ;
- la correction de réponses ouvertes ;
- les réponses de secours en développement.

```python
build_assessment_prompt(...)
```

Cette fonction demande à Ollama de retourner uniquement un JSON avec les questions.

```python
parse_json_response(...)
```

Cette fonction extrait un objet JSON même si le modèle ajoute accidentellement du texte autour.

```python
fallback_assessment(...)
```

Cette fonction produit une évaluation simple lorsque Ollama n'est pas joignable.

```python
fallback_open_grade(...)
```

Cette fonction corrige une réponse ouverte par recouvrement de mots-clés.

### 58. `frontend/src/pages/AssessmentsPage.vue`

Rôle du fichier : interface des évaluations.

Côté enseignant, la page permet de choisir une classe, un support source, un type de questions, un nombre de questions et une durée.

Côté étudiant, la page permet d'ouvrir une évaluation publiée, de répondre aux QCM ou aux questions ouvertes, puis de soumettre la copie.

Après soumission, le score total et le feedback par question sont affichés.

### 59. `frontend/src/router/index.js` et `frontend/src/components/AppLayout.vue`

La route `/assessments` a été ajoutée.

La navigation principale contient maintenant un lien `Evaluations`.

### 60. `tests/Feature/AssessmentApiTest.php`

Ce fichier teste :

- la génération d'une évaluation mixte par un enseignant ;
- la soumission d'une copie par un étudiant ;
- la correction automatique QCM et question ouverte ;
- la visibilité limitée aux classes rejointes.

### 61. `ai-service/tests/test_ai_service.py`

Deux tests supplémentaires vérifient :

- la génération d'une évaluation QCM en mode fallback ;
- la correction d'une réponse ouverte en mode fallback.
