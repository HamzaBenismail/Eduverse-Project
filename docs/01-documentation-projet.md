# Documentation du projet Eduverse

## 1. Présentation générale

Eduverse est une plateforme web intelligente destinée à l'enseignement de la programmation. Elle réunit dans un même environnement les supports de cours, la pratique du code, les évaluations, le suivi pédagogique et l'assistance par intelligence artificielle.

L'objectif principal du projet est de faciliter l'apprentissage de la programmation en transformant des supports pédagogiques classiques en ressources interactives, structurées et exploitables. Un enseignant peut déposer des cours, des fichiers PDF, des diapositives, de la documentation ou du code source. Le système analyse ensuite ces ressources, les transforme en notes techniques, génère des évaluations et propose un accompagnement adapté aux étudiants.

La plateforme donne également un rôle central à l'enseignant. L'intelligence artificielle n'agit pas comme un remplacement du professeur, mais comme un outil contrôlé par lui. L'enseignant peut configurer le niveau d'assistance autorisé, superviser les activités des étudiants, valider les contenus générés et garder la maîtrise de l'expérience pédagogique.

## 2. Objectifs du système

Les objectifs d'Eduverse sont les suivants :

| Objectif | Description |
| --- | --- |
| Centraliser l'apprentissage | Regrouper les supports pédagogiques, les exercices, les évaluations, les résultats et l'assistance dans une seule application. |
| Automatiser la transformation de contenu | Convertir automatiquement des fichiers de cours ou de code en notes structurées, lisibles et pédagogiques. |
| Faciliter la création d'évaluations | Générer des quiz, exercices de programmation et tests pratiques à partir du contenu étudié. |
| Améliorer le suivi des étudiants | Fournir à l'enseignant des outils de supervision, de suivi d'engagement et d'analyse des résultats. |
| Encadrer l'utilisation de l'IA | Permettre à l'enseignant de limiter ou d'autoriser l'assistance IA selon le contexte pédagogique. |
| Assurer une architecture maintenable | Mettre en place une solution basée sur Laravel, Vue.js, Python, Ollama, Docker et GitHub Actions. |

## 3. Périmètre fonctionnel

Le périmètre du projet couvre les modules principaux suivants.

| Module | Description |
| --- | --- |
| Authentification et gestion des utilisateurs | Inscription, connexion, rôles, profils, droits d'accès et gestion des comptes. |
| Gestion des classes | Création de classes, invitations, inscription des étudiants, gestion des membres et rattachement des contenus. |
| Ingestion de contenu | Téléversement de fichiers pédagogiques : PDF, documents texte, présentations, fichiers de code source et notes courtes. |
| Transformation IA | Extraction de contenu, structuration en notes techniques, enrichissement pédagogique et génération de leçons. |
| Évaluations | Génération, publication, passage, correction automatique et consultation des résultats. |
| Assistance IA contrôlée | Chat IA pédagogique avec niveaux d'aide configurables par enseignant. |
| Supervision | Suivi en temps réel des activités des étudiants pendant les évaluations. |
| Notifications | Alertes pour les évaluations, notes publiées, comportements suspects et annonces de classe. |
| Tableaux de bord | Interfaces dédiées pour étudiants, enseignants et administrateurs. |

## 4. Acteurs du système

### 4.1 Étudiant

L'étudiant utilise Eduverse pour apprendre, s'entraîner et suivre sa progression. Il peut rejoindre une classe, consulter les supports, téléverser des fichiers, générer des notes, passer des évaluations, recevoir un feedback détaillé et interagir avec l'assistant IA lorsque celui-ci est autorisé.

### 4.2 Enseignant

L'enseignant gère l'environnement pédagogique. Il crée les classes, publie les contenus, génère des évaluations, configure les niveaux d'assistance IA, supervise les étudiants pendant les tests, consulte les résultats et peut corriger ou ajuster les notes.

### 4.3 Administrateur

L'administrateur assure la gestion globale de la plateforme. Il peut gérer les comptes utilisateurs, surveiller les statistiques du système, configurer certains paramètres techniques et s'assurer que les règles de sécurité sont respectées.

