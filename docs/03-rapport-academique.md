# Rapport académique du projet Eduverse

## 1. Introduction

### 1.1 Présentation du sujet

Eduverse est une application web intelligente destinée à l'enseignement de la programmation. Elle regroupe dans une même plateforme la gestion des classes, le dépôt de supports pédagogiques, l'extraction de texte, la transformation de contenus en notes structurées, la génération d'évaluations, le passage d'examens et la correction automatique avec validation finale par l'enseignant.

Le projet s'adresse principalement à un contexte académique où l'enseignant souhaite utiliser l'intelligence artificielle sans perdre le contrôle pédagogique. L'IA n'est donc pas utilisée comme un remplacement de l'enseignant, mais comme un assistant technique capable d'accélérer certaines tâches répétitives : lire un support, proposer des notes, générer des questions à partir du cours et produire une première correction.

L'application repose sur une architecture séparée :

- un backend Laravel pour les modèles, les contrôleurs, les règles métier et l'API ;
- un frontend Vue.js pour l'interface utilisateur ;
- un microservice Python pour l'extraction de texte et les traitements IA ;
- Ollama comme moteur local d'intelligence artificielle ;
- PostgreSQL comme base de données relationnelle ;
- Docker comme environnement cible de conteneurisation ;
- GitHub et GitHub Actions pour le versionnement et l'intégration continue.

Dans l'état actuel du projet, les modules déjà développés couvrent l'authentification, les rôles, la gestion des classes, l'upload des fichiers, l'extraction de texte, la génération de notes, la génération d'évaluations par IA, le passage d'évaluations, la correction automatique et la validation finale par l'enseignant.

### 1.2 Problématique

L'apprentissage de la programmation demande à la fois de la théorie, de la pratique, de la correction et de l'accompagnement. Les étudiants doivent comprendre des notions abstraites comme les variables, les classes, les objets, les méthodes ou les structures de contrôle. Ils doivent aussi pratiquer régulièrement et recevoir des retours rapides pour corriger leurs erreurs.

Dans un fonctionnement classique, plusieurs difficultés apparaissent :

- les supports de cours sont dispersés entre PDF, présentations, documents, dépôts de code et notes personnelles ;
- les enseignants consacrent beaucoup de temps à préparer des exercices et des évaluations ;
- les étudiants ne reçoivent pas toujours un feedback immédiat après une réponse ;
- les plateformes généralistes ne sont pas toujours adaptées à l'enseignement de la programmation ;
- l'usage non encadré de l'IA peut produire des réponses toutes faites sans apprentissage réel ;
- les enseignants doivent garder la possibilité de vérifier et corriger les résultats produits automatiquement.

La problématique centrale du projet est donc la suivante :

**Comment concevoir une plateforme web intelligente qui facilite l'apprentissage de la programmation, automatise certaines tâches pédagogiques et garde l'enseignant au centre de la décision ?**

### 1.3 Objectifs du projet

Le projet Eduverse poursuit plusieurs objectifs complémentaires.

| Objectif | Description |
| --- | --- |
| Objectif pédagogique | Aider les étudiants à mieux comprendre les notions de programmation grâce à des notes structurées, des évaluations et des feedbacks. |
| Objectif fonctionnel | Fournir une plateforme intégrée pour les classes, les supports, les notes, les évaluations et les corrections. |
| Objectif technique | Mettre en place une architecture moderne séparant Laravel, Vue.js, Python, Ollama et PostgreSQL. |
| Objectif IA | Utiliser un modèle local via Ollama pour transformer des contenus et générer des évaluations ancrées dans les supports de cours. |
| Objectif de contrôle | Permettre à l'enseignant de modifier les questions, publier les évaluations et valider les notes finales. |
| Objectif qualité | Documenter le projet avec un rapport académique, des diagrammes UML et une documentation de code évolutive. |

### 1.4 Importance

Eduverse présente un intérêt à plusieurs niveaux.

Sur le plan pédagogique, l'application aide l'enseignant à transformer rapidement des supports existants en ressources exploitables. Un PDF, un fichier texte, un diaporama ou un fichier de code peut devenir une base de notes ou d'évaluation.

Sur le plan étudiant, la plateforme centralise les classes, les supports, les évaluations disponibles et les résultats. L'étudiant dispose ainsi d'un environnement clair pour apprendre et pratiquer.

