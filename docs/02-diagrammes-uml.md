# Diagrammes UML du projet Eduverse

Ce document regroupe les diagrammes UML et de conception de la plateforme Eduverse. Les diagrammes sont écrits avec Mermaid afin de rester lisibles dans GitHub, faciles à modifier et exportables vers d'autres formats.

Les diagrammes avancés servent à décrire la conception technique. Les diagrammes simplifiés servent à présenter rapidement l'idée du système pendant une soutenance ou une revue de projet.

## 1. Diagramme de classes avancé

```mermaid
classDiagram
    direction TB

    class User {
        +int id
        +string name
        +string email
        +string passwordHash
        +UserRole role
        +datetime createdAt
        +datetime updatedAt
        +register()
        +login()
        +logout()
        +updateProfile()
    }

    class Student {
        +joinClassroom(inviteCode)
        +uploadMaterial(file)
        +viewNotes(contentId)
        +takeAssessment(assessmentId)
        +submitAssessment(answers)
        +askAssistant(prompt)
        +viewGrades()
    }

    class Teacher {
        +createClassroom(name)
        +publishContent(contentId)
        +generateAssessment(params)
        +configureAILevel(scope, level)
        +monitorClassroom(classroomId)
        +reviewSubmission(submissionId)
        +overrideGrade(submissionId, score)
    }

    class Admin {
        +manageUsers()
        +deactivateUser(userId)
        +viewPlatformStats()
        +configureSystem()
    }

    class Classroom {
        +int id
        +string name
        +string inviteCode
        +int teacherId
        +int defaultAILevel
        +datetime createdAt
        +addStudent(studentId)
        +removeStudent(studentId)
        +getMembers()
        +setDefaultAILevel(level)
    }

    class UploadedFile {
        +int id
        +int userId
        +string originalName
        +string storagePath
        +string mimeType
        +int sizeBytes
        +FileStatus status
        +validate()
        +store()
        +markProcessed()
    }

    class LearningContent {
        +int id
        +int uploadedFileId
        +int ownerId
        +int classroomId
        +string title
        +text rawText
        +text structuredNotes
        +ContentStatus status
        +generateNotes()
        +expandNotes()
        +publish()
        +download()
    }

    class Assessment {
        +int id
        +int classroomId
        +int teacherId
        +string title
        +AssessmentType type
        +Difficulty difficulty
        +int timeLimitMinutes
        +datetime publishedAt
        +generate()
        +publish()
        +close()
        +getReport()
    }

    class Question {
        +int id
        +int assessmentId
        +QuestionType type
        +text statement
        +json options
        +text expectedAnswer
        +int points
        +int sortOrder
        +grade(answer)
    }

    class Submission {
        +int id
        +int assessmentId
        +int studentId
        +json answers
        +decimal score
        +json feedback
        +SubmissionStatus status
        +datetime startedAt
        +datetime submittedAt
        +submit()
        +autoGrade()
        +setTeacherOverride(score)
    }

    class AIConfiguration {
        +int id
        +int classroomId
        +int assessmentId
        +int studentId
        +int level
        +int setBy
        +resolveEffectiveLevel()
        +validateLevel()
        +apply()
    }

    class AIInteraction {
        +int id
        +int studentId
        +int classroomId
        +int assessmentId
        +int assistanceLevel
        +text prompt
        +text response
        +datetime createdAt
        +log()
    }

    class SupervisionLog {
        +int id
        +int studentId
        +int classroomId
        +int assessmentId
        +SupervisionEvent eventType
        +json metadata
        +datetime createdAt
        +record()
        +getTimeline()
    }

    class Notification {
        +int id
        +int userId
        +string type
        +text message
        +bool isRead
        +send()
        +markAsRead()
    }

    class LaravelAPI {
        +validateRequest()
        +authorizeUser()
        +dispatchJob()
        +returnJson()
    }

    class PythonAIService {
        +transformContent(text)
        +expandLesson(notes)
        +generateAssessment(context)
        +gradeSubmission(payload)
        +chat(prompt, level)
    }

    class OllamaModel {
        +generate(prompt)
        +stream(prompt)
    }

    User <|-- Student
    User <|-- Teacher
    User <|-- Admin

    Teacher "1" --> "*" Classroom : gère
    Classroom "*" --> "*" Student : inscrit
    User "1" --> "*" UploadedFile : téléverse
    UploadedFile "1" --> "0..1" LearningContent : produit
    Classroom "1" --> "*" LearningContent : contient
    Classroom "1" --> "*" Assessment : contient
    Assessment "1" *-- "*" Question : compose
    Student "1" --> "*" Submission : soumet
    Assessment "1" --> "*" Submission : reçoit
    Classroom "1" --> "*" AIConfiguration : configure
    Student "1" --> "*" AIInteraction : déclenche
    Classroom "1" --> "*" SupervisionLog : trace
    User "1" --> "*" Notification : reçoit

    LaravelAPI --> PythonAIService : appelle
    PythonAIService --> OllamaModel : interroge
    PythonAIService --> AIInteraction : journalise
```

