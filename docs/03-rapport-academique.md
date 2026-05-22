# Rapport académique du projet Eduverse

## 1. Introduction

### 1.1 Présentation du sujet

Eduverse est une application web intelligente dédiée à l'enseignement de la programmation. Elle vise à accompagner les étudiants dans l'apprentissage des langages de programmation, des concepts algorithmiques et des pratiques de développement logiciel à travers un environnement numérique complet.

La plateforme propose une expérience qui combine plusieurs dimensions :

- la gestion des classes et des étudiants ;
- l'importation de supports pédagogiques ;
- la transformation automatique de documents en notes structurées ;
- la génération d'exercices et d'évaluations ;
- la correction automatique avec feedback ;
- l'assistance par intelligence artificielle ;
- la supervision pédagogique pendant les évaluations.

Le projet repose sur une architecture moderne composée d'un backend Laravel, d'une interface Vue.js, d'un microservice Python pour les fonctionnalités IA et d'un modèle local exécuté avec Ollama. L'ensemble est prévu pour fonctionner avec Docker afin de simplifier l'installation, l'exécution et le déploiement.

Dans le contexte de la formation en informatique, Eduverse répond à un besoin important : proposer une plateforme spécialisée dans l'apprentissage du code, capable d'aider les étudiants tout en laissant aux enseignants le contrôle de l'expérience pédagogique.

### 1.2 Problématique

L'apprentissage de la programmation présente plusieurs difficultés. Les étudiants doivent comprendre des notions abstraites, apprendre une syntaxe parfois complexe, pratiquer régulièrement et recevoir un retour rapide sur leurs erreurs. Dans un cadre classique, l'enseignant doit souvent préparer manuellement les supports, créer les exercices, corriger les travaux et suivre la progression de chaque étudiant.

Cette situation pose plusieurs problèmes :

- les supports pédagogiques sont souvent dispersés entre fichiers PDF, présentations, plateformes de cours et dépôts de code ;
- les étudiants ne reçoivent pas toujours un feedback immédiat lorsqu'ils se trompent ;
- la création d'exercices adaptés au niveau des étudiants demande beaucoup de temps ;
- l'utilisation non encadrée de l'IA peut réduire l'effort d'apprentissage ;
- les enseignants disposent de peu d'outils pour superviser l'activité pendant les évaluations ;
- les plateformes généralistes ne sont pas toujours adaptées à la pratique réelle de la programmation.

La problématique centrale peut donc être formulée ainsi :

Comment concevoir une plateforme web intelligente permettant d'améliorer l'apprentissage de la programmation, d'automatiser certaines tâches pédagogiques et de contrôler l'usage de l'intelligence artificielle sans retirer à l'enseignant son rôle de supervision et de décision ?

### 1.3 Objectifs du projet

Le projet Eduverse poursuit plusieurs objectifs.

| Objectif | Description |
| --- | --- |
| Objectif pédagogique | Aider les étudiants à comprendre les notions de programmation à travers des notes structurées, des exemples, des exercices et du feedback. |
| Objectif fonctionnel | Proposer une plateforme complète intégrant gestion de classes, contenus, évaluations, correction et supervision. |
| Objectif technique | Concevoir une architecture MVC moderne avec Laravel pour le backend, Vue.js pour la vue, Python pour l'IA et Docker pour l'environnement. |
| Objectif IA | Utiliser un modèle local via Ollama pour transformer les contenus, générer des exercices et assister les étudiants. |
| Objectif de contrôle | Permettre à l'enseignant de configurer précisément le niveau d'assistance IA autorisé. |
| Objectif qualité | Préparer une documentation claire, des diagrammes UML et une base technique compatible avec CI/CD. |

### 1.4 Importance

Eduverse présente un intérêt pédagogique, technique et organisationnel.

