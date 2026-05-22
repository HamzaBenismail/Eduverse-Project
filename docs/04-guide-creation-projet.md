# Guide de création et d'initialisation du projet Eduverse

Ce document explique l'ordre recommandé pour créer le projet Eduverse avant de commencer le développement réel. Il couvre la structure des dossiers, l'utilisation de Docker, les paquets à installer, les fichiers à créer en premier et ce qu'il faut pousser sur GitHub au départ.

L'objectif de cette étape est de préparer une base propre, compréhensible et professionnelle, sans encore développer les fonctionnalités.

## 1. Résultat attendu avant le codage

Avant d'écrire le code métier, le dépôt doit contenir :

- la documentation du projet ;
- une structure de dossiers claire ;
- un fichier `.gitignore` sécurisé ;
- des dossiers prêts pour Laravel, Vue.js, Python, Docker et CI/CD ;
- une stratégie claire pour le premier push GitHub ;
- un plan d'installation des dépendances ;
- une méthode de lancement Docker.

## 2. Structure initiale du dépôt

La structure créée dans ce dépôt est la suivante :

```text
Eduverse-Project/
├── .github/
│   └── workflows/
│       └── .gitkeep
├── docs/
│   ├── 01-documentation-projet.md
│   ├── 02-diagrammes-uml.md
│   ├── 03-rapport-academique.md
│   └── 04-guide-creation-projet.md
├── eduverse-platform/
│   ├── backend/
│   │   └── .gitkeep
│   ├── frontend/
│   │   └── .gitkeep
│   ├── ai-service/
│   │   └── .gitkeep
│   ├── docker/
│   │   ├── nginx/
│   │   │   └── .gitkeep
│   │   ├── php/
│   │   │   └── .gitkeep
│   │   ├── python/
│   │   │   └── .gitkeep
│   │   └── node/
│   │       └── .gitkeep
│   ├── database/
│   │   └── .gitkeep
│   ├── storage/
│   │   ├── uploads/
│   │   │   └── .gitkeep
│   │   └── ollama/
│   │       └── .gitkeep
│   ├── scripts/
│   │   └── .gitkeep
│   └── tests/
│       └── e2e/
│           └── .gitkeep
└── .gitignore
```

## 3. Combien de dossiers sont nécessaires ?

La structure minimale recommandée contient :

| Niveau | Nombre | Dossiers |
| --- | ---: | --- |
| Dossiers racine principaux | 3 | `docs`, `eduverse-platform`, `.github` |
| Dossiers principaux du projet | 8 | `backend`, `frontend`, `ai-service`, `docker`, `database`, `storage`, `scripts`, `tests` |
| Sous-dossiers Docker | 4 | `docker/nginx`, `docker/php`, `docker/python`, `docker/node` |
| Sous-dossiers de stockage | 2 | `storage/uploads`, `storage/ollama` |
| Sous-dossier de tests E2E | 1 | `tests/e2e` |
| Sous-dossier CI/CD | 1 | `.github/workflows` |

Cette organisation donne donc une base claire avec 3 dossiers racine, 8 dossiers fonctionnels principaux et 8 sous-dossiers techniques.

## 4. Rôle de chaque dossier

| Dossier | Rôle |
| --- | --- |
| `docs/` | Contient la documentation, les rapports et les diagrammes UML. |
| `eduverse-platform/backend/` | Contiendra le projet Laravel. |
| `eduverse-platform/frontend/` | Contiendra le projet Vue.js. |
| `eduverse-platform/ai-service/` | Contiendra le microservice Python responsable des appels IA vers Ollama. |
| `eduverse-platform/docker/` | Contiendra les fichiers Docker spécifiques aux services. |
| `eduverse-platform/docker/nginx/` | Contiendra la configuration Nginx. |
| `eduverse-platform/docker/php/` | Contiendra le Dockerfile PHP/Laravel. |
| `eduverse-platform/docker/python/` | Contiendra le Dockerfile Python. |
| `eduverse-platform/docker/node/` | Contiendra le Dockerfile Node/Vue si nécessaire. |
| `eduverse-platform/database/` | Contiendra des notes SQL, scripts initiaux ou documentation base de données. |
| `eduverse-platform/storage/uploads/` | Dossier local pour les fichiers téléversés en développement. |
| `eduverse-platform/storage/ollama/` | Dossier local pour les données ou modèles Ollama en développement. |
| `eduverse-platform/scripts/` | Scripts utiles : installation, reset, seed, vérification. |
| `eduverse-platform/tests/e2e/` | Tests end-to-end, par exemple avec Playwright. |
| `.github/workflows/` | Workflows GitHub Actions pour CI/CD. |

