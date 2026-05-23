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

Cette ancienne fonction de secours a ete retiree ensuite. Les evaluations ne doivent plus etre produites localement lorsque Ollama echoue.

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

## Lot 5 : Personnalisation avancée des évaluations et validation des notes

### 62. `database/migrations/2026_05_22_000008_refine_assessments_for_editing_and_review.php`

Rôle du fichier : ajouter les éléments nécessaires aux évaluations multi-sources et à la validation manuelle des notes.

```php
Schema::create('assessment_uploaded_file', ...)
```

Cette table pivot permet à une évaluation d'être générée depuis plusieurs supports de cours.

```php
$table->string('grading_status')->default('temp');
```

Cette ligne distingue une note temporaire d'une note finale validée par l'enseignant.

```php
$table->timestamp('finalized_at')->nullable();
$table->foreignId('finalized_by')->nullable();
```

Ces lignes enregistrent le moment et l'utilisateur qui valide la note finale.

```php
$table->boolean('teacher_adjusted')->default(false);
```

Cette ligne indique qu'une réponse a été ajustée manuellement par l'enseignant.

### 63. Modèles d'évaluation mis à jour

`Assessment` possède maintenant une relation `sourceFiles()` pour représenter plusieurs supports.

`AssessmentSubmission` possède `grading_status`, `finalized_at`, `finalized_by` et la méthode `isFinal()`.

`AssessmentAnswer` possède `teacher_adjusted` pour tracer les corrections manuelles.

### 64. `AssessmentController.php` enrichi

La génération accepte maintenant :

- `source_file_ids` : plusieurs fichiers sources ;
- `multiple_choice_count` : nombre de QCM ;
- `open_question_count` : nombre de questions ouvertes ;
- `question_order` : `mixed`, `mcq_first`, `open_first` ou `as_generated`.

```php
update()
```

Cette méthode permet à l'enseignant de modifier le titre, la durée et toutes les questions avant les premières soumissions.

```php
reviewSubmission()
```

Cette méthode permet à l'enseignant d'ajuster les scores et feedbacks, puis de valider la note finale.

```php
assessmentForResponse()
```

Cette méthode affiche les réponses correctes seulement aux enseignants et administrateurs. Les étudiants ne reçoivent pas les bonnes réponses dans la consultation d'une évaluation.

### 65. Routes d'évaluation ajoutées

```php
PUT /api/assessments/{assessment}
PUT /api/assessment-submissions/{submission}/review
```

La première route sauvegarde l'évaluation éditée. La deuxième finalise une copie après correction enseignant.

### 66. Service IA amélioré

`GenerateAssessmentRequest` contient maintenant les nombres exacts de QCM et de questions ouvertes, ainsi que l'ordre souhaité.

Le prompt de génération demande explicitement :

- des questions liées à des notions concrètes du cours ;
- des distracteurs plausibles mais faux pour les QCM ;
- des réponses attendues utiles pour la correction pédagogique.

Historique : ce lot avait encore une generation de secours locale plus stricte. Elle a ete supprimee au lot 13, car les evaluations doivent maintenant etre creees uniquement par Ollama.

### 67. `AssessmentsPage.vue` redesign

La page est devenue un espace de travail en trois zones :

- génération d'évaluation à gauche ;
- liste des évaluations au centre ;
- édition, passage ou correction à droite.

L'enseignant peut maintenant :

- choisir plusieurs supports sources ;
- définir le nombre exact de QCM et de questions ouvertes ;
- choisir l'ordre des questions ;
- modifier les énoncés, options, bonnes réponses, réponses attendues et points ;
- ajouter ou supprimer une question ;
- déplacer les questions vers le haut ou vers le bas ;
- sauvegarder puis publier ;
- revoir les copies étudiantes ;
- modifier les scores et feedbacks ;
- valider la note finale.

L'étudiant reçoit d'abord une `Temp Grade`. Après validation par l'enseignant, la note devient `Final Grade`.

### 68. Styles frontend ajoutés

`style.css` contient maintenant les styles de l'espace d'évaluation :

- `assessment-workspace` ;
- `file-pick-list` ;
- `editor-toolbar` ;
- `editable-question` ;
- `review-panel`.

Ces styles rendent l'interface plus adaptée à un travail enseignant dense : sélection de supports, édition rapide et correction des copies.

## Lot 6 : Qualité des questions générées et sélection propre des supports

Ce lot corrige un problème observé pendant les tests manuels : une évaluation créée depuis un cours Java pouvait contenir des références à `Ollama` ou `Eduverse`. La cause était double : le backend pouvait envoyer les notes IA de secours au lieu du texte extrait du cours, et le prompt Python ne filtrait pas assez les termes liés à la plateforme.