Sur le plan pédagogique, la plateforme permet d'offrir un accompagnement plus personnalisé aux étudiants. Les contenus peuvent être reformulés, structurés et enrichis automatiquement. Les évaluations peuvent être générées plus rapidement, et les étudiants peuvent recevoir un retour détaillé après leurs soumissions.

Sur le plan technique, le projet permet de mettre en pratique des technologies utilisées dans des architectures professionnelles : Laravel, Vue.js, Python, Docker, base de données relationnelle, files d'attente, services IA et GitHub Actions.

Sur le plan organisationnel, la plateforme aide l'enseignant à suivre les activités, gérer les classes, analyser les résultats et superviser les évaluations. Elle ne remplace pas l'enseignant, mais lui fournit un outil plus efficace pour piloter l'apprentissage.

## 2. Étude de l'existant

### 2.1 Analyse des solutions existantes

Plusieurs types de solutions existent déjà dans le domaine de l'apprentissage en ligne et de la programmation.

#### 2.1.1 Moodle

Moodle est une plateforme de gestion de l'apprentissage très utilisée dans les établissements scolaires et universitaires. Elle permet de créer des cours, déposer des fichiers, gérer des devoirs, créer des quiz et suivre les notes.

Ses points forts sont :

- la gestion complète des cours ;
- la gestion des utilisateurs et des rôles ;
- les activités pédagogiques variées ;
- la possibilité d'ajouter des plugins ;
- l'adoption large dans le monde académique.

Cependant, Moodle reste généraliste. Il n'est pas centré sur la programmation et ne propose pas nativement une transformation IA des supports en notes techniques ni une assistance IA contrôlée selon des niveaux pédagogiques.

#### 2.1.2 Google Classroom

Google Classroom facilite la distribution des devoirs, la communication avec les étudiants et la remise des travaux. Il est simple à utiliser et bien intégré aux outils Google.

Ses points forts sont :

- une interface accessible ;
- une bonne intégration avec Google Drive ;
- une gestion simple des devoirs ;
- une adoption facile par les enseignants.

Ses limites sont liées à son orientation généraliste. Google Classroom ne propose pas de système avancé pour générer des exercices de programmation, corriger automatiquement du code ou superviser l'intégrité académique pendant les évaluations.

#### 2.1.3 Codecademy, LeetCode et HackerRank

Ces plateformes sont spécialisées dans l'apprentissage ou la pratique du code. Elles proposent des exercices, des éditeurs de code et parfois une correction automatique.

Leurs points forts sont :

- la pratique directe de la programmation ;
- des exercices nombreux ;
- des retours rapides sur les solutions ;
- des environnements orientés développeurs.

Cependant, ces plateformes ne sont pas toujours adaptées à un enseignant qui souhaite créer sa propre classe, importer ses propres supports, configurer une assistance IA pédagogique et superviser les étudiants dans un contexte académique.

#### 2.1.4 ChatGPT et assistants IA généralistes

Les assistants IA peuvent expliquer des concepts, générer du code et corriger des erreurs. Ils sont devenus des outils très puissants pour apprendre la programmation.

Leurs points forts sont :

- la capacité à expliquer des concepts complexes ;
- la génération rapide d'exemples ;
- l'aide au débogage ;
- l'interaction en langage naturel.

Leur limite principale dans un cadre scolaire est le manque de contrôle pédagogique. Un étudiant peut obtenir une solution complète sans comprendre le raisonnement. L'enseignant ne peut pas facilement définir un niveau d'aide, tracer l'utilisation ou limiter les réponses pendant une évaluation.

### 2.2 Limites des solutions étudiées

Les solutions existantes présentent plusieurs limites lorsqu'on les compare aux besoins du projet Eduverse.