## 5. Étape 1 : préparer les outils sur la machine

Avant de commencer le codage, installer ou vérifier les outils suivants.

### 5.1 Outils obligatoires

| Outil | Utilité |
| --- | --- |
| Git | Gestion de version et push vers GitHub. |
| Docker Desktop | Exécution des services en conteneurs. |
| VS Code ou équivalent | Édition du code et de la documentation. |
| Navigateur moderne | Test de l'interface Vue.js. |

### 5.2 Outils recommandés

Même si Docker peut exécuter presque tout, ces outils sont utiles localement :

| Outil | Utilité |
| --- | --- |
| PHP 8.2+ | Commandes Laravel locales si nécessaire. |
| Extension PHP `pdo_pgsql` | Connexion Laravel à PostgreSQL. |
| Composer | Installation des dépendances PHP. |
| Node.js LTS | Installation et lancement de Vue.js localement. |
| npm | Gestion des dépendances frontend. |
| Python 3.11+ | Développement et test du service IA localement. |
| Ollama | Test direct du modèle IA hors Docker si nécessaire. |

### 5.3 Vérifications utiles

```powershell
git --version
docker --version
docker compose version
php -v
php -m
composer --version
node -v
npm -v
python --version
```

Si le projet est exécuté uniquement avec Docker, les commandes PHP, Composer, Node et Python locales deviennent optionnelles.

## 6. Étape 2 : initialiser Git

Depuis la racine du projet :

```powershell
git init
git status
```

Ensuite, vérifier que le dépôt contient au minimum :

- `docs/`
- `eduverse-platform/`
- `.github/`
- `.gitignore`

Ne pas créer le projet Laravel ou Vue.js avant d'avoir validé cette structure initiale.

## 7. Étape 3 : comprendre le rôle des fichiers `.gitkeep`

Git ne sauvegarde pas les dossiers vides. Les fichiers `.gitkeep` servent uniquement à conserver la structure des dossiers dans le dépôt.

Quand un vrai projet sera créé dans un dossier, le fichier `.gitkeep` correspondant pourra être supprimé.

Exemples :

- supprimer `eduverse-platform/backend/.gitkeep` après la création du projet Laravel ;
- supprimer `eduverse-platform/frontend/.gitkeep` après la création du projet Vue.js ;
- supprimer `eduverse-platform/ai-service/.gitkeep` après la création du microservice Python.

## 8. Étape 4 : créer le premier commit local

Le premier commit doit contenir uniquement la base documentaire et structurelle.

Commandes :

```powershell
git add .gitignore docs eduverse-platform .github
git commit -m "Initial project documentation and scaffold"
```

Ce premier commit ne doit pas contenir :

- `vendor/`
- `node_modules/`
- `.env`
- fichiers téléversés ;
- modèles Ollama ;
- fichiers temporaires ;
- logs.

## 9. Étape 5 : créer le dépôt GitHub

Sur GitHub :

1. Créer un nouveau dépôt nommé par exemple `Eduverse-Project`.
2. Ne pas cocher l'option qui ajoute automatiquement un README si le dépôt local existe déjà.
3. Ne pas ajouter automatiquement `.gitignore` depuis GitHub, car le fichier local existe déjà.
4. Copier l'URL du dépôt distant.

Ensuite, connecter le dépôt local :

```powershell
git remote add origin https://github.com/<username>/Eduverse-Project.git
git branch -M main
git push -u origin main
```

Remplacer `<username>` par le nom du compte ou de l'organisation GitHub.

## 10. Ce qu'il faut pousser sur GitHub en premier

Le premier push doit contenir :

| Élément | Pourquoi |
| --- | --- |
| `docs/01-documentation-projet.md` | Décrit le projet, les exigences et l'architecture. |
| `docs/02-diagrammes-uml.md` | Contient les diagrammes UML et de conception. |
| `docs/03-rapport-academique.md` | Contient le rapport académique. |
| `docs/04-guide-creation-projet.md` | Explique la création du projet étape par étape. |
| `eduverse-platform/` | Prépare l'emplacement du code sans encore l'écrire. |
| `.github/workflows/.gitkeep` | Prépare l'emplacement CI/CD. |
| `.gitignore` | Protège contre les commits de secrets et dépendances. |