### 69. `app/Http/Controllers/Api/AssessmentController.php`

Rôle du changement : garantir que la génération d'évaluation part du cours réel, pas du texte technique généré par la plateforme.

```php
$content = $this->assessmentSourceContent($file);
```

Cette ligne remplace l'ancien choix automatique entre `notes_markdown` et `extracted_text`. Le contrôleur appelle maintenant une méthode dédiée qui donne la priorité au texte extrait.

```php
private function assessmentSourceContent(UploadedFile $file): string
```

Cette méthode lit d'abord `extracted_text`. Si le texte extrait existe, il est utilisé pour l'évaluation. Les notes Markdown ne sont utilisées qu'en second choix, lorsque le texte extrait est vide.

```php
$extractedText = $this->sanitizeAssessmentSource((string) $file->extracted_text);
```

Cette ligne nettoie le texte extrait avant de l'envoyer au service Python.

```php
return $this->sanitizeAssessmentSource((string) $file->notes_markdown);
```

Cette ligne applique le même nettoyage aux notes Markdown lorsqu'elles sont le seul contenu disponible.

```php
private function sanitizeAssessmentSource(string $content): string
```

Cette méthode retire les lignes qui mentionnent `Ollama`, `Eduverse`, `fallback`, `assistant IA` ou `service IA`. Elle supprime aussi certains titres génériques issus des notes de secours.

### 70. `ai-service/app/services/ollama.py`

Rôle du changement : rendre la génération d'évaluations plus stricte et plus proche du cours.

```python
BANNED_ASSESSMENT_TERMS = (...)
```

Cette constante liste les mots interdits dans les questions générées : `ollama`, `eduverse`, `fallback`, `assistant ia`, `service ia`, `support` et quelques formulations techniques liées à la source.

```python
clean_source_text = sanitize_assessment_source(source_text)
```

Cette ligne nettoie le texte avant de construire le prompt. Depuis le lot 13, ce nettoyage ne sert plus a lancer une generation locale de secours.

```python
if len(questions) < mcq_count + oq_count:
    raise ValueError(...)
```

Ce bloc etait l'ancien comportement strict. Depuis le lot 13, une reponse Ollama incomplete peut produire un brouillon partiel si au moins une question valide existe ; aucune generation locale ne complete les questions manquantes.

```python
Tu es un generateur d'evaluations pedagogiques...
```

Le prompt ne présente plus le modèle comme `Eduverse`. Il lui demande de générer des questions de cours et de ne jamais utiliser les mots de plateforme dans les énoncés, options ou réponses attendues.

```python
if contains_banned_assessment_terms(item):
    continue
```

Cette ligne filtre chaque question normalisée. Une question qui mentionne la plateforme ou des mots meta est ignorée.

```python
def sanitize_assessment_source(source_text: str) -> str:
```

Cette fonction nettoie les lignes contenant des traces de fallback, puis remplace le mot `support` par `cours` pour éviter des énoncés comme "selon le support".

```python
def contains_banned_assessment_terms(value: Any) -> bool:
```

Cette fonction inspecte récursivement les questions, options, réponses attendues et métadonnées. Les mots simples sont comparés comme mots entiers afin de ne pas bloquer un texte anglais légitime comme "Java supports inheritance".

### 71. `frontend/src/pages/AssessmentsPage.vue`

Rôle du changement : remplacer la liste de cases visibles par un sélecteur compact et recherchable.

```js
const sourceDropdownOpen = ref(false)
const sourceSearch = ref('')
```

Ces deux états pilotent l'ouverture du menu et le texte saisi dans la recherche.

```js
const filteredSourceFiles = computed(() => { ... })
```

Ce computed filtre les fichiers disponibles selon la classe choisie et la recherche saisie.

```js
const selectedSourceFiles = computed(() => { ... })
```

Ce computed retrouve les fichiers déjà sélectionnés afin d'afficher un résumé lisible.

```js
const sourceDropdownLabel = computed(() => { ... })
```

Ce computed affiche soit "Choisir les supports", soit le nom du fichier choisi, soit le nombre de supports sélectionnés.

```js
function handleClassroomChange() { ... }
```

Cette fonction vide la sélection de supports quand l'enseignant change de classe. Cela évite d'envoyer par erreur un fichier rattaché à une autre classe.

```vue
<button class="source-trigger" ...>
```

Ce bouton remplace la liste permanente de checkboxes. Il ouvre le menu de sélection.