| Limite | Description |
| --- | --- |
| Manque de spécialisation | Les LMS classiques sont généralistes et peu adaptés à la programmation pratique. |
| IA non contrôlée | Les assistants IA externes ne permettent pas à l'enseignant de définir précisément les niveaux d'aide. |
| Faible intégration | Les supports, exercices, notes et discussions sont souvent dispersés entre plusieurs outils. |
| Supervision limitée | Peu de plateformes offrent une supervision pédagogique en temps réel pendant les évaluations. |
| Feedback incomplet | Les corrections automatiques ne fournissent pas toujours des explications utiles à l'apprentissage. |
| Dépendance externe | Les solutions cloud dépendent fortement de fournisseurs externes et de leurs règles d'utilisation. |

### 2.3 Valeur ajoutée de la solution proposée

Eduverse se distingue par une approche intégrée et contrôlée.

Sa valeur ajoutée repose sur plusieurs éléments :

- une plateforme pensée spécifiquement pour l'enseignement de la programmation ;
- un traitement IA local avec Ollama, permettant plus de maîtrise technique ;
- un microservice Python séparé pour isoler les fonctionnalités IA ;
- une génération automatique de notes, exercices et feedback ;
- des niveaux d'assistance IA configurables par l'enseignant ;
- une supervision en temps réel pendant les évaluations ;
- une architecture conteneurisée avec Docker ;
- une documentation technique claire avec diagrammes UML ;
- une préparation à l'intégration continue avec GitHub Actions.

La solution proposée cherche donc à combiner les avantages d'un LMS, d'une plateforme de pratique du code et d'un assistant IA, tout en ajoutant une couche de contrôle pédagogique.

## 3. Méthodologie de réalisation

### 3.1 Présentation des membres de l'équipe et de leurs rôles

Le projet est réalisé par deux membres :

| Membre | Rôle principal | Responsabilités |
| --- | --- | --- |
| Hamza Benismail | Backend, intégration IA et coordination documentaire | Conception de l'architecture Laravel, modèles, contrôleurs, services métier, communication avec le service Python IA, structure Docker, documentation technique. |
| Ahmed Boutouil | Frontend, UI/UX, tests et support déploiement | Conception des interfaces Vue.js, tableaux de bord, composants, expérience utilisateur, tests frontend, intégration avec l'API et participation à la configuration CI/CD. |

La taille réduite de l'équipe impose une organisation claire. Chaque membre possède un périmètre principal, mais les décisions d'architecture, la validation des fonctionnalités et la documentation doivent être partagées afin de maintenir une vision commune du projet.

### 3.2 Méthodologie de gestion du projet

La méthodologie retenue est Agile, avec une organisation proche de Scrum. Le projet sera découpé en itérations courtes, chacune produisant un résultat vérifiable.

#### 3.2.1 Principes adoptés

Les principes Agile appliqués au projet sont :

- découper le travail en fonctionnalités courtes et testables ;
- prioriser les modules les plus importants pour le MVP ;
- valider régulièrement les choix techniques ;
- documenter progressivement les décisions ;
- intégrer et tester le code fréquemment ;
- ajuster le périmètre selon l'avancement réel.

#### 3.2.2 Backlog initial

| Priorité | Élément du backlog | Description |
| --- | --- | --- |
| Haute | Authentification | Inscription, connexion, rôles et accès sécurisés. |
| Haute | Gestion des classes | Création de classes, codes d'invitation et inscriptions. |
| Haute | Upload de contenu | Dépôt et validation des fichiers pédagogiques. |
| Haute | Transformation IA | Communication Laravel vers Python puis Ollama. |
| Haute | Évaluations | Génération, publication, passage et correction. |
| Moyenne | Supervision | Suivi des étudiants pendant les évaluations. |
| Moyenne | Niveaux IA | Configuration du niveau d'aide par contexte. |
| Moyenne | Notifications | Alertes pour étudiants et enseignants. |
| Basse | Statistiques avancées | Rapports détaillés et visualisations avancées. |

#### 3.2.3 Organisation des sprints

Chaque sprint doit inclure :

- une planification des tâches ;
- une phase de développement ;
- une phase de test ;
- une revue des résultats ;
- une mise à jour de la documentation si nécessaire.