Sur le plan technique, Eduverse permet de mettre en pratique une architecture proche d'un projet professionnel : API REST, frontend moderne, microservice IA, base PostgreSQL, stockage de fichiers privé, tests automatisés et préparation CI/CD.

Sur le plan organisationnel, le projet montre comment une équipe réduite peut avancer avec une méthode itérative : chaque lot ajoute une fonctionnalité utilisable, puis la documentation est mise à jour progressivement.

## 2. Étude de l'existant

### 2.1 Analyse des solutions existantes

Plusieurs solutions existent déjà pour l'apprentissage en ligne ou la pratique de la programmation. Elles répondent à une partie du besoin, mais rarement à l'ensemble.

#### 2.1.1 Moodle

Moodle est une plateforme de gestion de l'apprentissage largement utilisée dans les établissements scolaires et universitaires. Elle permet de créer des cours, déposer des ressources, créer des devoirs, organiser des quiz et gérer des notes.

Ses avantages sont :

- une gestion complète des cours ;
- une gestion des rôles et des utilisateurs ;
- une grande maturité fonctionnelle ;
- une forte adoption académique ;
- une grande possibilité d'extension par plugins.

Ses limites pour Eduverse sont :

- une orientation généraliste ;
- peu de fonctionnalités natives propres à la programmation ;
- pas de génération locale de notes ou d'évaluations à partir de fichiers ;
- une intégration IA qui dépend souvent de plugins ou de services externes.

#### 2.1.2 Google Classroom

Google Classroom facilite la distribution des devoirs, la communication entre enseignants et étudiants et l'organisation des rendus.

Ses avantages sont :

- une interface simple ;
- une bonne intégration avec Google Drive ;
- une prise en main rapide ;
- une communication efficace avec les étudiants.

Ses limites sont :

- absence d'outils spécialisés pour les exercices de programmation ;
- pas de microservice IA local ;
- pas de génération d'évaluations à partir de supports ;
- peu de personnalisation pour la correction automatique.

#### 2.1.3 Codecademy, LeetCode et HackerRank

Ces plateformes sont plus proches de la pratique du code. Elles proposent des exercices, des éditeurs en ligne et parfois une correction automatique.

Leurs avantages sont :

- une forte orientation pratique ;
- des exercices nombreux ;
- un feedback rapide ;
- une culture proche des développeurs.

Leurs limites sont :

- contenus souvent prédéfinis ;
- difficulté pour un enseignant d'importer ses propres cours ;
- gestion de classe parfois secondaire ;
- faible contrôle sur une IA pédagogique personnalisée.

#### 2.1.4 Assistants IA généralistes

Les assistants IA peuvent expliquer des concepts, générer du code, corriger des erreurs et produire des exemples. Ils sont utiles pour l'apprentissage individuel.

Leurs avantages sont :

- interaction naturelle ;
- réponses rapides ;
- explications personnalisées ;
- aide au débogage.

Leurs limites dans un cadre scolaire sont :

- manque de contrôle par l'enseignant ;
- risque de réponses non adaptées au cours ;
- risque de solutions complètes sans apprentissage ;
- absence de traçabilité pédagogique dans la plateforme de classe.

### 2.2 Limites des solutions étudiées

| Limite | Description |
| --- | --- |
| Spécialisation insuffisante | Les LMS généralistes ne ciblent pas directement la programmation. |
| Contenus dispersés | Les supports, devoirs, évaluations et corrections sont souvent répartis entre plusieurs outils. |
| IA peu contrôlée | Les assistants IA externes ne respectent pas forcément le niveau d'aide défini par l'enseignant. |
| Correction partielle | Les corrections automatiques ne permettent pas toujours une validation pédagogique finale. |
| Dépendance externe | Les plateformes cloud dépendent d'un fournisseur externe et de ses règles. |
| Adaptation limitée | Les exercices sont rarement générés directement depuis les supports du professeur. |

### 2.3 Valeur ajoutée de la solution proposée

Eduverse apporte une valeur ajoutée par son intégration et son orientation pédagogique.

La solution proposée permet :

