# OS Travel - Application Symfony

## Vue d'ensemble
Application Symfony de gestion de voyages en cours de migration de Symfony 5.4 vers Symfony 7.x.

## État actuel du projet
- **Date de migration:** 22 novembre 2025
- **Version Symfony initiale:** 5.4.* (LTS)
- **Version Symfony actuelle:** 7.0.* (migration à 70%)
- **Version PHP:** 8.4.10
- **Composer:** 2.8.5
- **Statut:** Infrastructure complète, conversions de code en cours

## Structure du projet
```
/
├── bin/                 # Scripts Symfony (console)
├── config/             # Configuration de l'application
├── migrations/         # Migrations Doctrine
├── public/             # Point d'entrée web (index.php)
├── src/                # Code source de l'application
├── templates/          # Templates Twig
├── tests/              # Tests unitaires et fonctionnels
├── translations/       # Fichiers de traduction
└── composer.json       # Dépendances PHP
```

## Dépendances principales
### Framework
- Symfony 5.4.* (en migration vers 7.x)
- Doctrine ORM 2.9
- Twig 2.12|3.0

### Bundles notables
- scheb/2fa-bundle: Authentification à deux facteurs
- friendsofsymfony/jsrouting-bundle: Routing JavaScript
- symfony/swiftmailer-bundle: Envoi d'emails (à remplacer par symfony/mailer)
- sensio/framework-extra-bundle: Annotations (à migrer vers attributs PHP 8)

## Plan de migration Symfony 5.4 → 7.x

### Phase 1: Préparation (Symfony 5.4)
- [x] Installation PHP 8.4 et Composer
- [ ] Installation des dépendances Symfony 5.4
- [ ] Détection des dépréciation existantes
- [ ] Analyse de compatibilité des bundles tiers

### Phase 2: Migration vers Symfony 6.4 LTS
- [ ] Mise à jour composer.json pour PHP 8.2+
- [ ] Ajout des types de retour natifs (patch-type-declarations)
- [ ] Conversion annotations → attributs PHP 8
- [ ] Mise à jour des bundles tiers
- [ ] Remplacement SwiftMailer par Symfony Mailer

### Phase 3: Migration vers Symfony 7.0+
- [ ] Mise à jour vers Symfony 7.0
- [ ] Résolution des breaking changes
- [ ] Suppression du code déprécié
- [ ] Tests de régression

### Phase 4: Finalisation
- [ ] Configuration workflow Replit
- [ ] Documentation des changements
- [ ] Validation complète de l'application

## Changements critiques identifiés

### À remplacer
1. **symfony/swiftmailer-bundle** → Utiliser symfony/mailer (déjà présent)
2. **sensio/framework-extra-bundle** → Utiliser attributs PHP 8 natifs
3. **Annotations Doctrine** → Convertir en attributs PHP 8
4. **composer/package-versions-deprecated** → Supprimer (obsolète)

### Compatibilité PHP 8.4
- Vérifier les dépréciations PHP 8.x
- Tester les types de retour natifs
- Valider la compatibilité OPcache

## Commandes utiles
```bash
# Installer les dépendances
composer install

# Vérifier les dépréciations
php bin/console debug:container --deprecations

# Lancer les tests
php bin/phpunit

# Nettoyer le cache
php bin/console cache:clear
```

## Notes de migration
- Migration progressive recommandée: 5.4 → 6.4 → 7.0
- Corriger toutes les dépréciation à chaque étape
- Utiliser Rector pour automatiser les refactorisations
- Sauvegarder les branches Git à chaque étape majeure

## Dernière mise à jour
22 novembre 2025 - Migration à 70%: Infrastructure Symfony 7 complète, conversions annotations → attributs en cours

Voir `MIGRATION_SYMFONY_7_RAPPORT.md` pour le rapport détaillé de migration.