```vue
<input v-model="sourceSearch" type="search" placeholder="Rechercher un support" />
```

Ce champ permet de retrouver rapidement un fichier quand la classe contient beaucoup de supports.

```vue
<label v-for="file in filteredSourceFiles" ...>
```

Les checkboxes existent toujours, mais elles sont maintenant rangées dans le menu déroulant filtré.

### 72. `frontend/src/style.css`

Rôle du changement : styliser le nouveau sélecteur multi-supports.

```css
.source-trigger { ... }
```

Cette classe donne au bouton l'apparence d'un champ de formulaire compact.

```css
.source-menu { ... }
```

Cette classe encadre le menu déroulant et garde la sélection lisible dans le panneau de génération.

```css
.source-search-field { ... }
```

Cette classe aligne l'icône de recherche et le champ de recherche.

```css
.source-options { max-height: 220px; overflow: auto; }
```

Ce bloc limite la hauteur de la liste et permet de défiler quand il y a beaucoup de fichiers.

### 73. Tests ajoutés

`AssessmentApiTest` contient maintenant un test qui vérifie que Laravel privilégie le texte extrait avant les notes générées lorsque l'ancien endpoint texte est utilisé, et que le payload ne contient pas `Ollama` ou `Eduverse`.

`test_ai_service.py` contient maintenant un test qui force le mode fallback et vérifie que les questions générées depuis un cours Java ne contiennent pas `ollama`, `eduverse` ou `support`.

## Lot 7 : Génération d'évaluations à partir des fichiers originaux

Ce lot applique la nouvelle décision fonctionnelle : pour générer une évaluation, le service IA doit recevoir les fichiers sélectionnés par l'enseignant, les lire lui-même, puis produire les questions. Cela évite de dépendre uniquement d'un texte extrait ou de notes déjà stockées côté Laravel.

### 74. `ai-service/app/schemas.py`

Rôle du changement : ajouter un contrat JSON pour envoyer plusieurs fichiers au service IA.

```python
class AssessmentSourceFile(BaseModel):
```

Cette classe représente un fichier envoyé par Laravel. Elle contient le nom du fichier, son type MIME et son contenu encodé en base64.

```python
class GenerateAssessmentFromFilesRequest(BaseModel):
```

Cette classe reprend les mêmes paramètres que la génération d'évaluation classique, mais remplace `source_text` par `files`.

```python
files: List[AssessmentSourceFile] = Field(..., min_length=1)
```

Cette ligne impose au moins un fichier. Le professeur peut sélectionner plusieurs supports, et le service les combine avant la génération.

### 75. `ai-service/app/main.py`

Rôle du changement : exposer un endpoint qui lit réellement les fichiers avant de générer les questions.

```python
@app.post("/generate-assessment-from-files", response_model=GenerateAssessmentResponse)
```

Cette route reçoit les fichiers sélectionnés dans l'interface enseignant.

```python
text, metadata = extract_text_from_payload(...)
```

Cette ligne réutilise le même moteur d'extraction que l'upload : texte simple, PDF, DOCX et PPTX.

```python
source_sections.append(f"## {source_file.filename}\n\n{text}")
```

Chaque fichier devient une section nommée. Le modèle reçoit ainsi le contenu du cours avec le nom du support d'origine.

```python
source_text="\n\n---\n\n".join(source_sections)
```

Cette ligne combine plusieurs fichiers en un seul contexte de cours proprement séparé.

```python
metadata["source_mode"] = "uploaded_files"
metadata["file_sources"] = file_metadata
```

Ces métadonnées indiquent que l'évaluation a été générée depuis les fichiers originaux, et conservent les informations d'extraction de chaque support.

### 76. `ai-service/app/services/ollama.py`

Rôle du changement : renforcer la qualité des questions lorsque le modèle reçoit le contenu lu depuis les fichiers.

```python
GENERIC_ASSESSMENT_PATTERNS = (...)
```

Cette constante liste les formulations trop vagues à rejeter, comme `idée principale`, `concept important` ou `résume le mieux`.

```python
Chaque question doit viser un element explicitement present dans le cours...
```

Cette contrainte ajoutée au prompt force le modèle à viser des éléments concrets : syntaxe, mot-clé, classe, méthode, règle, exemple ou définition.

```python
if contains_generic_assessment_pattern(item):
    continue
```

Cette ligne ignore les questions qui restent trop génériques malgré le prompt.

### 77. `app/Services/AiContentService.php`

Rôle du changement : permettre à Laravel d'envoyer les fichiers privés au service Python.