- de centraliser les classes, supports, notes et évaluations ;
- d'utiliser les fichiers réels de l'enseignant comme source ;
- de générer des notes structurées à partir du texte extrait ;
- de générer des évaluations avec Ollama à partir du contenu du cours ;
- de bloquer les questions génériques ou non ancrées dans le support ;
- de créer un brouillon partiel si l'IA produit moins de questions valides que demandé ;
- de laisser l'enseignant modifier, ajouter, supprimer, réordonner et publier les questions ;
- de produire une note temporaire automatiquement ;
- de permettre une validation finale par l'enseignant ;
- de garder une architecture locale et maîtrisable grâce à Python et Ollama.

La supervision temps réel n'est pas encore implémentée dans la version actuelle. Elle est conservée comme perspective d'amélioration future.

## 3. Méthodologie de réalisation

### 3.1 Présentation des membres de l'équipe et de leurs rôles

Le projet est réalisé par deux membres.

| Membre | Rôle principal | Responsabilités |
| --- | --- | --- |
| Hamza Benismail | Backend, intégration IA, architecture et documentation | Développement Laravel, modèles, contrôleurs, API, intégration du service Python, choix d'architecture, documentation technique et rapport. |
| Ahmed Boutouil | Frontend, UI/UX, tests et support de déploiement | Développement Vue.js, pages principales, expérience utilisateur, intégration avec l'API, tests d'interface et participation à la préparation Docker/CI. |

Cette répartition permet de séparer les responsabilités tout en gardant une collaboration continue. Les décisions importantes, comme le choix d'Ollama, l'organisation MVC ou la structure des évaluations, sont discutées au niveau de l'équipe.

### 3.2 Méthodologie de gestion du projet

La méthodologie adoptée est une approche Agile itérative. Le projet est découpé en lots fonctionnels courts. Chaque lot ajoute une fonctionnalité vérifiable, puis les tests et la documentation sont mis à jour.

Les principes appliqués sont :

- développer par modules indépendants ;
- valider chaque fonctionnalité avant de passer à la suivante ;
- garder une documentation évolutive ;
- tester les endpoints backend et les traitements IA ;
- améliorer l'interface progressivement ;
- adapter les priorités selon les difficultés rencontrées.

Les principaux lots déjà réalisés sont :

| Lot | Contenu |
| --- | --- |
| Lot 1 | Documentation initiale, structure du projet et choix d'architecture. |
| Lot 2 | Authentification, rôles, gestion des classes et upload de fichiers. |
| Lot 3 | Passage de MySQL à PostgreSQL. |
| Lot 4 | Extraction de texte, microservice Python IA et génération de notes avec Ollama. |
| Lot 5 | Génération d'évaluations, passage d'examen et correction automatique. |
| Lot 6 | Personnalisation manuelle des questions, ordre des questions et multi-supports. |
| Lot 7 | Génération d'évaluation depuis les fichiers originaux. |
| Lot 8 | Suppression des questions locales hard-codées et passage à un flux IA uniquement. |
| Lot 9 | Amélioration du dashboard et mise à jour du rapport académique. |

### 3.3 Planning de réalisation

| Période | Objectifs | État |
| --- | --- | --- |
| Semaine 1 | Documentation, structure du dépôt, choix Laravel/Vue/Python/Ollama | Réalisé |
| Semaine 2 | Authentification, rôles et base PostgreSQL | Réalisé |
| Semaine 3 | Gestion des classes, codes d'invitation, accès par rôle | Réalisé |
| Semaine 4 | Upload privé, validation des fichiers, métadonnées | Réalisé |
| Semaine 5 | Extraction de texte et service Python IA | Réalisé |
| Semaine 6 | Génération de notes techniques avec Ollama | Réalisé |
| Semaine 7 | Génération d'évaluations depuis supports | Réalisé |
| Semaine 8 | Passage d'évaluations et correction automatique | Réalisé |
| Semaine 9 | Validation finale par l'enseignant et brouillons partiels | Réalisé |
| Semaine 10 | Amélioration UX, dashboard, documentation académique | En cours |
| Semaine 11 | Docker complet, CI/CD GitHub Actions, stabilisation | Prévu |
| Semaine 12 | Supervision, statistiques avancées et améliorations IA | Perspective |

## 4. Analyse et conception

### 4.1 Présentation des acteurs du système et de leurs rôles

#### 4.1.1 Étudiant

L'étudiant représente l'utilisateur apprenant. Il peut :