## 5. Architecture globale

Eduverse suit une architecture web modulaire reposant sur une séparation claire entre interface, logique métier, données et intelligence artificielle.

### 5.1 Organisation MVC

Le projet adopte une approche MVC adaptée à une architecture moderne distribuée :

| Couche | Technologie | Responsabilité |
| --- | --- | --- |
| Vue | Vue.js | Interface utilisateur, composants visuels, formulaires, tableaux de bord et interaction côté client. |
| Contrôleur | Laravel | Réception des requêtes HTTP, validation, orchestration des services, réponses API et contrôle d'accès. |
| Modèle | Laravel Eloquent | Entités métier, relations, accès à la base de données et règles de persistance. |
| Service IA | Python + Ollama | Traitement IA, génération de contenu, assistance, notation et communication avec le modèle local. |
| Base de données | MySQL ou PostgreSQL | Stockage relationnel des utilisateurs, classes, contenus, évaluations, résultats et journaux. |

### 5.2 Architecture logique

```text
Utilisateur
    |
    v
Vue.js Frontend
    |
    v
API Laravel
    |
    +--> Base de données relationnelle
    |
    +--> Redis / files d'attente
    |
    +--> Service Python IA
             |
             v
          Ollama
             |
             v
       Modèle IA local
```

### 5.3 Services Docker

Le projet sera exécuté avec Docker afin de garantir un environnement reproductible pour tous les membres de l'équipe.

| Service Docker | Rôle |
| --- | --- |
| `frontend` | Application Vue.js servie en mode développement ou buildée pour production. |
| `backend` | API Laravel, contrôleurs, modèles, services métier et routes. |
| `ai-service` | Microservice Python exposant des endpoints internes pour les fonctionnalités IA. |
| `ollama` | Serveur local Ollama hébergeant le modèle IA téléchargé. |
| `database` | Base de données MySQL ou PostgreSQL. |
| `redis` | Cache, sessions, files d'attente et communication temps réel selon les besoins. |
| `nginx` | Reverse proxy possible pour exposer le frontend et le backend en production. |

### 5.4 Architecture IA officielle

L'architecture IA officielle est basée sur Ollama en local.

Le flux prévu est le suivant :

1. L'utilisateur déclenche une action IA depuis l'interface Vue.js.
2. Vue.js envoie une requête à l'API Laravel.
3. Laravel vérifie les droits, le contexte et le niveau d'assistance autorisé.
4. Laravel transmet la demande au microservice Python.
5. Python construit le prompt, appelle Ollama et récupère la réponse du modèle local.
6. Python renvoie une réponse structurée à Laravel.
7. Laravel enregistre les traces nécessaires et renvoie le résultat à Vue.js.

Cette approche permet de garder les traitements IA isolés du backend principal, de faciliter les tests et de remplacer le modèle IA sans modifier toute l'application.

Google Gemini n'est pas le choix principal de l'implémentation. Il peut seulement être mentionné comme fournisseur externe potentiel dans une évolution future, si le projet ajoute une couche multi-fournisseurs.

## 6. Exigences fonctionnelles

### 6.1 Authentification et utilisateurs

| ID | Exigence |
| --- | --- |
| FR-AUTH-01 | Le système doit permettre à un utilisateur de créer un compte avec nom complet, adresse email, mot de passe et rôle. |
| FR-AUTH-02 | Le système doit permettre la connexion et la déconnexion sécurisées des utilisateurs. |
| FR-AUTH-03 | Le système doit distinguer au minimum les rôles étudiant, enseignant et administrateur. |
| FR-AUTH-04 | Le système doit appliquer un contrôle d'accès basé sur les rôles pour protéger les routes et les ressources. |
| FR-AUTH-05 | Le système doit permettre à chaque utilisateur de consulter et modifier son profil. |
| FR-AUTH-06 | Le système doit permettre la désactivation d'un compte par un administrateur. |
| FR-AUTH-07 | Le système doit prévoir une procédure de réinitialisation de mot de passe par email dans la version complète. |