Ce diagramme montre les classes principales du domaine. Les utilisateurs sont spécialisés en étudiants, enseignants et administrateurs. Les classes, contenus, évaluations, soumissions, configurations IA et journaux de supervision constituent le coeur fonctionnel. Le backend Laravel orchestre les actions métier, tandis que le service Python communique avec Ollama pour les traitements IA.

## 2. Diagramme de classes simplifié

```mermaid
classDiagram
    direction LR

    class User {
        id
        name
        email
        role
    }

    class Classroom {
        id
        name
        inviteCode
        defaultAILevel
    }

    class Content {
        id
        title
        structuredNotes
    }

    class Assessment {
        id
        title
        difficulty
    }

    class Submission {
        id
        score
        feedback
    }

    class AIService {
        transform()
        generate()
        grade()
        assist()
    }

    class SupervisionLog {
        eventType
        metadata
    }

    User "1" --> "*" Classroom : enseigne ou rejoint
    Classroom "1" --> "*" Content : contient
    Classroom "1" --> "*" Assessment : propose
    Assessment "1" --> "*" Submission : reçoit
    Classroom "1" --> "*" SupervisionLog : surveille
    AIService --> Content : transforme
    AIService --> Assessment : génère
    AIService --> Submission : corrige
```

Ce diagramme simplifié met en avant la logique générale : les utilisateurs participent à des classes, les classes contiennent des contenus et des évaluations, les étudiants soumettent des réponses et l'IA intervient sur la transformation, la génération et la correction.