- créer un compte et se connecter ;
- rejoindre une classe avec un code d'invitation ;
- téléverser ses propres supports ;
- consulter ses classes ;
- accéder aux évaluations publiées ;
- répondre aux QCM et questions ouvertes ;
- recevoir une note temporaire ;
- consulter le feedback de correction.

#### 4.1.2 Enseignant

L'enseignant est l'acteur pédagogique principal. Il peut :

- créer et gérer ses classes ;
- définir un niveau d'assistance IA par défaut ;
- inviter les étudiants grâce à un code ;
- téléverser des supports pédagogiques ;
- extraire le texte de ces supports ;
- générer des notes structurées ;
- générer des évaluations à partir d'un ou plusieurs fichiers ;
- choisir le nombre de QCM et de questions ouvertes ;
- modifier manuellement les questions générées ;
- publier une évaluation ;
- consulter les soumissions ;
- ajuster les scores et valider la note finale.

#### 4.1.3 Administrateur

L'administrateur possède une vision globale. Dans la version actuelle, son rôle permet surtout de consulter les données accessibles globalement selon les endpoints disponibles. Les fonctionnalités avancées d'administration, comme la gestion détaillée des utilisateurs, restent prévues pour une version future.

### 4.2 Diagramme de cas d'utilisation

```mermaid
flowchart LR
    Student["Étudiant"]
    Teacher["Enseignant"]
    Admin["Administrateur"]

    subgraph Eduverse["Système Eduverse"]
        UC1["S'inscrire / se connecter"]
        UC2["Rejoindre une classe"]
        UC3["Téléverser un support"]
        UC4["Extraire le texte"]
        UC5["Générer des notes"]
        UC6["Créer une classe"]
        UC7["Générer une évaluation"]
        UC8["Modifier et publier l'évaluation"]
        UC9["Passer une évaluation"]
        UC10["Recevoir une note temporaire"]
        UC11["Valider la note finale"]
        UC12["Consulter les données globales"]
    end

    Student --> UC1
    Student --> UC2
    Student --> UC3
    Student --> UC9
    Student --> UC10

    Teacher --> UC1
    Teacher --> UC3
    Teacher --> UC4
    Teacher --> UC5
    Teacher --> UC6
    Teacher --> UC7
    Teacher --> UC8
    Teacher --> UC11

    Admin --> UC12
```

Ce diagramme montre les interactions principales entre les acteurs et la plateforme. Il met en évidence le rôle central de l'enseignant dans la création, la vérification et la publication des évaluations.

### 4.3 Diagramme de classes

```mermaid
classDiagram
    class User {
        +int id
        +string name
        +string email
        +string role
        +bool is_active
        +isTeacher()
        +isStudent()
        +isAdmin()
    }

    class Classroom {
        +int id
        +int teacher_id
        +string name
        +string invite_code
        +int default_ai_level
    }

    class UploadedFile {
        +int id
        +int user_id
        +int classroom_id
        +string original_name
        +string path
        +string status
        +text extracted_text
        +text notes_markdown
    }

    class Assessment {
        +int id
        +int classroom_id
        +int teacher_id
        +string title
        +string status
        +array ai_metadata
        +isPublished()
    }

    class AssessmentQuestion {
        +int id
        +string type
        +text prompt
        +array options
        +string correct_option
        +text expected_answer
        +float points
    }

    class AssessmentSubmission {
        +int id
        +int student_id
        +string grading_status
        +float total_score
        +isFinal()
    }

    class AssessmentAnswer {
        +int id
        +text answer_text
        +string selected_option
        +float score
        +bool teacher_adjusted
    }

    User "1" --> "many" Classroom : enseigne
    User "many" --> "many" Classroom : rejoint
    User "1" --> "many" UploadedFile : dépose
    Classroom "1" --> "many" UploadedFile : contient
    Classroom "1" --> "many" Assessment : possède
    Assessment "1" --> "many" AssessmentQuestion : contient
    Assessment "1" --> "many" AssessmentSubmission : reçoit
    AssessmentSubmission "1" --> "many" AssessmentAnswer : contient
    AssessmentQuestion "1" --> "many" AssessmentAnswer : corrige
```