```php
public function generateAssessmentFromFiles(array $payload, $sourceFiles): array
```

Cette méthode construit la requête vers `/generate-assessment-from-files`.

```php
Storage::disk('local')->exists($sourceFile->path)
```

Cette ligne vérifie que le fichier existe encore dans le stockage privé Laravel.

```php
'content_base64' => base64_encode(Storage::disk('local')->get($sourceFile->path)),
```

Cette ligne lit le fichier privé et l'encode en base64 pour l'envoyer dans un JSON.

### 78. `app/Http/Controllers/Api/AssessmentController.php`

Rôle du changement : utiliser les fichiers originaux comme chemin principal de génération.

```php
$assessmentPayload = [...]
```

Ce tableau regroupe le titre, le type de questions, le nombre de QCM, le nombre de questions ouvertes, l'ordre et le niveau IA.

```php
$result = $aiContentService->generateAssessmentFromFiles($assessmentPayload, $sourceFiles);
```

Cette ligne devient le chemin principal : l'évaluation est générée depuis les fichiers sélectionnés.

```php
$sourceText = $this->buildSourceText($sourceFiles);
```

Cette ligne reste utilisée seulement en secours. Si l'envoi direct des fichiers échoue, Laravel peut encore tenter l'ancien chemin basé sur le texte extrait ou les notes.

```php
'source_mode' => 'cached_text_fallback'
```

Cette métadonnée indique qu'une génération n'a pas utilisé le chemin principal par fichiers, mais le texte déjà stocké.

### 79. Tests ajoutés ou adaptés

`AssessmentApiTest` vérifie maintenant que la génération appelle `/generate-assessment-from-files`, que le payload ne contient pas `source_text`, et que le fichier original est bien envoyé en base64.

`test_ai_service.py` vérifie maintenant que `/generate-assessment-from-files` extrait le contenu d'un fichier texte et retourne des questions avec les métadonnées `source_mode` et `file_sources`.

## Lot 8 : Suppression du fallback heuristique des évaluations

Ce lot corrige le problème des questions répétées du type `Quelle affirmation est correcte concernant programmation / orientée / objetpr ?`. Cette phrase venait de la génération locale de secours, pas du cours. La décision prise est donc simple : une évaluation doit être générée par Ollama et validée par des règles de qualité, sinon elle échoue clairement. Le système ne fabrique plus de questions heuristiques faibles.

### 80. `ai-service/app/services/ollama.py`

Rôle du changement : bloquer les questions répétitives, nettoyer davantage le cours et supprimer la génération d'évaluation de secours.

```python
clean_source_text = prepare_assessment_source(source_text)
```

Cette ligne remplace le nettoyage minimal par une préparation plus stricte du cours avant le prompt.

```python
if not clean_source_text:
    raise HTTPException(...)
```

Cette vérification empêche de générer une évaluation si le nettoyage retire tout le contenu exploitable.

```python
metadata["quality_gate"] = "strict_ollama_validated"
```

Cette métadonnée indique que les questions viennent d'Ollama et ont passé les filtres de qualité.

```python
raise HTTPException(status_code=502, detail="Assessment generation failed quality validation...")
```

Cette erreur remplace l'ancien fallback. Si Ollama est indisponible ou produit des questions invalides, le professeur reçoit une erreur explicite au lieu d'une mauvaise évaluation.

```python
seen_prompts = set()
```

Cet ensemble mémorise les énoncés déjà acceptés.

```python
prompt_key = question_fingerprint(prompt)
```

Cette ligne transforme l'énoncé en empreinte normalisée afin de détecter les doublons malgré les différences mineures de ponctuation.

```python
if contains_generic_assessment_pattern(item):
    continue
```

Cette règle rejette maintenant aussi les formulations comme `quelle affirmation est correcte concernant`.

```python
def prepare_assessment_source(source_text: str) -> str:
```

Cette fonction prépare le texte du cours avant l'envoi au modèle. Elle retire les puces, les traces de professeur comme `Pr:` ou `M. GHAILANI`, les numéros isolés, les doublons et certaines lignes de bruit.

```python
def is_course_noise_line(line: str) -> bool:
```

Cette fonction identifie les lignes qui ressemblent à des métadonnées de document plutôt qu'à du contenu pédagogique.

```python
def deduplicate_preserving_order(lines: List[str]) -> List[str]:
```

Cette fonction garde l'ordre du cours tout en supprimant les lignes répétées.

### 81. `ai-service/.env.example`

```env
AI_ALLOW_FALLBACK=true
```

Cette variable reste utile pour les notes et la correction automatique des questions ouvertes.

