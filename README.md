# Eduverse Project

Eduverse est une plateforme web intelligente pour l'enseignement de la programmation.

Le dépôt contient la documentation et le premier socle technique du projet :

- `docs/` : rapports, exigences et diagrammes UML ;
- `eduverse-platform/backend/` : API Laravel avec authentification, rôles, classes, upload de fichiers, extraction de texte, génération de notes, évaluations et correction automatique ;
- `eduverse-platform/frontend/` : application Vue.js avec pages de connexion, inscription, dashboard, classes, uploads, actions IA sur fichiers et évaluations ;
- `eduverse-platform/ai-service/` : service Python/FastAPI pour extraction de texte, génération de notes, génération d'évaluations et correction de réponses ouvertes via Ollama ;
- `.github/workflows/` : futur CI/CD avec GitHub Actions.

Le guide de création étape par étape est disponible ici :

[docs/04-guide-creation-projet.md](docs/04-guide-creation-projet.md)

L'explication évolutive du code est disponible ici :

[docs/05-explication-code-ligne-par-ligne.md](docs/05-explication-code-ligne-par-ligne.md)