Ce diagramme de classes présente les principales entités métier. Les classes les plus importantes sont `User`, `Classroom`, `UploadedFile`, `Assessment`, `AssessmentQuestion`, `AssessmentSubmission` et `AssessmentAnswer`.

### 4.4 Diagramme entité-relation

```mermaid
erDiagram
    USERS ||--o{ CLASSROOMS : teaches
    USERS }o--o{ CLASSROOMS : enrolls
    USERS ||--o{ UPLOADED_FILES : uploads
    CLASSROOMS ||--o{ UPLOADED_FILES : groups
    CLASSROOMS ||--o{ ASSESSMENTS : owns
    USERS ||--o{ ASSESSMENTS : creates
    ASSESSMENTS ||--o{ ASSESSMENT_QUESTIONS : contains
    ASSESSMENTS ||--o{ ASSESSMENT_SUBMISSIONS : receives
    USERS ||--o{ ASSESSMENT_SUBMISSIONS : submits
    ASSESSMENT_SUBMISSIONS ||--o{ ASSESSMENT_ANSWERS : includes
    ASSESSMENT_QUESTIONS ||--o{ ASSESSMENT_ANSWERS : answered_by
    ASSESSMENTS }o--o{ UPLOADED_FILES : generated_from

    USERS {
        int id PK
        string name
        string email
        string role
        bool is_active
    }

    CLASSROOMS {
        int id PK
        int teacher_id FK
        string name
        string invite_code
        int default_ai_level
    }

    UPLOADED_FILES {
        int id PK
        int user_id FK
        int classroom_id FK
        string original_name
        string status
        text extracted_text
        text notes_markdown
    }

    ASSESSMENTS {
        int id PK
        int classroom_id FK
        int teacher_id FK
        string title
        string status
        json ai_metadata
    }

    ASSESSMENT_QUESTIONS {
        int id PK
        int assessment_id FK
        string type
        text prompt
        float points
    }

    ASSESSMENT_SUBMISSIONS {
        int id PK
        int assessment_id FK
        int student_id FK
        string grading_status
        float total_score
    }
```

Ce diagramme montre la structure relationnelle de la base PostgreSQL. Les relations plusieurs-à-plusieurs sont utilisées pour les inscriptions aux classes et pour les fichiers sources d'une évaluation.

### 4.5 Diagramme de séquence

```mermaid
sequenceDiagram
    actor Teacher as Enseignant
    participant Vue as Frontend Vue.js
    participant Laravel as API Laravel
    participant Python as Service Python IA
    participant Ollama as Ollama
    participant DB as PostgreSQL

    Teacher->>Vue: Choisit les fichiers et le nombre de questions
    Vue->>Laravel: POST /api/assessments
    Laravel->>DB: Vérifie classe et fichiers
    Laravel->>Python: POST /generate-assessment-from-files
    Python->>Python: Extrait le texte des fichiers
    Python->>Python: Nettoie le texte et prépare les faits
    Python->>Ollama: Demande des questions en JSON
    Ollama-->>Python: Retourne des questions candidates
    Python->>Python: Valide type, source_quote et qualité
    Python-->>Laravel: Retourne questions valides + métadonnées
    Laravel->>DB: Crée un brouillon d'évaluation
    Laravel-->>Vue: Retourne le brouillon éditable
    Vue-->>Teacher: Affiche questions et avertissement si partiel
```

Ce diagramme décrit le scénario de génération d'évaluation. Le point important est que les questions viennent d'Ollama ; le service Python valide et rejette, mais ne fabrique pas de questions de remplacement.

## 5. Technologies utilisées

### 5.1 Langages de programmation

| Langage | Utilisation |
| --- | --- |
| PHP | Backend Laravel, API REST, modèles, contrôleurs, validation et tests. |
| JavaScript | Frontend Vue.js, navigation, gestion des états et appels API. |
| Python | Microservice IA, extraction de texte, appels Ollama et validation des réponses. |
| SQL | Modélisation et manipulation des données PostgreSQL. |
| Markdown | Documentation du projet et rapport académique. |

### 5.2 Frameworks et bibliothèques