Le premier push ne doit pas contenir de dépendances installées.

## 11. Étape 6 : préparer la stratégie des branches

Après le premier push, créer une branche de développement :

```powershell
git checkout -b develop
git push -u origin develop
```

Ensuite, les fonctionnalités doivent être développées dans des branches séparées :

```text
feature/backend-setup
feature/frontend-setup
feature/ai-service-setup
feature/docker-compose
feature/authentication
feature/classroom-management
```

La branche `main` doit rester stable. La branche `develop` sert à intégrer les fonctionnalités avant la stabilisation.

## 12. Étape 7 : ordre recommandé pour créer les projets techniques

L'ordre recommandé est :

1. Créer le backend Laravel.
2. Créer le frontend Vue.js.
3. Créer le microservice Python IA.
4. Ajouter Docker Compose.
5. Ajouter les variables d'environnement exemple.
6. Ajouter les workflows GitHub Actions.
7. Lancer les premiers tests de démarrage.
8. Commencer les fonctionnalités métier.

Cet ordre évite de mélanger la configuration technique et le développement fonctionnel.

## 13. Étape 8 : créer le backend Laravel

Depuis le dossier `eduverse-platform/`, supprimer d'abord le placeholder :

```powershell
Remove-Item backend\.gitkeep
```

Créer ensuite le projet Laravel :

```powershell
composer create-project laravel/laravel backend
```

Puis entrer dans le dossier backend :

```powershell
cd backend
```

### 13.1 Paquets Laravel recommandés

Installer les dépendances principales :

```powershell
composer require laravel/sanctum spatie/laravel-permission predis/predis guzzlehttp/guzzle
```

Installer les dépendances liées aux fichiers pédagogiques :

```powershell
composer require smalot/pdfparser phpoffice/phpword phpoffice/phppresentation
```

Installer les outils de développement et de test :

```powershell
composer require --dev laravel/pint pestphp/pest pestphp/pest-plugin-laravel
```

### 13.2 Rôle des paquets Laravel

| Paquet | Rôle |
| --- | --- |
| `laravel/sanctum` | Authentification SPA/API entre Vue.js et Laravel. |
| `spatie/laravel-permission` | Gestion des rôles et permissions. |
| `predis/predis` | Connexion Redis pour cache et queues. |
| `guzzlehttp/guzzle` | Appels HTTP vers le service Python IA. |
| `smalot/pdfparser` | Extraction de texte depuis les fichiers PDF. |
| `phpoffice/phpword` | Lecture de documents DOCX. |
| `phpoffice/phppresentation` | Lecture de présentations PPTX. |
| `laravel/pint` | Formatage du code PHP. |
| `pestphp/pest` | Tests backend lisibles et modernes. |

## 14. Étape 9 : créer le frontend Vue.js

Depuis `eduverse-platform/`, supprimer d'abord le placeholder :

```powershell
Remove-Item frontend\.gitkeep
```

Créer le projet Vue.js avec Vite :

```powershell
npm create vite@latest frontend -- --template vue
```

Entrer dans le dossier :

```powershell
cd frontend
npm install
```

### 14.1 Paquets Vue.js recommandés

Installer les dépendances principales :

```powershell
npm install vue-router pinia axios @vueuse/core lucide-vue-next
```

Installer les dépendances utiles pour l'affichage pédagogique :

```powershell
npm install highlight.js chart.js vue-chartjs monaco-editor
```

Installer les outils de développement :

```powershell
npm install -D vitest @vue/test-utils jsdom eslint prettier
```

### 14.2 Rôle des paquets Vue.js

| Paquet | Rôle |
| --- | --- |
| `vue-router` | Navigation entre pages. |
| `pinia` | Gestion d'état globale. |
| `axios` | Appels HTTP vers Laravel. |
| `@vueuse/core` | Fonctions utilitaires Vue. |
| `lucide-vue-next` | Icônes modernes pour l'interface. |
| `highlight.js` | Coloration syntaxique des blocs de code. |
| `chart.js` et `vue-chartjs` | Graphiques pour statistiques et résultats. |
| `monaco-editor` | Éditeur de code pour exercices de programmation. |
| `vitest` | Tests frontend. |
| `@vue/test-utils` | Tests de composants Vue. |

## 15. Étape 10 : créer le microservice Python IA