### 6.2 Gestion des classes

| ID | Exigence |
| --- | --- |
| FR-CLS-01 | Le système doit permettre à un enseignant de créer une classe. |
| FR-CLS-02 | Le système doit générer un code d'invitation unique pour chaque classe. |
| FR-CLS-03 | Le système doit permettre à un étudiant de rejoindre une classe avec un code valide. |
| FR-CLS-04 | Le système doit permettre à l'enseignant de consulter la liste des étudiants inscrits. |
| FR-CLS-05 | Le système doit permettre à l'enseignant de retirer un étudiant d'une classe. |
| FR-CLS-06 | Le système doit permettre d'associer des contenus et évaluations à une classe. |
| FR-CLS-07 | Le système doit afficher l'état d'activité des étudiants dans une classe lorsque la supervision est active. |

### 6.3 Ingestion et gestion de contenu

| ID | Exigence |
| --- | --- |
| FR-CNT-01 | Le système doit permettre le téléversement de fichiers pédagogiques. |
| FR-CNT-02 | Le système doit accepter les formats PDF, DOCX, PPTX, TXT et fichiers de code source courants comme `.py`, `.java`, `.js`, `.c`, `.cpp`, `.php`. |
| FR-CNT-03 | Le système doit valider le type, la taille et l'intégrité des fichiers avant traitement. |
| FR-CNT-04 | Le système doit stocker les fichiers dans un emplacement sécurisé non public. |
| FR-CNT-05 | Le système doit extraire le texte exploitable des fichiers téléversés. |
| FR-CNT-06 | Le système doit conserver les métadonnées de chaque fichier : propriétaire, nom original, taille, type, date et statut. |
| FR-CNT-07 | Le système doit permettre à un utilisateur de consulter l'historique de ses contenus transformés. |
| FR-CNT-08 | Le système doit permettre le téléchargement des notes générées lorsque l'utilisateur y est autorisé. |

### 6.4 Transformation IA des contenus

| ID | Exigence |
| --- | --- |
| FR-AIT-01 | Le système doit transformer le contenu extrait en notes techniques structurées. |
| FR-AIT-02 | Les notes générées doivent contenir des titres, sous-titres, explications, exemples et blocs de code lorsque le contenu s'y prête. |
| FR-AIT-03 | Le système doit permettre de convertir des notes courtes en leçons complètes. |
| FR-AIT-04 | Le système doit utiliser le service Python IA pour communiquer avec Ollama. |
| FR-AIT-05 | Le système doit enregistrer le statut du traitement : en attente, en cours, terminé ou échoué. |
| FR-AIT-06 | Le système doit permettre à l'enseignant de relire et modifier un contenu généré avant publication dans une classe. |
| FR-AIT-07 | Le système doit permettre de relancer une transformation avec un nouveau paramétrage pédagogique. |
| FR-AIT-08 | Le système doit journaliser les demandes IA importantes pour assurer la traçabilité. |

### 6.5 Évaluations et exercices

| ID | Exigence |
| --- | --- |
| FR-ASM-01 | Le système doit permettre à l'enseignant de générer une évaluation à partir d'un contenu de cours. |
| FR-ASM-02 | Le système doit prendre en charge les quiz à choix multiples. |
| FR-ASM-03 | Le système doit prendre en charge les questions courtes et les questions à compléter. |
| FR-ASM-04 | Le système doit prendre en charge les exercices de programmation. |
| FR-ASM-05 | Le système doit permettre de configurer le niveau de difficulté, le nombre de questions, la durée et les thèmes ciblés. |
| FR-ASM-06 | Le système doit permettre la publication d'une évaluation dans une classe. |
| FR-ASM-07 | Le système doit permettre à un étudiant de démarrer, compléter et soumettre une évaluation. |
| FR-ASM-08 | Le système doit soumettre automatiquement l'évaluation lorsque le temps est écoulé. |
| FR-ASM-09 | Le système doit afficher les résultats et le feedback selon les règles définies par l'enseignant. |