Les outils recommandés sont GitHub Issues pour le suivi des tâches, GitHub Projects pour le tableau de progression et GitHub Actions pour les vérifications automatiques.

### 3.3 Planning de réalisation

Le planning suivant propose une progression réaliste pour une première version complète.

| Période | Objectifs | Livrables |
| --- | --- | --- |
| Semaine 1 | Initialisation du projet, dépôt GitHub, Docker Compose, structure Laravel et Vue.js | Dépôt configuré, services Docker démarrables, architecture initiale. |
| Semaine 2 | Base de données, migrations, modèles principaux et authentification | Tables utilisateurs, rôles, inscription, connexion. |
| Semaine 3 | Gestion des classes et inscriptions | Création de classe, code d'invitation, liste des étudiants. |
| Semaine 4 | Upload de fichiers et extraction de texte | Validation fichiers, stockage, métadonnées, extraction initiale. |
| Semaine 5 | Microservice Python IA et intégration Ollama | Endpoints IA, communication Laravel vers Python, premier appel Ollama. |
| Semaine 6 | Transformation de contenu en notes techniques | Génération de notes structurées, sauvegarde et affichage. |
| Semaine 7 | Génération d'évaluations | Création de quiz et questions depuis un contenu. |
| Semaine 8 | Passage d'évaluation et correction automatique | Interface étudiant, soumission, score et feedback. |
| Semaine 9 | Niveaux d'assistance IA | Configuration par classe et application pendant le chat IA. |
| Semaine 10 | Supervision pédagogique | Journalisation d'activité, alertes, tableau enseignant. |
| Semaine 11 | Tests, CI/CD et amélioration UX | Tests Laravel/Vue, GitHub Actions, correction des bugs. |
| Semaine 12 | Stabilisation et préparation de présentation | Documentation finalisée, scénarios de démonstration, rapport. |

## 4. Analyse et conception

### 4.1 Présentation des acteurs du système et de leurs rôles

Le système Eduverse contient trois acteurs principaux.

#### 4.1.1 Étudiant

L'étudiant est l'utilisateur apprenant. Ses principales actions sont :

- créer un compte et se connecter ;
- rejoindre une classe ;
- consulter les contenus publiés ;
- téléverser des supports personnels ;
- générer ou consulter des notes structurées ;
- passer des évaluations ;
- recevoir des notes et feedbacks ;
- utiliser l'assistant IA si le niveau d'aide l'autorise.

#### 4.1.2 Enseignant

L'enseignant est responsable du cadre pédagogique. Ses actions principales sont :

- créer et gérer des classes ;
- inviter des étudiants ;
- déposer ou publier des supports ;
- générer des évaluations ;
- configurer les niveaux d'assistance IA ;
- superviser les étudiants pendant les évaluations ;
- consulter les résultats ;
- modifier une note automatique si nécessaire.

#### 4.1.3 Administrateur

L'administrateur gère l'application au niveau global. Ses responsabilités sont :

- gérer les comptes utilisateurs ;
- activer ou désactiver des comptes ;
- consulter les statistiques générales ;
- configurer certains paramètres de plateforme ;
- vérifier le bon fonctionnement du système.

### 4.2 Architecture conceptuelle

Eduverse suit une architecture modulaire.

```mermaid
flowchart TB
    User[Utilisateur] --> Frontend[Vue.js Frontend]
    Frontend --> API[API Laravel]
    API --> DB[(Base de données)]
    API --> Redis[(Redis)]
    API --> Storage[(Stockage fichiers)]
    API --> Python[Service Python IA]
    Python --> Ollama[Ollama]
    Ollama --> Model[Modèle IA local]
```

Cette architecture sépare clairement l'interface, la logique métier, le stockage et l'intelligence artificielle. Vue.js est responsable de l'expérience utilisateur, Laravel centralise les règles métier et la sécurité, Python gère les prompts et appels IA, tandis qu'Ollama exécute le modèle local.