Depuis `eduverse-platform/`, supprimer d'abord le placeholder :

```powershell
Remove-Item ai-service\.gitkeep
```

Créer les premiers fichiers du service Python :

```text
ai-service/
├── app/
│   ├── main.py
│   ├── routers/
│   ├── services/
│   └── schemas/
├── tests/
├── requirements.txt
└── README.md
```

### 15.1 Paquets Python recommandés

Le fichier `requirements.txt` devra contenir au minimum :

```text
fastapi
uvicorn[standard]
httpx
pydantic
python-dotenv
pytest
ruff
pypdf
python-docx
python-pptx
```

Installation locale possible :

```powershell
cd ai-service
python -m venv .venv
.\.venv\Scripts\Activate.ps1
pip install -r requirements.txt
```

### 15.2 Rôle des paquets Python

| Paquet | Rôle |
| --- | --- |
| `fastapi` | API HTTP du service IA. |
| `uvicorn` | Serveur ASGI pour lancer FastAPI. |
| `httpx` | Appels HTTP vers Ollama. |
| `pydantic` | Validation des données d'entrée et sortie. |
| `python-dotenv` | Chargement des variables d'environnement. |
| `pytest` | Tests du service IA. |
| `ruff` | Lint et formatage Python. |
| `pypdf` | Extraction du texte depuis les fichiers PDF. |
| `python-docx` | Extraction du texte depuis les fichiers DOCX. |
| `python-pptx` | Extraction du texte depuis les fichiers PPTX. |

## 16. Étape 11 : télécharger ou préparer le modèle Ollama

Si Ollama est utilisé localement sur la machine :

```powershell
ollama pull llama3.1
ollama list
```

Si Ollama est utilisé avec Docker, le modèle sera téléchargé dans le conteneur ou via une commande exécutée dans le service Docker.

Exemple futur :

```powershell
docker compose exec ollama ollama pull llama3.1
```

Le modèle exact peut être changé selon les ressources de la machine. Il faut choisir un modèle suffisamment léger pour tourner correctement en local.

Important : les modèles Ollama ne doivent pas être poussés sur GitHub.

## 17. Étape 12 : créer Docker Compose

Le fichier principal prévu sera :

```text
eduverse-platform/docker-compose.yml
```

Il devra déclarer les services suivants :

| Service | Image ou build | Rôle |
| --- | --- | --- |
| `nginx` | `nginx:alpine` | Reverse proxy pour frontend/backend. |
| `backend` | Dockerfile PHP | API Laravel. |
| `frontend` | Dockerfile Node ou image Node LTS | Application Vue.js. |
| `ai-service` | Dockerfile Python | Service FastAPI. |
| `ollama` | Image Ollama | Modèle IA local. |
| `database` | PostgreSQL | Base relationnelle. |
| `redis` | Redis Alpine | Cache et queues. |

## 18. Étape 13 : commandes Docker essentielles

### 18.1 Construire les conteneurs

```powershell
docker compose build
```

### 18.2 Lancer le projet

```powershell
docker compose up -d
```

### 18.3 Voir les services actifs

```powershell
docker compose ps
```

### 18.4 Voir les logs

```powershell
docker compose logs -f
docker compose logs -f backend
docker compose logs -f frontend
docker compose logs -f ai-service
```

### 18.5 Entrer dans un conteneur

```powershell
docker compose exec backend bash
docker compose exec frontend sh
docker compose exec ai-service bash
```

### 18.6 Exécuter les migrations Laravel

```powershell
docker compose exec backend php artisan migrate
```

### 18.7 Lancer les queues Laravel

```powershell
docker compose exec backend php artisan queue:work
```

### 18.8 Arrêter les services

```powershell
docker compose down
```

### 18.9 Supprimer aussi les volumes

Utiliser cette commande seulement si les données locales peuvent être supprimées :

```powershell
docker compose down -v
```

## 19. Étape 14 : variables d'environnement

Chaque service doit avoir un fichier d'exemple, mais les vrais secrets ne doivent jamais être commit.

Fichiers recommandés :

```text
eduverse-platform/.env.example
eduverse-platform/backend/.env.example
eduverse-platform/frontend/.env.example
eduverse-platform/ai-service/.env.example
```

Variables importantes :