```env
# Applies to notes and open-answer grading only. Assessment generation is strict...
```

Ce commentaire précise que les évaluations n'utilisent plus de fallback heuristique.

### 82. Tests adaptés

`test_ai_service.py` simule maintenant Ollama avec des réponses contrôlées pour tester la génération d'évaluations sans dépendre d'un vrai modèle pendant les tests.

Un nouveau test vérifie que, même si `AI_ALLOW_FALLBACK=true`, l'indisponibilité d'Ollama retourne une erreur `502` pour les évaluations au lieu de produire des questions locales de mauvaise qualité.

## Lot 9 : Diagnostic des erreurs Ollama

Ce lot améliore le message d'erreur lorsque Ollama refuse de générer une réponse. Le cas observé est un `500 Internal Server Error` causé par un manque de mémoire disponible pour charger `llama3.1`.

### 83. `ai-service/app/services/ollama.py`

Rôle du changement : afficher la vraie raison renvoyée par Ollama.

```python
if response.is_error:
    raise ValueError(ollama_error_message(response, model))
```

Cette condition remplace le `raise_for_status()` générique dans la génération principale. Elle permet de lire le corps JSON renvoyé par Ollama avant de construire l'erreur.

```python
def ollama_error_message(response: httpx.Response, model: str) -> str:
```

Cette fonction extrait `error` ou `detail` depuis la réponse Ollama. Si Ollama répond par exemple que le modèle demande plus de mémoire que celle disponible, ce message remonte maintenant jusqu'à Laravel.

```python
if "requires more system memory" in detail.lower():
```

Cette condition ajoute une recommandation pratique : installer un modèle plus petit, par exemple `qwen2.5:3b`, puis le configurer dans `.env`.

### 84. `ai-service/.env.example`

```env
# Low-memory alternative: run `ollama pull qwen2.5:3b`, then use OLLAMA_MODEL=qwen2.5:3b.
```

Ce commentaire documente une configuration plus adaptée aux machines qui ne peuvent pas charger `llama3.1`.

## Lot 10 : Generation d'evaluations ancrees dans le cours

Ce lot corrige le probleme des questions generiques ou hors sujet. La generation d'evaluations ne demande plus a Ollama de produire tout l'examen en une seule reponse. Le service extrait d'abord des faits courts depuis le cours, puis demande une question a la fois pour chaque fait.

### 85. `ai-service/app/services/ollama.py`

Role du changement : transformer la generation d'evaluations en boucle controlee, avec validation stricte de chaque question.

```python
facts = assessment_facts(source_text[:max_chars])
```

Cette ligne decoupe le contenu nettoye en faits pedagogiques exploitables. Chaque fait devient une petite base de generation pour une question.

```python
next_type = next_required_question_type(...)
```

Cette fonction choisit le prochain type de question attendu selon le nombre de QCM, le nombre de questions ouvertes et l'ordre demande par l'enseignant.

```python
prompt = build_fact_question_prompt(...)
```

Le prompt ne contient qu'un seul fait du cours. Cette decision reduit les hallucinations, car le modele ne voit pas toute la plateforme ou tout le document a la fois.

```python
content, last_metadata = await ollama_generate(prompt, num_predict=num_predict, json_format=True)
```

L'appel active maintenant le mode JSON d'Ollama pour les evaluations. Cela force le modele a repondre avec un objet JSON plus facile a valider.

```python
default_source_quote=fact
```

Lorsque le petit modele local oublie `metadata.source_quote`, le service reutilise le fait exact donne au modele. Cette correction reste sure, car la generation de ce tour n'a recu qu'un seul fait du cours.

```python
if source_text and not is_grounded_question(item, source_text):
    continue
```

Cette verification rejette toute question dont la citation n'existe pas dans le cours nettoye.

```python
if source_text and not has_grounded_answer(item):
    continue
```

Cette verification rejette un QCM si la bonne reponse ne partage aucun mot important avec la citation du cours. Elle evite par exemple qu'une question sur une classe Java accepte `une fonction` comme bonne reponse.

```python
def clean_question_prompt(prompt: str) -> str:
```

Cette fonction retire les formulations techniques produites par le modele, comme `Selon le fait exact`, afin que l'enseignant voie une question propre.

```python
def normalize_for_grounding(text: str) -> str:
```

La normalisation retire aussi les accents. Ainsi, `etat` et `état` sont compares comme le meme mot pendant la validation.

```python
metadata["rejected_rounds"] = rejected_rounds
```

Cette metadonnee indique combien de generations ont ete rejetees par la validation qualite.

