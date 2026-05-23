# Eduverse Project

Eduverse est une plateforme web intelligente pour l'enseignement de la programmation.

Le dépôt contient la documentation et le premier socle technique du projet :

- `docs/` : rapports, exigences et diagrammes UML ;
- `eduverse-platform/backend/` : API Laravel avec authentification, rôles, classes, upload de fichiers, extraction de texte, génération de notes, évaluations éditables et correction temporaire/finale ;
- `eduverse-platform/frontend/` : application Vue.js avec pages de connexion, inscription, dashboard, classes, uploads, actions IA sur fichiers et espace d'évaluation enseignant/étudiant ;
- `eduverse-platform/ai-service/` : service Python/FastAPI pour extraction de texte, génération de notes, génération d'évaluations multi-sources et correction de réponses ouvertes via Ollama ;
- `.github/workflows/` : futur CI/CD avec GitHub Actions.

Le guide de création étape par étape est disponible ici :

[docs/04-guide-creation-projet.md](docs/04-guide-creation-projet.md)

L'explication évolutive du code est disponible ici :

[docs/05-explication-code-ligne-par-ligne.md](docs/05-explication-code-ligne-par-ligne.md)

## Lancement local du backend

Pour accepter les PDF jusqu'a 20 MB en developpement, lancez Laravel avec les limites PHP locales du projet :

```powershell
cd eduverse-platform/backend
.\start-local.ps1
```

Equivalent Composer :

```powershell
cd eduverse-platform/backend
composer serve:local
```

Un simple `php artisan serve` peut garder la limite PHP par defaut (`upload_max_filesize=2M`) et provoquer l'erreur `The file failed to upload` pour les gros PDF.