| Variable | Utilisation |
| --- | --- |
| `APP_ENV` | Environnement Laravel. |
| `APP_KEY` | Clé d'application Laravel. |
| `DB_HOST` | Nom du service Docker de base de données. |
| `DB_DATABASE` | Nom de la base. |
| `DB_USERNAME` | Utilisateur base de données. |
| `DB_PASSWORD` | Mot de passe base de données. |
| `REDIS_HOST` | Nom du service Redis. |
| `AI_SERVICE_URL` | URL interne du service Python. |
| `OLLAMA_BASE_URL` | URL interne d'Ollama. |
| `VITE_API_BASE_URL` | URL API utilisée par Vue.js. |

## 20. Étape 15 : premiers workflows GitHub Actions

Les workflows seront ajoutés dans :

```text
.github/workflows/
```

Ordre recommandé :

1. `backend-ci.yml` pour installer Composer et lancer les tests Laravel.
2. `frontend-ci.yml` pour installer npm, lint et build Vue.js.
3. `ai-service-ci.yml` pour installer Python, lancer Ruff et Pytest.
4. `docker-ci.yml` pour vérifier que les images Docker se construisent.

Au début, il est acceptable de créer seulement un workflow simple qui vérifie la documentation et la structure.

## 21. Étape 16 : ordre des commits après le premier push

Après le premier commit documentaire, l'ordre recommandé est :

| Commit | Contenu |
| --- | --- |
| 1 | Documentation, `.gitignore`, structure de dossiers. |
| 2 | Initialisation Laravel dans `backend/`. |
| 3 | Initialisation Vue.js dans `frontend/`. |
| 4 | Initialisation Python/FastAPI dans `ai-service/`. |
| 5 | Ajout Docker Compose et Dockerfiles. |
| 6 | Ajout `.env.example` pour chaque service. |
| 7 | Ajout GitHub Actions minimal. |
| 8 | Première fonctionnalité : authentification. |

Cette organisation rend l'historique Git propre et facile à comprendre.

## 22. Étape 17 : règles importantes avant de coder

Avant de commencer les fonctionnalités métier :

- vérifier que le dépôt GitHub est créé ;
- vérifier que `main` contient uniquement une base stable ;
- créer `develop` ;
- créer une branche `feature/*` pour chaque module ;
- ne jamais travailler directement sur `main` ;
- ne jamais pousser `.env` ;
- ne jamais pousser `node_modules/` ou `vendor/` ;
- ne jamais pousser les fichiers uploadés ;
- ne jamais pousser les modèles Ollama ;
- garder la documentation à jour à chaque décision importante.

## 23. Étape 18 : ordre recommandé de développement fonctionnel

Quand la configuration technique sera prête, développer les fonctionnalités dans cet ordre :

1. Authentification et rôles.
2. Gestion des classes.
3. Upload de fichiers.
4. Extraction de texte.
5. Service Python IA avec Ollama.
6. Transformation de contenu en notes.
7. Génération d'évaluations.
8. Passage d'évaluations.
9. Correction automatique.
10. Niveaux d'assistance IA.
11. Supervision.
12. Notifications.
13. Tableaux de bord avancés.
14. Tests et stabilisation.
15. CI/CD complet et préparation au déploiement.

## 24. Checklist de validation avant développement

| Élément | Statut attendu |
| --- | --- |
| Dossier `eduverse-platform/` créé | Oui |
| Dossier `docs/` rempli | Oui |
| Dossier `.github/workflows/` prêt | Oui |
| `.gitignore` créé | Oui |
| Premier commit préparé | À faire par l'équipe |
| Dépôt GitHub créé | À faire par l'équipe |
| Branche `develop` créée | Après premier push |
| Docker Desktop installé | À vérifier |
| Git installé | À vérifier |
| Choix base de données confirmé | PostgreSQL |
| Choix modèle Ollama confirmé | À confirmer selon machine |

## 25. Résumé de l'ordre complet

1. Installer Git et Docker Desktop.
2. Créer la structure du projet.
3. Ajouter la documentation.
4. Ajouter `.gitignore`.
5. Initialiser Git.
6. Faire le premier commit.
7. Créer le dépôt GitHub.
8. Pousser la base documentaire et structurelle.
9. Créer la branche `develop`.
10. Initialiser Laravel.
11. Initialiser Vue.js.
12. Initialiser le service Python.
13. Ajouter Docker Compose.
14. Ajouter `.env.example`.
15. Ajouter GitHub Actions.
16. Tester le démarrage des services.
17. Commencer les fonctionnalités métier.