### 4.3 Diagrammes UML

Les diagrammes UML complets du projet sont fournis dans le document `docs/02-diagrammes-uml.md`.

Les diagrammes avancés inclus sont :

| Diagramme | Objectif |
| --- | --- |
| Diagramme de classes avancé | Présenter les classes principales, leurs responsabilités et leurs relations. |
| Diagramme entité-relation avancé | Décrire la structure de la base de données et les relations entre tables. |
| Diagramme de cas d'utilisation | Décrire les interactions entre étudiants, enseignants, administrateurs et le système. |
| Diagramme de séquence pour la transformation IA | Montrer le flux de téléversement, extraction, appel Python/Ollama et sauvegarde. |
| Diagramme de séquence pour les évaluations | Montrer la génération, la soumission et la correction automatique. |
| Diagramme de séquence pour l'assistance IA | Montrer l'application du niveau d'assistance avant chaque réponse IA. |
| Diagramme de séquence pour la supervision | Montrer la collecte et la diffusion des événements en temps réel. |

### 4.4 Modèle de données principal

Le modèle de données repose sur les entités suivantes :

| Entité | Description |
| --- | --- |
| User | Représente un étudiant, enseignant ou administrateur. |
| Classroom | Représente une classe gérée par un enseignant. |
| UploadedFile | Représente un fichier importé par un utilisateur. |
| LearningContent | Représente un contenu transformé ou publié. |
| Assessment | Représente une évaluation générée ou créée par un enseignant. |
| Question | Représente une question appartenant à une évaluation. |
| Submission | Représente les réponses et résultats d'un étudiant. |
| AIConfiguration | Représente le niveau d'assistance IA selon le contexte. |
| AIInteraction | Représente une interaction entre un étudiant et l'assistant IA. |
| SupervisionLog | Représente un événement collecté pendant une évaluation. |
| Notification | Représente une notification envoyée à un utilisateur. |

### 4.5 Règles métier importantes

| Règle | Description |
| --- | --- |
| RB-01 | Un étudiant ne peut accéder qu'aux classes auxquelles il est inscrit. |
| RB-02 | Un enseignant ne peut gérer que ses propres classes. |
| RB-03 | Une évaluation ne peut être passée que si elle est publiée. |
| RB-04 | Une soumission tardive doit être refusée ou marquée selon la politique de l'évaluation. |
| RB-05 | L'assistance IA doit toujours respecter le niveau effectif défini par l'enseignant. |
| RB-06 | Les alertes de supervision doivent être considérées comme des indicateurs, non comme des preuves automatiques. |
| RB-07 | Les contenus générés par IA peuvent être relus et modifiés avant publication. |

## 5. Technologies utilisées

### 5.1 Langages de programmation

| Langage | Utilisation |
| --- | --- |
| PHP | Développement du backend Laravel. |
| JavaScript | Développement de l'interface Vue.js. |
| Python | Développement du microservice IA. |
| SQL | Création et interrogation de la base de données relationnelle. |
| YAML | Configuration Docker Compose et GitHub Actions. |
| Markdown | Documentation du projet et diagrammes Mermaid. |

### 5.2 Frameworks et bibliothèques

| Technologie | Rôle |
| --- | --- |
| Laravel | Framework backend MVC, API, modèles, contrôleurs, validation, sécurité. |
| Vue.js | Framework frontend pour construire une interface réactive et modulaire. |
| FastAPI ou Flask | Framework possible pour exposer le service Python IA. |
| Ollama | Exécution locale du modèle IA. |
| Laravel Sanctum | Authentification API pour application SPA. |
| Laravel Queues | Exécution asynchrone des traitements longs. |
| Redis | Cache, sessions, queues et éventuelle diffusion temps réel. |
| Mermaid | Création de diagrammes UML dans les fichiers Markdown. |