### 86. `ai-service/tests/test_ai_service.py`

Role du changement : tester la generation par tours successifs et le rejet des mauvaises questions.

```python
calls.append(prompt)
```

Les tests comptent les appels faits au modele simule pour verifier que le service peut construire une evaluation en plusieurs tours.

```python
assert "No heuristic fallback" in response.json()["detail"]
```

Ce test confirme que les evaluations ne reviennent pas a l'ancien fallback heuristique lorsque le modele echoue.

```python
assert "ollama" not in serialized_questions
assert "eduverse" not in serialized_questions
```

Ces assertions verifient que les questions finales ne contiennent pas de termes lies a la plateforme ou au moteur IA.

### 87. `ai-service/.env.example`

```env
OLLAMA_ASSESSMENT_NUM_PREDICT=1800
OLLAMA_ASSESSMENT_ATTEMPTS=3
```

Ces variables donnent plus d'espace de generation aux evaluations et autorisent plusieurs tours par question demandee.

```env
# Low-memory alternative: run `ollama pull qwen2.5:3b`, then use OLLAMA_MODEL=qwen2.5:3b.
```

Cette note documente le modele plus leger utilise localement lorsque `llama3.1` demande trop de memoire.

## Lot 11 : Stabilisation CORS et generation d'evaluations depuis PDF

Ce lot corrige deux problemes observes pendant l'utilisation locale : une erreur `502` du service Python pendant `/generate-assessment-from-files`, puis une erreur CORS cote navigateur lorsque Laravel ne renvoyait pas une reponse JSON normale.

### 88. `backend/config/cors.php`

```php
'allowed_origins' => explode(',', env('CORS_ALLOWED_ORIGINS', 'http://localhost:5173,...')),
```

Cette configuration declare explicitement les origines Vite locales autorisees. Le frontend Vue lance sur `localhost:5173` ou `127.0.0.1:5173` peut donc appeler l'API Laravel.

### 89. `backend/app/Services/AiContentService.php`

```php
->connectTimeout(10)
```

Cette ligne evite qu'une connexion au service IA reste bloquee trop longtemps avant meme de recevoir une reponse.

### 90. `backend/app/Http/Controllers/Api/AssessmentController.php`

```php
if (! $this->shouldRetryAssessmentWithCachedText($exception)) {
    return response()->json(['message' => $exception->getMessage()], 502);
}
```

Cette condition evite un double appel IA lorsqu'une generation d'evaluation echoue deja pour une raison de qualite. Avant ce changement, Laravel pouvait relancer une deuxieme generation avec le texte en cache, ce qui doublait le temps d'attente et pouvait provoquer une erreur fatale PHP sans en-tetes CORS.

```php
private function shouldRetryAssessmentWithCachedText(Throwable $exception): bool
```

Cette fonction autorise le repli vers le texte extrait uniquement pour des problemes de lecture ou d'extraction de fichier. Les erreurs de validation qualite sont renvoyees directement au frontend.

### 91. `ai-service/app/services/ollama.py`

```python
batch_plans.append(("multiple_choice", multiple_choice_count, 0, "mcq_first"))
batch_plans.append(("open", 0, open_question_count, "open_first"))
```

La generation est maintenant separee en lots QCM et questions ouvertes. Cela evite de demander un grand JSON mixte a Ollama, qui pouvait depasser le temps disponible ou produire une reponse coupee.

```python
facts_section = "\n".join(f"{index}. {fact}" for index, fact in enumerate(...))
```

Les faits du cours sont numerotes. Le prompt demande une question par fait, ce qui aide le modele a rester ancre dans le PDF.

```python
candidates = normalize_questions(...)
```

Les questions candidates sont uniquement celles produites par Ollama. Le code local peut les nettoyer, les normaliser et les rejeter si elles sont generiques, mais il ne cree plus de questions a la place du modele.

```python
def merge_wrapped_lines(lines: List[Tuple[str, bool]]) -> List[str]:
```

Cette fonction reconstruit les phrases coupees par l'extraction PDF. Par exemple, une definition repartie sur plusieurs lignes redevient un fait exploitable.

```python
def is_useful_assessment_fact(fact: str) -> bool:
```

Cette fonction filtre les titres, dates, noms de professeur, fragments incomplets et lignes trop techniques issues du PDF.

```python
metadata["is_partial"] = accepted_total_count < total_requested
```

Cette metadonnee indique si Ollama a produit moins de questions valides que le nombre demande. Dans ce cas, Laravel cree quand meme un brouillon editable avec les questions valides.

### 92. `.env` et `.env.example` du service IA