| Technologie | Rôle |
| --- | --- |
| Laravel | Backend MVC, API, authentification Sanctum, validation et stockage. |
| Laravel Sanctum | Authentification par token Bearer entre Vue.js et Laravel. |
| Vue.js | Interface utilisateur dynamique. |
| Vue Router | Navigation entre dashboard, classes, uploads et évaluations. |
| Pinia | Stockage de l'état d'authentification. |
| Axios | Communication HTTP avec l'API Laravel. |
| FastAPI | API Python pour l'extraction et les fonctionnalités IA. |
| Ollama | Exécution locale du modèle d'intelligence artificielle. |
| Mermaid | Diagrammes UML dans la documentation Markdown. |

### 5.3 Base de données et stockage

La base de données choisie est PostgreSQL. Elle stocke les utilisateurs, classes, inscriptions, fichiers, évaluations, questions, soumissions et réponses.

Les fichiers uploadés sont stockés dans un disque privé Laravel, et non dans le dossier public. Cela évite d'exposer directement les supports de cours par URL.

### 5.4 Environnement et outils

| Outil | Utilisation |
| --- | --- |
| Docker | Conteneurisation prévue des services Laravel, Vue.js, Python, Ollama et PostgreSQL. |
| Docker Compose | Orchestration locale des services. |
| Git | Versionnement du code. |
| GitHub | Hébergement du dépôt et collaboration. |
| GitHub Actions | CI/CD prévu pour lancer tests, lint et builds. |
| PHPUnit | Tests backend Laravel. |
| Pytest | Tests du service Python IA. |
| Ruff | Vérification de style Python. |
| Vite | Serveur et build frontend Vue.js. |

## 6. Réalisation

### 6.1 Réalisation du service Python IA

Le service Python constitue le moteur IA d'Eduverse. Il est développé avec FastAPI et expose plusieurs endpoints internes utilisés par Laravel.

#### 6.1.1 Extraction de texte

Le service reçoit un fichier encodé en base64 avec son nom et son type MIME. Il extrait ensuite le texte selon le type du fichier :

- texte brut ;
- PDF ;
- DOCX ;
- PPTX ;
- fichiers de code.

Le résultat retourné contient le texte extrait et des métadonnées d'extraction. Ce texte sert ensuite à générer des notes ou des évaluations.

#### 6.1.2 Génération de notes

L'endpoint de génération de notes reçoit un titre, un texte source et un niveau d'assistance IA. Le service construit un prompt destiné à Ollama et demande des notes techniques structurées en français.

Le résultat est sauvegardé côté Laravel dans le fichier uploadé avec :

- un titre de notes ;
- le contenu Markdown ;
- les métadonnées IA ;
- la date de génération.

#### 6.1.3 Génération d'évaluations

La génération d'évaluations a été améliorée plusieurs fois. La version actuelle suit une règle stricte : les questions doivent être créées par Ollama uniquement.

Le service Python peut :

- lire directement plusieurs fichiers envoyés par Laravel ;
- nettoyer le texte extrait ;
- identifier des faits exploitables du cours ;
- envoyer ces faits à Ollama ;
- recevoir des questions QCM ou ouvertes en JSON ;
- vérifier que chaque question contient une citation source `metadata.source_quote` ;
- rejeter les questions génériques, répétées ou contenant des termes comme `Eduverse`, `Ollama` ou `support` ;
- retourner une génération partielle si certaines questions seulement sont valides ;
- retourner une erreur si aucune question valide n'est produite.

Ce comportement évite les anciennes questions locales trop mécaniques. Par exemple, le service ne produit plus de questions du type "Que faut-il retenir concernant...". Si le modèle ne produit que cinq bonnes questions sur huit demandées, Eduverse crée un brouillon de cinq questions et avertit l'enseignant.

#### 6.1.4 Correction automatique

Pour les questions ouvertes, le service Python peut appeler Ollama afin de proposer une note et un feedback. Cette note est considérée comme temporaire. L'enseignant garde la possibilité de la modifier avant validation finale.

### 6.2 Réalisation du backend Laravel

Le backend Laravel représente la couche modèle et contrôleur de l'architecture MVC.

#### 6.2.1 Authentification et rôles

L'authentification utilise Laravel Sanctum avec des tokens Bearer. Les rôles principaux sont :

- `student` ;
- `teacher` ;
- `admin`.

L'inscription publique accepte seulement les rôles étudiant et enseignant. Le rôle administrateur n'est pas autorisé via le formulaire public.

Les endpoints principaux sont :