### 6.6 Correction automatique et feedback

| ID | Exigence |
| --- | --- |
| FR-GRD-01 | Le système doit corriger automatiquement les QCM. |
| FR-GRD-02 | Le système doit corriger automatiquement les réponses courtes lorsque cela est possible. |
| FR-GRD-03 | Le système doit évaluer les exercices de code à partir de tests, de résultats attendus ou d'une analyse IA selon le type d'exercice. |
| FR-GRD-04 | Le système doit produire un score global et un score par question. |
| FR-GRD-05 | Le système doit générer un feedback détaillé indiquant les erreurs, les concepts à revoir et les pistes d'amélioration. |
| FR-GRD-06 | Le système doit permettre à l'enseignant de corriger manuellement ou modifier une note automatique. |
| FR-GRD-07 | Le système doit conserver l'historique des soumissions d'un étudiant. |
| FR-GRD-08 | Le système doit permettre à l'enseignant de consulter des rapports de performance par classe et par évaluation. |

### 6.7 Assistance IA contrôlée

| ID | Exigence |
| --- | --- |
| FR-AIC-01 | Le système doit fournir un niveau d'assistance IA configurable entre 0 % et 100 %. |
| FR-AIC-02 | À 0 %, l'assistance IA doit être désactivée. |
| FR-AIC-03 | À 25 %, l'IA doit fournir uniquement des indices conceptuels sans réponse directe ni code complet. |
| FR-AIC-04 | À 50 %, l'IA doit fournir des explications, du pseudocode et des extraits partiels. |
| FR-AIC-05 | À 75 %, l'IA doit fournir un accompagnement avancé avec du code incomplet ou guidé. |
| FR-AIC-06 | À 100 %, l'IA peut fournir des explications complètes et des solutions détaillées si l'enseignant l'autorise. |
| FR-AIC-07 | Le niveau d'assistance doit pouvoir être défini par classe, par évaluation ou par étudiant. |
| FR-AIC-08 | Le système doit appliquer le niveau effectif en temps réel à chaque interaction IA. |
| FR-AIC-09 | Le système doit enregistrer les interactions IA avec l'utilisateur, le contexte, le niveau appliqué, le prompt et la réponse. |
| FR-AIC-10 | Le système doit permettre à l'enseignant de modifier un niveau d'assistance pendant une session active. |

### 6.8 Supervision pédagogique

| ID | Exigence |
| --- | --- |
| FR-SUP-01 | Le système doit permettre à l'enseignant de suivre les étudiants pendant une évaluation. |
| FR-SUP-02 | Le système doit détecter les changements d'onglet ou pertes de focus pendant une évaluation. |
| FR-SUP-03 | Le système doit détecter les périodes d'inactivité prolongée. |
| FR-SUP-04 | Le système doit détecter les grands collages de texte pouvant indiquer une aide externe non autorisée. |
| FR-SUP-05 | Le système doit enregistrer les événements de supervision dans un journal consultable. |
| FR-SUP-06 | Le système doit afficher des alertes à l'enseignant lorsqu'un comportement suspect est détecté. |
| FR-SUP-07 | Le système doit calculer un indicateur d'engagement à partir des événements collectés. |
| FR-SUP-08 | Le système doit fournir une chronologie d'activité par étudiant et par évaluation. |

### 6.9 Tableaux de bord

| ID | Exigence |
| --- | --- |
| FR-DSH-01 | Le tableau de bord étudiant doit afficher les classes, supports récents, évaluations à venir, notes et accès IA autorisé. |
| FR-DSH-02 | Le tableau de bord enseignant doit afficher les classes, contenus, évaluations, supervision, niveaux IA et rapports. |
| FR-DSH-03 | Le tableau de bord administrateur doit afficher les utilisateurs, statistiques globales et paramètres de la plateforme. |
| FR-DSH-04 | Les tableaux de bord doivent proposer des actions rapides adaptées au rôle connecté. |

### 6.10 Notifications