### 5.3 Base de données

Le système utilisera une base de données relationnelle. Les choix recommandés sont MySQL ou PostgreSQL.

La base de données stockera :

- les utilisateurs et rôles ;
- les classes et inscriptions ;
- les fichiers téléversés ;
- les contenus générés ;
- les évaluations et questions ;
- les soumissions et résultats ;
- les configurations IA ;
- les interactions IA ;
- les journaux de supervision ;
- les notifications.

### 5.4 Outils de développement

| Outil | Utilisation |
| --- | --- |
| Docker | Conteneurisation de l'environnement. |
| Docker Compose | Orchestration des services locaux. |
| Git | Gestion de versions. |
| GitHub | Hébergement du dépôt, issues, pull requests et collaboration. |
| GitHub Actions | Intégration continue et déploiement continu. |
| Composer | Gestion des dépendances PHP. |
| npm | Gestion des dépendances frontend. |

### 5.5 Architecture Docker prévue

Les services prévus dans Docker Compose sont :

| Service | Description |
| --- | --- |
| `frontend` | Application Vue.js. |
| `backend` | API Laravel. |
| `ai-service` | Microservice Python. |
| `ollama` | Serveur de modèle IA local. |
| `database` | Base de données relationnelle. |
| `redis` | Cache et files d'attente. |
| `nginx` | Proxy et serveur web en production ou préproduction. |

### 5.6 CI/CD

Le pipeline GitHub Actions prévu doit vérifier automatiquement :

- l'installation des dépendances ;
- le lint du backend ;
- le lint du frontend ;
- les tests Laravel ;
- les tests Vue.js ;
- la construction du frontend ;
- la construction des images Docker ;
- la préparation du déploiement.

## 6. Réalisation

### 6.1 Présentation des principales fonctionnalités

Cette section présente les fonctionnalités principales prévues pour la réalisation de la plateforme Eduverse.

### 6.2 Authentification et gestion des rôles

La première fonctionnalité essentielle est l'authentification. Chaque utilisateur doit pouvoir créer un compte, se connecter et accéder à une interface adaptée à son rôle.

Les rôles principaux sont :

- étudiant ;
- enseignant ;
- administrateur.

Laravel assurera la sécurité de l'authentification, la gestion des sessions ou tokens, la validation des formulaires et la protection des routes. Vue.js affichera des pages différentes selon le rôle connecté.

### 6.3 Gestion des classes

L'enseignant pourra créer une classe et générer un code d'invitation. Les étudiants utiliseront ce code pour rejoindre la classe.

Cette fonctionnalité permettra :

- d'organiser les étudiants par groupe ;
- d'associer des supports à une classe ;
- de publier des évaluations pour un groupe précis ;
- de configurer un niveau IA par défaut pour la classe ;
- de suivre les activités d'un ensemble d'étudiants.

### 6.4 Téléversement et transformation de supports

Les utilisateurs pourront téléverser des fichiers pédagogiques. Le backend Laravel vérifiera le type et la taille du fichier, puis stockera les métadonnées dans la base de données.

Le contenu sera ensuite extrait et envoyé au service Python IA. Ce service préparera un prompt pédagogique et appellera Ollama pour générer des notes structurées.

Les notes générées pourront contenir :

- un titre ;
- des sections organisées ;
- des explications ;
- des exemples ;
- des blocs de code ;
- des résumés ;
- des points importants à retenir.

### 6.5 Génération d'évaluations

L'enseignant pourra générer une évaluation à partir d'un contenu existant. Il pourra définir :

- le type d'évaluation ;
- le niveau de difficulté ;
- le nombre de questions ;
- la durée ;
- les thèmes ciblés.

Le service IA proposera ensuite des questions structurées. Laravel vérifiera le format des questions avant de les enregistrer. L'évaluation restera en brouillon jusqu'à sa publication par l'enseignant.

### 6.6 Passage et correction des évaluations