## 3. Diagramme entité-relation avancé

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar password_hash
        enum role "student | teacher | admin"
        boolean is_active
        timestamp email_verified_at
        timestamp created_at
        timestamp updated_at
    }

    classrooms {
        bigint id PK
        bigint teacher_id FK
        varchar name
        varchar description
        varchar invite_code UK
        int default_ai_level
        timestamp created_at
        timestamp updated_at
    }

    classroom_user {
        bigint id PK
        bigint classroom_id FK
        bigint user_id FK
        enum membership_role "student | assistant"
        timestamp joined_at
    }

    uploaded_files {
        bigint id PK
        bigint user_id FK
        varchar original_name
        varchar storage_path
        varchar mime_type
        bigint size_bytes
        enum status "stored | parsing | parsed | failed"
        timestamp created_at
        timestamp updated_at
    }

    learning_contents {
        bigint id PK
        bigint uploaded_file_id FK
        bigint owner_id FK
        bigint classroom_id FK
        varchar title
        longtext raw_text
        longtext structured_notes
        enum status "draft | processing | ready | published | failed"
        timestamp published_at
        timestamp created_at
        timestamp updated_at
    }

    assessments {
        bigint id PK
        bigint classroom_id FK
        bigint teacher_id FK
        bigint learning_content_id FK
        varchar title
        enum type "quiz | coding | practice_test"
        enum difficulty "easy | medium | hard"
        int time_limit_minutes
        int question_count
        int ai_level_override
        timestamp published_at
        timestamp created_at
        timestamp updated_at
    }

    questions {
        bigint id PK
        bigint assessment_id FK
        enum type "mcq | coding | short_answer | fill_blank"
        text statement
        json options
        text expected_answer
        json test_cases
        int points
        int sort_order
    }

    submissions {
        bigint id PK
        bigint assessment_id FK
        bigint student_id FK
        json answers
        decimal score
        json feedback
        enum status "started | submitted | graded | reviewed"
        boolean auto_graded
        timestamp started_at
        timestamp submitted_at
        timestamp graded_at
    }

    ai_configurations {
        bigint id PK
        bigint classroom_id FK
        bigint assessment_id FK
        bigint student_id FK
        bigint set_by FK
        int level
        timestamp created_at
        timestamp updated_at
    }

    ai_interactions {
        bigint id PK
        bigint student_id FK
        bigint classroom_id FK
        bigint assessment_id FK
        int assistance_level
        text prompt
        longtext response
        json metadata
        timestamp created_at
    }

    supervision_logs {
        bigint id PK
        bigint student_id FK
        bigint classroom_id FK
        bigint assessment_id FK
        enum event_type "focus_lost | focus_returned | idle | paste | activity | alert"
        json metadata
        int engagement_score
        timestamp created_at
    }

    notifications {
        bigint id PK
        bigint user_id FK
        varchar type
        text message
        boolean is_read
        timestamp read_at
        timestamp created_at
    }

    users ||--o{ classrooms : "enseignant"
    users ||--o{ classroom_user : "membre"
    classrooms ||--o{ classroom_user : "inscriptions"
    users ||--o{ uploaded_files : "téléverse"
    uploaded_files ||--o| learning_contents : "devient"
    users ||--o{ learning_contents : "possède"
    classrooms ||--o{ learning_contents : "publie"
    classrooms ||--o{ assessments : "contient"
    users ||--o{ assessments : "crée"
    learning_contents ||--o{ assessments : "source"
    assessments ||--o{ questions : "compose"
    assessments ||--o{ submissions : "reçoit"
    users ||--o{ submissions : "soumet"
    classrooms ||--o{ ai_configurations : "niveau par défaut"
    assessments ||--o{ ai_configurations : "override"
    users ||--o{ ai_configurations : "cible ou auteur"
    users ||--o{ ai_interactions : "demande"
    classrooms ||--o{ ai_interactions : "contexte"
    users ||--o{ supervision_logs : "génère"
    classrooms ||--o{ supervision_logs : "surveille"
    assessments ||--o{ supervision_logs : "pendant"
    users ||--o{ notifications : "reçoit"
```

Ce modèle relationnel représente les tables principales de la base de données. Les clés étrangères relient les utilisateurs aux classes, contenus, évaluations et événements. Les champs JSON sont utilisés pour stocker des données variables comme les réponses, options, métadonnées IA ou événements de supervision.

## 4. Diagramme entité-relation simplifié

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email
        string role
    }

    CLASSROOMS {
        bigint id PK
        bigint teacher_id FK
        string name
        string invite_code
    }

    CONTENTS {
        bigint id PK
        bigint file_id FK
        text structured_notes
    }

    ASSESSMENTS {
        bigint id PK
        bigint classroom_id FK
        string title
    }

    CLASSROOM_USER {
        bigint id PK
        bigint classroom_id FK
        bigint user_id FK
    }

    FILES {
        bigint id PK
        bigint user_id FK
        string original_name
    }

    QUESTIONS {
        bigint id PK
        bigint assessment_id FK
        text statement
    }

    SUBMISSIONS {
        bigint id PK
        bigint assessment_id FK
        bigint student_id FK
        decimal score
    }

    AI_CONFIGS {
        bigint id PK
        bigint classroom_id FK
        int level
    }

    SUPERVISION_LOGS {
        bigint id PK
        bigint classroom_id FK
        string event_type
    }

    USERS ||--o{ CLASSROOMS : enseigne
    USERS ||--o{ CLASSROOM_USER : rejoint
    CLASSROOMS ||--o{ CLASSROOM_USER : contient
    USERS ||--o{ FILES : téléverse
    FILES ||--o| CONTENTS : transforme
    CLASSROOMS ||--o{ ASSESSMENTS : propose
    ASSESSMENTS ||--o{ QUESTIONS : contient
    ASSESSMENTS ||--o{ SUBMISSIONS : reçoit
    USERS ||--o{ SUBMISSIONS : soumet
    CLASSROOMS ||--o{ AI_CONFIGS : contrôle
    CLASSROOMS ||--o{ SUPERVISION_LOGS : surveille
```

Ce diagramme simplifié sert à expliquer rapidement la structure de données : des utilisateurs appartiennent à des classes, les classes contiennent des contenus et des évaluations, et les évaluations reçoivent des soumissions.

## 5. Diagramme de cas d'utilisation

```mermaid
flowchart LR
    S([Étudiant])
    T([Enseignant])
    A([Administrateur])
    O{{Ollama}}
    P{{Service Python IA}}

    subgraph EDU["Plateforme Eduverse"]
        direction TB

        subgraph AUTH["Authentification"]
            UC_LOGIN[Se connecter]
            UC_REGISTER[Créer un compte]
            UC_PROFILE[Gérer le profil]
        end

        subgraph CLASS["Classes"]
            UC_CREATE_CLASS[Créer une classe]
            UC_JOIN_CLASS[Rejoindre une classe]
            UC_MEMBERS[Gérer les membres]
        end

        subgraph CONTENT["Contenus"]
            UC_UPLOAD[Téléverser un support]
            UC_TRANSFORM[Transformer en notes]
            UC_EXPAND[Étendre des notes courtes]
            UC_REVIEW[Relire et publier]
            UC_VIEW_NOTES[Consulter les notes]
        end

        subgraph ASSESS["Évaluations"]
            UC_GEN_ASM[Générer une évaluation]
            UC_CONFIG_ASM[Configurer une évaluation]
            UC_TAKE_ASM[Passer une évaluation]
            UC_GRADE[Corriger automatiquement]
            UC_RESULTS[Consulter les résultats]
            UC_OVERRIDE[Modifier une note]
        end

        subgraph AICTRL["Contrôle IA"]
            UC_SET_AI[Définir le niveau IA]
            UC_CHAT[Demander de l'aide IA]
            UC_ENFORCE[Appliquer les restrictions IA]
        end

        subgraph SUP["Supervision"]
            UC_MONITOR[Superviser en temps réel]
            UC_LOG[Journaliser l'activité]
            UC_ALERT[Recevoir des alertes]
            UC_TIMELINE[Consulter la chronologie]
        end

        subgraph ADMIN["Administration"]
            UC_USERS[Gérer les utilisateurs]
            UC_STATS[Voir les statistiques]
            UC_SETTINGS[Configurer la plateforme]
        end
    end

    S --> UC_LOGIN
    S --> UC_REGISTER
    S --> UC_PROFILE
    S --> UC_JOIN_CLASS
    S --> UC_UPLOAD
    S --> UC_VIEW_NOTES
    S --> UC_EXPAND
    S --> UC_TAKE_ASM
    S --> UC_RESULTS
    S --> UC_CHAT

    T --> UC_LOGIN
    T --> UC_CREATE_CLASS
    T --> UC_MEMBERS
    T --> UC_REVIEW
    T --> UC_GEN_ASM
    T --> UC_CONFIG_ASM
    T --> UC_OVERRIDE
    T --> UC_SET_AI
    T --> UC_MONITOR
    T --> UC_TIMELINE

    A --> UC_LOGIN
    A --> UC_USERS
    A --> UC_STATS
    A --> UC_SETTINGS

    UC_UPLOAD -.->|inclut| UC_TRANSFORM
    UC_GEN_ASM -.->|utilise| P
    UC_GRADE -.->|utilise| P
    UC_CHAT -.->|inclut| UC_ENFORCE
    UC_CHAT -.->|utilise| P
    UC_TAKE_ASM -.->|inclut| UC_LOG
    UC_LOG -.->|déclenche| UC_ALERT
    P --> O
```

Ce diagramme présente les interactions entre les acteurs et le système. L'étudiant se concentre sur l'apprentissage, l'enseignant sur la gestion pédagogique et l'administrateur sur la gestion globale. Le service Python IA et Ollama interviennent comme systèmes internes de support.

## 6. Séquence : téléversement et transformation IA

```mermaid
sequenceDiagram
    actor Student as Étudiant
    participant Vue as Interface Vue.js
    participant Laravel as API Laravel
    participant DB as Base de données
    participant Queue as File de jobs
    participant Python as Service Python IA
    participant Ollama as Ollama

    Student->>Vue: Sélectionne un fichier
    Vue->>Laravel: POST /api/files
    Laravel->>Laravel: Valider type, taille et droits

    alt Fichier invalide
        Laravel-->>Vue: 422 Erreur de validation
        Vue-->>Student: Afficher le message d'erreur
    else Fichier valide
        Laravel->>DB: Enregistrer fichier et métadonnées
        Laravel->>Queue: Planifier TransformContentJob
        Laravel-->>Vue: 202 Traitement démarré
        Queue->>Laravel: Exécuter le job
        Laravel->>Laravel: Extraire le texte du fichier
        Laravel->>Python: POST /ai/transform avec texte extrait
        Python->>Python: Construire le prompt pédagogique
        Python->>Ollama: Générer des notes structurées
        Ollama-->>Python: Réponse du modèle local
        Python-->>Laravel: Notes structurées
        Laravel->>DB: Enregistrer le contenu généré
        Laravel-->>Vue: Notification ou statut terminé
        Vue-->>Student: Afficher les notes techniques
    end
```

Cette séquence montre que la transformation est asynchrone. Laravel valide et stocke le fichier, puis délègue le traitement long à une file de jobs et au service Python IA.

## 7. Séquence : génération d'évaluation

```mermaid
sequenceDiagram
    actor Teacher as Enseignant
    participant Vue as Interface Vue.js
    participant Laravel as API Laravel
    participant DB as Base de données
    participant Python as Service Python IA
    participant Ollama as Ollama

    Teacher->>Vue: Choisit un contenu et les paramètres
    Vue->>Laravel: POST /api/assessments/generate
    Laravel->>Laravel: Vérifier rôle enseignant et accès à la classe
    Laravel->>DB: Charger contenu source
    Laravel->>Python: Envoyer contenu, difficulté et nombre de questions
    Python->>Python: Préparer prompt de génération
    Python->>Ollama: Générer questions et réponses attendues
    Ollama-->>Python: Questions structurées
    Python-->>Laravel: JSON d'évaluation
    Laravel->>Laravel: Valider structure des questions
    Laravel->>DB: Créer évaluation et questions
    Laravel-->>Vue: Évaluation créée en brouillon
    Vue-->>Teacher: Afficher aperçu et options de publication
```

L'enseignant reste responsable de la publication. L'IA propose une évaluation, mais Laravel valide la structure et l'enseignant peut relire avant de la rendre disponible.

## 8. Séquence : soumission et correction automatique

```mermaid
sequenceDiagram
    actor Student as Étudiant
    participant Vue as Interface Vue.js
    participant Laravel as API Laravel
    participant DB as Base de données
    participant Grader as Service de correction
    participant Python as Service Python IA
    participant Ollama as Ollama

    Student->>Vue: Soumet ses réponses
    Vue->>Laravel: POST /api/assessments/{id}/submit
    Laravel->>Laravel: Vérifier inscription et délai
    Laravel->>DB: Enregistrer la soumission
    Laravel->>Grader: Corriger réponses objectives
    Grader-->>Laravel: Score partiel

    opt Réponses nécessitant une analyse IA
        Laravel->>Python: Envoyer réponses et barème
        Python->>Ollama: Demander analyse et feedback
        Ollama-->>Python: Feedback et score suggéré
        Python-->>Laravel: Résultat de correction IA
    end

    Laravel->>Laravel: Combiner scores et feedback
    Laravel->>DB: Mettre à jour la note finale
    Laravel-->>Vue: Résultat et feedback
    Vue-->>Student: Afficher la correction
```

Cette séquence sépare la correction déterministe des QCM et la correction assistée par IA. L'enseignant peut ensuite réviser la note si nécessaire.

## 9. Séquence : application du niveau d'assistance IA

```mermaid
sequenceDiagram
    actor Student as Étudiant
    participant Vue as Interface Vue.js
    participant Laravel as API Laravel
    participant DB as Base de données
    participant Policy as Moteur de niveau IA
    participant Python as Service Python IA
    participant Ollama as Ollama

    Student->>Vue: Pose une question à l'assistant
    Vue->>Laravel: POST /api/ai/chat
    Laravel->>DB: Charger configuration IA du contexte
    Laravel->>Policy: Résoudre le niveau effectif

    alt Niveau 0 %
        Policy-->>Laravel: Assistance désactivée
        Laravel-->>Vue: Message de restriction
        Vue-->>Student: Afficher que l'IA est désactivée
    else Niveau supérieur à 0 %
        Policy-->>Laravel: Niveau autorisé
        Laravel->>Python: Envoyer prompt et niveau
        Python->>Python: Ajouter les contraintes du niveau
        Python->>Ollama: Générer une réponse contrôlée
        Ollama-->>Python: Réponse brute
        Python->>Python: Filtrer selon le niveau
        Python-->>Laravel: Réponse filtrée
        Laravel->>DB: Journaliser l'interaction IA
        Laravel-->>Vue: Réponse IA
        Vue-->>Student: Afficher l'aide autorisée
    end
```

Le niveau effectif est calculé avant chaque interaction. La priorité recommandée est : configuration spécifique à l'étudiant, puis à l'évaluation, puis valeur par défaut de la classe.

## 10. Séquence : supervision en temps réel

```mermaid
sequenceDiagram
    actor Teacher as Enseignant
    actor Student as Étudiant
    participant TeacherVue as Interface enseignant
    participant StudentVue as Interface étudiant
    participant Laravel as API Laravel
    participant DB as Base de données
    participant Realtime as Canal temps réel

    Teacher->>TeacherVue: Ouvre le tableau de supervision
    TeacherVue->>Laravel: GET /api/classrooms/{id}/supervision
    Laravel->>DB: Charger étudiants et état courant
    Laravel-->>TeacherVue: Liste des étudiants et événements récents
    TeacherVue->>Realtime: S'abonner au canal de classe

    loop Pendant l'évaluation
        Student->>StudentVue: Répond, navigue ou reste inactif
        StudentVue->>StudentVue: Détecter focus, activité, collage ou inactivité
        StudentVue->>Laravel: POST /api/supervision/events
        Laravel->>DB: Enregistrer l'événement
        Laravel->>Laravel: Calculer score d'engagement

        alt Événement suspect
            Laravel->>Realtime: Diffuser alerte
            Realtime-->>TeacherVue: Alerte de supervision
            TeacherVue-->>Teacher: Afficher notification
        else Activité normale
            Laravel->>Realtime: Diffuser mise à jour de statut
            Realtime-->>TeacherVue: Statut étudiant mis à jour
        end
    end
```

La supervision repose sur des événements collectés côté étudiant et affichés côté enseignant. Les alertes doivent être interprétées comme des indicateurs pédagogiques, pas comme des décisions automatiques.