- `POST /api/auth/register` ;
- `POST /api/auth/login` ;
- `GET /api/auth/me` ;
- `POST /api/auth/logout`.

#### 6.2.2 Gestion des classes

Le module classes permet :

- à l'enseignant de créer une classe ;
- de générer un code d'invitation ;
- à l'étudiant de rejoindre une classe ;
- à l'enseignant de voir les étudiants inscrits ;
- à l'administrateur de consulter toutes les classes.

Les règles d'accès empêchent un enseignant de gérer une classe qui ne lui appartient pas, et empêchent un étudiant d'accéder à une classe non rejointe.

#### 6.2.3 Upload et stockage de fichiers

Le backend valide les fichiers uploadés selon :

- le type de fichier ;
- la taille maximale ;
- l'accès à la classe associée.

Les fichiers sont stockés dans le stockage privé Laravel. Les métadonnées sont sauvegardées en base : nom original, nom stocké, chemin, type MIME, taille, statut, texte extrait et notes générées.

#### 6.2.4 Intégration avec le service IA

Laravel communique avec le service Python via un service dédié `AiContentService`. Ce service encapsule les appels HTTP :

- extraction de texte ;
- génération de notes ;
- génération d'évaluations depuis fichiers ;
- correction de questions ouvertes.

Cette séparation rend le backend plus clair : les contrôleurs Laravel ne connaissent pas les détails internes d'Ollama.

#### 6.2.5 Évaluations

Le module d'évaluation permet à l'enseignant de :

- sélectionner un ou plusieurs supports ;
- choisir le nombre de QCM ;
- choisir le nombre de questions ouvertes ;
- choisir l'ordre des questions ;
- générer un brouillon ;
- modifier les questions ;
- ajouter ou supprimer des questions ;
- réordonner les questions ;
- publier l'évaluation.

Laravel stocke aussi les métadonnées de génération IA, notamment :

- nombre de questions demandées ;
- nombre de questions acceptées ;
- nombre de questions manquantes ;
- état partiel ou complet ;
- nombre de rejets de validation.

#### 6.2.6 Soumissions et correction

Lorsqu'un étudiant soumet une évaluation :

- les QCM sont corrigés automatiquement par comparaison avec la bonne option ;
- les questions ouvertes peuvent être corrigées par l'IA ;
- la note produite est une `Temp Grade` ;
- l'enseignant peut ajuster les scores et feedbacks ;
- la note devient finale après validation.

### 6.3 Réalisation du frontend Vue.js

Le frontend constitue la couche vue de l'application. Il est développé avec Vue.js, Vue Router, Pinia et Axios.

#### 6.3.1 Authentification

Les pages de connexion et d'inscription permettent à l'utilisateur de créer une session. Le token Sanctum est stocké localement pour cette première version et envoyé automatiquement dans les requêtes Axios.

#### 6.3.2 Dashboard

Le dashboard affiche maintenant des informations réellement liées aux données de l'utilisateur :

- nombre de classes ;
- nombre d'étudiants inscrits pour les enseignants ;
- nombre de supports ;
- nombre de notes IA disponibles ;
- nombre d'évaluations ;
- nombre de brouillons et d'évaluations publiées ;
- nombre de brouillons partiels ;
- dernières évaluations ;
- derniers supports ;
- actions rapides selon le rôle.

Le module de supervision a été retiré de l'interface, car il n'est pas encore implémenté.

#### 6.3.3 Gestion des classes

La page classes permet :

- à l'enseignant de créer une classe ;
- à l'étudiant de rejoindre une classe par code ;
- de consulter les classes disponibles selon le rôle.

#### 6.3.4 Uploads et notes

La page uploads permet de téléverser un fichier, lancer l'extraction de texte, générer les notes IA et consulter le résultat. Le frontend affiche les états de traitement et les erreurs retournées par Laravel.

#### 6.3.5 Évaluations

La page évaluations est l'interface la plus complète. Elle permet à l'enseignant de :

- choisir une classe ;
- choisir plusieurs supports dans un menu avec recherche ;
- définir les nombres de QCM et de questions ouvertes ;
- générer une évaluation ;
- voir si la génération est partielle ;
- modifier les questions avant publication ;
- sauvegarder et publier ;
- consulter les copies ;
- valider les notes finales.