| ID | Exigence |
| --- | --- |
| FR-NOT-01 | Le système doit notifier les étudiants lorsqu'une nouvelle évaluation est publiée. |
| FR-NOT-02 | Le système doit notifier les étudiants lorsque des résultats sont disponibles. |
| FR-NOT-03 | Le système doit notifier les enseignants en cas de soumission, comportement suspect ou demande importante. |
| FR-NOT-04 | Le système doit gérer les statuts lu et non lu des notifications. |
| FR-NOT-05 | Le système doit prévoir un centre de notifications accessible depuis l'interface. |

## 7. Exigences non fonctionnelles

### 7.1 Performance

| ID | Exigence |
| --- | --- |
| NFR-PERF-01 | Les pages principales doivent se charger en moins de 2 secondes dans des conditions normales. |
| NFR-PERF-02 | Les opérations IA longues doivent être exécutées via des files d'attente afin de ne pas bloquer l'interface. |
| NFR-PERF-03 | Les événements de supervision doivent être visibles par l'enseignant avec une latence cible inférieure à 3 secondes. |
| NFR-PERF-04 | Le système doit pouvoir supporter au minimum 100 utilisateurs simultanés dans une première version stable. |
| NFR-PERF-05 | Les réponses IA répétitives doivent être mises en cache lorsque cela est pertinent. |

### 7.2 Sécurité

| ID | Exigence |
| --- | --- |
| NFR-SEC-01 | Les mots de passe doivent être hachés avec un algorithme robuste fourni par Laravel. |
| NFR-SEC-02 | Les échanges en production doivent utiliser HTTPS. |
| NFR-SEC-03 | Les fichiers téléversés doivent être validés par liste blanche de types et taille maximale. |
| NFR-SEC-04 | Les fichiers doivent être stockés hors du répertoire public et servis uniquement après autorisation. |
| NFR-SEC-05 | L'application doit être protégée contre les attaques XSS, CSRF, injection SQL et accès non autorisés. |
| NFR-SEC-06 | Les secrets, tokens et variables sensibles doivent être stockés dans des variables d'environnement. |
| NFR-SEC-07 | Le service Python IA ne doit pas être exposé publiquement sans protection. |
| NFR-SEC-08 | L'exécution de code étudiant, si elle est activée, doit être isolée dans un environnement contrôlé avec limites de temps, mémoire et réseau. |

### 7.3 Maintenabilité

| ID | Exigence |
| --- | --- |
| NFR-MNT-01 | Le backend Laravel doit respecter les conventions Laravel et les standards PSR. |
| NFR-MNT-02 | Le frontend Vue.js doit être organisé en composants réutilisables. |
| NFR-MNT-03 | Les interactions IA doivent passer par une couche de service dédiée. |
| NFR-MNT-04 | Les migrations doivent gérer toutes les évolutions de schéma de base de données. |
| NFR-MNT-05 | Le code doit être séparé en modules fonctionnels afin de limiter le couplage. |
| NFR-MNT-06 | Les documents techniques doivent être conservés en Markdown dans le dépôt Git. |

### 7.4 Fiabilité

| ID | Exigence |
| --- | --- |
| NFR-REL-01 | Le système doit gérer les erreurs IA sans interrompre toute l'application. |
| NFR-REL-02 | Les traitements échoués doivent pouvoir être relancés. |
| NFR-REL-03 | Les données importantes doivent être sauvegardées régulièrement. |
| NFR-REL-04 | Les jobs asynchrones doivent enregistrer leur état pour permettre le diagnostic. |
| NFR-REL-05 | Les utilisateurs doivent recevoir des messages clairs en cas d'échec de traitement. |

### 7.5 Utilisabilité

| ID | Exigence |
| --- | --- |
| NFR-UX-01 | L'interface doit être responsive pour ordinateur et tablette. |
| NFR-UX-02 | Les parcours fréquents doivent être accessibles rapidement depuis les tableaux de bord. |
| NFR-UX-03 | Les erreurs de formulaire doivent être compréhensibles et localisées en français. |
| NFR-UX-04 | Les notes techniques doivent afficher les blocs de code de manière lisible. |
| NFR-UX-05 | Les interfaces étudiant et enseignant doivent être clairement différenciées. |