```env
OLLAMA_ASSESSMENT_NUM_PREDICT=650
OLLAMA_ASSESSMENT_BATCH_NUM_PREDICT=1600
OLLAMA_ASSESSMENT_ATTEMPTS=2
```

Ces valeurs reduisent les generations individuelles et gardent la generation d'un examen de 8 questions sous un temps acceptable avec `qwen2.5:3b`.

## Lot 12 : Upload PDF et limites PHP locales

Ce lot corrige l'erreur `The file failed to upload` observee lors du televersement d'un autre PDF. Le probleme venait de PHP CLI : Laravel acceptait 20 MB, mais PHP etait configure localement avec `upload_max_filesize=2M`.

### 93. `backend/app/Http/Controllers/Api/FileController.php`

```php
private const MAX_UPLOAD_KB = 20480;
private const MAX_UPLOAD_MB = 20;
```

Ces constantes centralisent la limite applicative des uploads : 20 MB.

```php
'file' => ['required', 'file', 'max:'.self::MAX_UPLOAD_KB],
```

Cette regle garde la validation Laravel alignee avec la limite officielle du projet.

```php
$this->uploadValidationMessages()
```

Cette methode remplace le message generique de Laravel par un message plus utile lorsque PHP refuse le fichier avant Laravel.

```php
ini_get('upload_max_filesize')
ini_get('post_max_size')
```

Ces appels affichent les limites PHP reelles dans l'erreur API. En developpement local, elles peuvent etre plus basses que la limite Laravel.

### 94. `backend/start-local.ps1`

```powershell
php -d upload_max_filesize=25M -d post_max_size=30M -d memory_limit=512M -d max_execution_time=240 artisan serve --host=$HostName --port=$Port
```

Ce script lance Laravel avec des limites PHP suffisantes pour les PDF du projet. Il faut l'utiliser a la place de `php artisan serve` lorsque l'on travaille avec des supports volumineux.

### 95. `backend/composer.json`

```json
"serve:local": [
  "@php -d upload_max_filesize=25M -d post_max_size=30M -d memory_limit=512M -d max_execution_time=240 artisan serve --host=127.0.0.1 --port=8000"
]
```

Cette commande permet de lancer le backend avec `composer serve:local`.

### 96. `frontend/src/pages/UploadsPage.vue`

```javascript
const maxUploadBytes = 20 * 1024 * 1024
```

Le frontend verifie maintenant la taille du fichier avant l'envoi.

```vue
accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.py,.java,.js,.c,.cpp,.php,.html,.css,.json,.md"
```

Le champ de selection propose uniquement les types de fichiers supportes par Eduverse.

## Lot 13 : Evaluations creees uniquement par l'IA

Ce lot remplace definitivement la completion locale des questions par un flux strictement IA. Eduverse extrait les faits du cours, les envoie a Ollama, valide la qualite des questions recues, puis cree un brouillon avec les questions acceptees. Si Ollama produit moins de questions que demande, le brouillon est marque comme partiel au lieu d'etre complete par des questions fabriquees localement.

### 97. `ai-service/app/services/ollama.py`

```python
accepted: List[Dict[str, Any]] = []
seen_prompts = set()
rejected_rounds = 0
facts = assessment_facts(source_text[:max_chars])
```

`accepted` contient uniquement les questions acceptees apres validation. `seen_prompts` evite les doublons. `rejected_rounds` compte les tours ou la reponse Ollama est invalide, generique ou inutilisable. `assessment_facts` garde le role d'extraction : il prepare le contexte, mais ne fabrique pas de questions.

```python
content, last_metadata = await ollama_generate(prompt, num_predict=batch_num_predict, json_format=True)
payload = parse_json_response(content)
candidates = normalize_questions(...)
```

Ces lignes appellent Ollama, lisent le JSON retourne, puis normalisent les questions. Une question n'est acceptee que si elle a un type valide, un enonce precis, des options valides pour les QCM, et une citation source exploitable fournie par Ollama dans `metadata.source_quote`.

```python
merge_questions(...)
```

Cette fonction ajoute seulement les questions IA valides. Elle ne cree aucune option, aucun enonce et aucune reponse attendue. Les anciennes fonctions de completion locale comme `grounded_completion_questions`, `build_grounded_mcq`, `compact_fact_answer` et `concept_label` ont ete supprimees pour eviter les QCM repetitifs du type "Que faut-il retenir concernant...".

```python
if not source_quote or is_placeholder_source_quote(source_quote):
    continue
```