L'étudiant peut ouvrir une évaluation publiée, répondre aux questions et recevoir une note temporaire.

### 6.4 Interfaces de l'application

Les principales interfaces prévues ou réalisées sont les suivantes.

| Interface | Description |
| --- | --- |
| Connexion | Formulaire d'accès avec email et mot de passe. |
| Inscription | Création de compte étudiant ou enseignant. |
| Dashboard | Vue synthétique selon le rôle, avec statistiques et actions rapides. |
| Classes | Création, consultation et inscription par code invitation. |
| Uploads | Téléversement, extraction de texte et génération de notes. |
| Évaluations enseignant | Génération depuis fichiers, édition des questions, publication. |
| Évaluations étudiant | Passage d'évaluation et affichage de la note temporaire. |
| Correction enseignant | Ajustement des scores et validation de la note finale. |

## 7. Conclusion

### 7.1 Synthèse du travail réalisé

Le projet Eduverse a permis de construire une base fonctionnelle solide pour une plateforme d'apprentissage de la programmation assistée par IA. Les principaux modules réalisés sont l'authentification, les rôles, la gestion des classes, les uploads, l'extraction de texte, la génération de notes, la génération d'évaluations, le passage d'examens, la correction automatique et la validation finale par l'enseignant.

Le travail réalisé montre aussi l'intérêt d'une architecture séparée. Laravel gère les règles métier et la base de données, Vue.js gère l'expérience utilisateur, Python isole les traitements IA, et Ollama fournit une solution locale pour l'intelligence artificielle.

Une attention particulière a été portée à la qualité des évaluations générées. Les questions ne sont plus fabriquées localement par des modèles hard-codés. Elles doivent venir d'Ollama, être liées au cours et passer une validation stricte. Cette décision améliore la cohérence pédagogique et évite les questions répétitives ou génériques.

### 7.2 Difficultés rencontrées

Plusieurs difficultés ont été rencontrées pendant la réalisation.

| Difficulté | Explication | Solution appliquée |
| --- | --- | --- |
| Qualité des questions IA | Les premières questions étaient trop génériques ou répétitives. | Suppression des questions locales, validation stricte et brouillons partiels. |
| Extraction PDF | Certains textes extraits contenaient du bruit ou des lignes mal coupées. | Nettoyage du texte et reconstruction partielle des phrases. |
| Intégration Ollama | Le modèle local peut être lent ou manquer de mémoire. | Modèle configurable, messages d'erreur plus clairs et paramètres dédiés. |
| Upload de gros fichiers | PHP local limitait parfois la taille réelle acceptée. | Script de lancement local avec limites PHP adaptées. |
| CORS local | Le frontend Vite et Laravel utilisent des ports différents. | Configuration CORS adaptée à `localhost:5173`. |
| Correction des questions ouvertes | Une note automatique ne suffit pas toujours. | Introduction de la note temporaire et validation finale par l'enseignant. |

## 8. Perspectives

### 8.1 Améliorations futures

Plusieurs améliorations peuvent être ajoutées dans les prochaines versions.

| Perspective | Description |
| --- | --- |
| Supervision temps réel | Ajouter un module de suivi pendant les évaluations : activité, changements d'onglet, alertes et journalisation. |
| Statistiques avancées | Créer des tableaux de bord avec progression, résultats par classe et difficultés fréquentes. |
| Exécution de code | Ajouter un environnement sécurisé pour tester automatiquement du code étudiant. |
| Banque de questions | Permettre aux enseignants de sauvegarder, réutiliser et améliorer les questions générées. |
| Chat pédagogique contrôlé | Ajouter une assistance IA conversationnelle avec niveaux configurables par classe. |
| CI/CD complet | Finaliser GitHub Actions pour tests backend, tests Python, build frontend et préparation Docker. |
| Docker complet | Stabiliser `docker-compose` avec Laravel, Vue.js, Python, Ollama, PostgreSQL et Redis. |
| Administration avancée | Ajouter une gestion complète des utilisateurs, rôles et paramètres globaux. |
| Export PDF | Permettre l'export des notes, évaluations et résultats. |
| Amélioration IA | Tester plusieurs modèles Ollama et comparer la qualité des générations. |

Ces perspectives montrent que la version actuelle constitue une base MVP solide, mais que le projet peut évoluer vers une plateforme académique plus complète.