L'étudiant pourra passer une évaluation depuis son tableau de bord. L'interface affichera les questions, le temps restant et les règles associées.

Lors de la soumission, le système corrigera automatiquement les réponses simples. Pour les réponses plus complexes, le service IA pourra aider à produire un feedback. Les résultats seront enregistrés dans la base de données.

L'enseignant pourra consulter les résultats et modifier une note si la correction automatique n'est pas satisfaisante.

### 6.7 Assistance IA contrôlée

L'assistance IA sera disponible sous forme de chat pédagogique. Son comportement dépendra du niveau configuré par l'enseignant.

Les niveaux prévus sont :

| Niveau | Comportement |
| --- | --- |
| 0 % | IA désactivée. |
| 25 % | Indices uniquement. |
| 50 % | Explications et pseudocode. |
| 75 % | Aide avancée avec parties à compléter. |
| 100 % | Assistance complète autorisée. |

Chaque interaction sera journalisée afin de permettre un suivi pédagogique et une meilleure transparence.

### 6.8 Supervision des évaluations

Pendant une évaluation, la plateforme pourra collecter certains événements :

- perte de focus ;
- changement d'onglet ;
- inactivité ;
- collage important de texte ;
- progression dans l'évaluation ;
- interaction avec l'assistant IA.

Ces événements seront affichés à l'enseignant sous forme d'indicateurs et d'alertes. Ils serviront à mieux comprendre le déroulement d'une évaluation, mais ne devront pas produire automatiquement une sanction.

### 6.9 Tableaux de bord

L'application proposera plusieurs tableaux de bord.

| Tableau de bord | Contenu principal |
| --- | --- |
| Étudiant | Classes, contenus, évaluations, résultats, assistant IA. |
| Enseignant | Classes, étudiants, contenus, évaluations, supervision, niveaux IA. |
| Administrateur | Utilisateurs, statistiques, configuration globale. |

Chaque tableau de bord devra être clair, responsive et adapté aux tâches principales de l'utilisateur.

### 6.10 Notifications

Le système de notifications permettra d'informer les utilisateurs des événements importants :

- nouvelle évaluation publiée ;
- résultat disponible ;
- alerte de supervision ;
- nouveau contenu publié ;
- modification d'un niveau d'assistance IA.

Les notifications auront un statut lu ou non lu et seront accessibles depuis l'interface.

### 6.11 Tests et validation

La validation du projet doit couvrir :

- les tests unitaires des services Laravel ;
- les tests des endpoints API ;
- les tests des composants Vue.js ;
- les tests d'intégration entre Laravel et le service Python ;
- les tests manuels des parcours principaux ;
- la vérification du pipeline GitHub Actions.

Les scénarios prioritaires sont :

| Scénario | Résultat attendu |
| --- | --- |
| Un étudiant rejoint une classe | L'inscription est enregistrée et la classe apparaît dans son tableau de bord. |
| Un fichier est téléversé | Le fichier est validé, stocké et prêt pour transformation. |
| Un contenu est transformé | Des notes structurées sont générées et sauvegardées. |
| Une évaluation est générée | Les questions sont créées en brouillon et modifiables par l'enseignant. |
| Une évaluation est soumise | Le score et le feedback sont enregistrés. |
| Le niveau IA est à 0 % | L'étudiant ne reçoit aucune réponse IA. |
| Un changement d'onglet est détecté | Un événement de supervision est enregistré. |

### 6.12 Documentation livrée

La documentation du projet est organisée en trois fichiers principaux :

| Document | Rôle |
| --- | --- |
| `docs/01-documentation-projet.md` | Spécification générale, exigences fonctionnelles et non fonctionnelles, architecture et contraintes. |
| `docs/02-diagrammes-uml.md` | Diagrammes UML avancés et simplifiés en Mermaid. |
| `docs/03-rapport-academique.md` | Rapport académique structuré selon le plan demandé. |