Cette condition rend `metadata.source_quote` obligatoire. Le service ne rattache plus lui-meme une citation a une question qui ne l'a pas fournie.

```python
except (httpx.HTTPError, ValueError, json.JSONDecodeError) as exc:
    last_metadata = {...}
    rejected_rounds += 1
    continue
```

Si un tour Ollama echoue apres avoir deja accepte des questions, le service continue et retourne un brouillon partiel. Cela evite de perdre les bonnes questions a cause d'une erreur tardive du modele local.

```python
if accepted_total_count == 0:
    raise ValueError(...)
```

Si aucune question IA n'est valide, le service renvoie une erreur `502`. Eduverse prefere bloquer la generation plutot que d'afficher des questions generiques ou hors sujet.

```python
metadata["requested_total_count"] = total_requested
metadata["accepted_total_count"] = accepted_total_count
metadata["missing_total_count"] = missing_mcq_count + missing_open_count
metadata["is_partial"] = accepted_total_count < total_requested
```

Ces metadonnees decrivent le resultat exact de la generation : nombre demande, nombre accepte, nombre manquant et statut partiel.

### 98. `ai-service/tests/test_ai_service.py`

```python
assert "grounded_completion_count" not in response.json()["metadata"]
```

Ce test verifie que la metadonnee de completion locale n'existe plus.

```python
assert payload["metadata"]["is_partial"] is True
assert payload["metadata"]["missing_multiple_choice_count"] == 2
```

Ce test confirme qu'une generation incomplete reste utilisable sous forme de brouillon partiel lorsque Ollama fournit au moins une question valide.

```python
assert response.status_code == 502
```

Ce test confirme qu'une generation sans aucune question valide echoue clairement, sans repli heuristique.

### 99. `backend/app/Http/Controllers/Api/AssessmentController.php`

```php
$aiMetadata = $this->assessmentGenerationMetadata($result['metadata'] ?? [], $questions, $plan);
```

Laravel recalcule les metadonnees apres normalisation finale. Ainsi, si Laravel retire une question invalide, les compteurs affiches au professeur restent coherents.

```php
'ai_metadata' => $aiMetadata,
```

Les metadonnees partielles sont stockees avec l'evaluation. Le frontend peut donc afficher l'avertissement meme apres rechargement de la page.

```php
private function assessmentGenerationMetadata(array $metadata, array $questions, array $plan): array
```

Cette methode calcule les nombres de QCM et de questions ouvertes generes, les nombres demandes, les questions manquantes et le drapeau `is_partial`.

```php
abort_unless($assessment->questions()->exists(), 422, ...)
```

La publication reste possible tant qu'au moins une question existe. Un professeur peut donc publier un brouillon partiel apres verification, ou ajouter les questions manquantes manuellement avant publication.

### 100. `backend/tests/Feature/AssessmentApiTest.php`

```php
->assertJsonPath('data.ai_metadata.is_partial', true)
->assertJsonPath('data.ai_metadata.missing_total_count', 2)
```

Ce test verifie que Laravel cree bien un brouillon partiel avec les metadonnees attendues.

```php
$this->postJson("/api/assessments/{$response->json('data.id')}/publish")
```

Ce test confirme que la publication d'un brouillon plus court est autorisee apres decision de l'enseignant.

### 101. `frontend/src/pages/AssessmentsPage.vue`

```javascript
success.value = partialGenerationMessage(activeAssessment.value)
  || 'Evaluation generee. Vous pouvez la modifier avant publication.'
```

Apres generation, le frontend affiche un message special si l'evaluation est partielle.

```javascript
function generationCountLabel(assessment) { ... }
function generationDetailLabel(assessment) { ... }
function partialGenerationMessage(assessment) { ... }
```

Ces fonctions lisent `ai_metadata` et preparent les libelles visibles : total genere, total demande, repartition QCM/ouvertes et avertissement de generation partielle.

```vue
<div v-if="generationMeta(activeAssessment).requested_total_count" class="generation-summary">
```

Ce bloc affiche le resume de generation dans l'editeur enseignant, juste avant les boutons d'ajout, sauvegarde et publication.

```vue
<span v-if="assessment.ai_metadata?.is_partial" class="tag warning-tag">Partielle</span>
```

Dans la liste des evaluations, cette etiquette signale les brouillons crees avec moins de questions que demande.

### 102. `frontend/src/style.css`

```css
.generation-summary { ... }
.generation-summary-warning { ... }
.warning-tag { ... }
```

Ces classes ajoutent un encadre discret pour le resume de generation. La variante jaune attire l'attention sur une generation partielle sans bloquer le travail de l'enseignant.