### 7.6 Scalabilité

| ID | Exigence |
| --- | --- |
| NFR-SCA-01 | Les services Docker doivent pouvoir évoluer séparément lorsque la charge augmente. |
| NFR-SCA-02 | Les opérations IA doivent être isolées dans le microservice Python afin de réduire la charge du backend Laravel. |
| NFR-SCA-03 | Le stockage de fichiers doit utiliser une abstraction permettant de passer d'un stockage local à un stockage cloud. |
| NFR-SCA-04 | La base de données doit inclure des index adaptés aux recherches fréquentes. |
| NFR-SCA-05 | Redis doit pouvoir être utilisé pour le cache, les sessions et les files d'attente. |

### 7.7 Compatibilité

| ID | Exigence |
| --- | --- |
| NFR-CMP-01 | L'application doit fonctionner sur les versions récentes de Chrome, Firefox et Edge. |
| NFR-CMP-02 | Le backend doit être compatible avec PHP 8.2 ou version supérieure. |
| NFR-CMP-03 | Le frontend doit être compatible avec une version moderne de Node.js. |
| NFR-CMP-04 | L'environnement de développement doit pouvoir être lancé avec Docker Compose. |

## 8. Contraintes techniques

| Contrainte | Description |
| --- | --- |
| CT-01 | Le backend doit être développé avec Laravel. |
| CT-02 | Le frontend doit être développé avec Vue.js. |
| CT-03 | Le service IA doit être développé en Python. |
| CT-04 | Le modèle IA doit être exécuté localement via Ollama. |
| CT-05 | L'application doit être conteneurisée avec Docker. |
| CT-06 | La gestion du code source doit se faire avec Git et GitHub. |
| CT-07 | Le pipeline CI/CD doit être basé sur GitHub Actions. |
| CT-08 | Les documents du projet doivent être rédigés en français et stockés en Markdown. |

## 9. Sécurité et confidentialité

Eduverse manipule des données pédagogiques, des fichiers utilisateurs, des traces d'activité et des interactions IA. La sécurité doit donc être intégrée dès la conception.

Les mesures prévues incluent :

- authentification sécurisée avec Laravel ;
- contrôle d'accès par rôle ;
- protection CSRF pour les formulaires et endpoints concernés ;
- validation stricte des entrées ;
- stockage sécurisé des fichiers ;
- limitation des tailles de fichiers ;
- journalisation des événements sensibles ;
- séparation du service IA interne ;
- non-exposition des secrets dans le frontend ;
- usage d'environnements Docker isolés.

La supervision doit rester pédagogique et transparente. Les événements collectés doivent être limités aux informations nécessaires : focus de page, activité, statut de soumission, événements d'évaluation et alertes. Le système ne doit pas collecter de données personnelles inutiles.

## 10. Supervision et intégrité académique

La supervision d'Eduverse vise à aider l'enseignant à mieux comprendre le déroulement d'une évaluation. Elle ne doit pas remplacer le jugement humain.

Les signaux collectés peuvent inclure :

| Signal | Utilisation |
| --- | --- |
| Changement d'onglet | Détecter une possible consultation externe pendant une évaluation. |
| Inactivité prolongée | Identifier un blocage, une absence ou un comportement anormal. |
| Grand collage de texte | Signaler une possible réponse copiée depuis une source externe. |
| Temps de réponse très court | Attirer l'attention sur une soumission inhabituelle. |
| Interactions IA | Vérifier si l'assistance utilisée respecte le niveau autorisé. |

Les alertes doivent être présentées comme des indicateurs, pas comme des preuves automatiques de triche.

## 11. Gestion des niveaux d'assistance IA

Le contrôle de l'assistance IA est une fonctionnalité centrale du projet.

| Niveau | Nom | Comportement attendu |
| --- | --- | --- |
| 0 % | Restriction complète | L'assistant est désactivé. |
| 25 % | Indices seulement | L'assistant donne des pistes conceptuelles sans code. |
| 50 % | Guidance partielle | L'assistant donne des explications, pseudocode et fragments limités. |
| 75 % | Accompagnement guidé | L'assistant propose une solution presque complète avec parties à compléter. |
| 100 % | Assistance complète | L'assistant peut donner une solution détaillée si l'enseignant l'autorise. |

La priorité de configuration recommandée est :

1. niveau spécifique à l'étudiant ;
2. niveau spécifique à l'évaluation ;
3. niveau par défaut de la classe.

## 12. CI/CD avec GitHub Actions

Le pipeline CI/CD doit automatiser la vérification du projet à chaque modification.

### 12.1 Étapes recommandées

| Étape | Description |
| --- | --- |
| Checkout | Récupération du code source. |
| Installation backend | Installation des dépendances PHP avec Composer. |
| Installation frontend | Installation des dépendances Node.js. |
| Lint backend | Vérification du style PHP. |
| Lint frontend | Vérification du style JavaScript/Vue. |
| Tests backend | Exécution des tests Laravel. |
| Tests frontend | Exécution des tests Vue.js. |
| Build frontend | Génération des fichiers de production. |
| Build Docker | Vérification que les images Docker peuvent être construites. |
| Déploiement | Déploiement manuel ou automatique selon l'environnement cible. |

### 12.2 Branches proposées

| Branche | Rôle |
| --- | --- |
| `main` | Version stable du projet. |
| `develop` | Intégration des fonctionnalités avant stabilisation. |
| `feature/*` | Développement de nouvelles fonctionnalités. |
| `fix/*` | Correction de bugs. |

## 13. Déploiement

En développement, le projet doit pouvoir être lancé avec une commande Docker Compose.

En production, une architecture possible est :

| Élément | Déploiement possible |
| --- | --- |
| Frontend Vue.js | Fichiers statiques servis par Nginx. |
| Backend Laravel | Conteneur PHP-FPM derrière Nginx. |
| Service Python IA | Conteneur interne non exposé publiquement. |
| Ollama | Conteneur interne avec volume pour les modèles. |
| Base de données | Conteneur ou service managé selon l'environnement. |
| Redis | Conteneur ou service managé. |
| GitHub Actions | Pipeline de test, build et préparation du déploiement. |

## 14. Risques et mesures de réduction

| Risque | Impact | Mesure de réduction |
| --- | --- | --- |
| Réponses IA incorrectes | Mauvais contenu pédagogique ou mauvaise correction | Validation par l'enseignant, prompts structurés, tests et feedback utilisateur. |
| Modèle local trop lent | Expérience utilisateur dégradée | Files d'attente, cache, choix d'un modèle adapté et suivi des temps de réponse. |
| Fichiers difficiles à parser | Échec de transformation | Gestion d'erreurs, formats supportés documentés, extraction progressive. |
| Mauvaise détection de triche | Injustice pour l'étudiant | Utiliser les alertes comme signaux d'aide à la décision, pas comme verdict automatique. |
| Charge importante | Ralentissement du système | Docker, cache, queues, indexation et séparation des services. |
| Complexité technique pour deux développeurs | Retards ou dette technique | Méthode Agile, découpage en modules, documentation continue et priorisation du MVP. |

## 15. Critères d'acceptation

Le projet sera considéré comme conforme à cette documentation lorsque :

- les trois rôles principaux sont pris en charge ;
- un enseignant peut créer une classe et inviter des étudiants ;
- un utilisateur peut téléverser un support et obtenir des notes structurées ;
- une évaluation peut être générée, publiée, passée et corrigée ;
- l'assistance IA respecte les niveaux configurés ;
- les événements de supervision sont enregistrés et visibles par l'enseignant ;
- l'application fonctionne avec Docker ;
- un pipeline GitHub Actions vérifie le projet ;
- la documentation reste synchronisée avec l'architecture réelle.
