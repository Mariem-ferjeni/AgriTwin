#  AgriTwin

### Voir plus loin, cultiver mieux.

**Une agriculture intelligente et durable.**

AgriTwin est une plateforme web intelligente de gestion agricole qui combine la gestion des exploitations, la simulation agricole, la visualisation 3D et l’aide à la décision grâce au concept de jumeau numérique.

---

## 📖 Présentation du projet

AgriTwin a pour objectif de moderniser l’agriculture en proposant une solution numérique centralisée permettant aux agriculteurs de gérer leurs activités, de simuler différents scénarios agricoles et d’optimiser leurs décisions.

La plateforme associe l’agriculture traditionnelle aux technologies numériques pour favoriser une exploitation plus intelligente et durable des ressources.

##  Fonctionnalités principales

### 1. Gestion des utilisateurs et des exploitations
- Inscription et authentification des utilisateurs.
- Gestion des profils.
- Gestion des exploitations agricoles.
- Gestion des rôles et des autorisations.
- Sécurisation des données personnelles.

### 2. Gestion des parcelles
- Ajout, modification et suppression des parcelles.
- Gestion des caractéristiques des parcelles.
- Géolocalisation des parcelles.
- Association des parcelles aux exploitations.
- Vérification de la propriété des données.

### 3. Gestion des semences
- Gestion du catalogue des semences.
- Consultation des caractéristiques des semences.
- Gestion de leur adaptabilité.
- Aide au choix des semences.

### 4. Gestion des cultures
- Gestion des cultures et des plantations.
- Association des plantations aux parcelles.
- Planification des plantations.
- Gestion des dates de plantation, y compris les dates futures.
- Suivi des informations agricoles.

### 5. Simulation agricole et résultats

**Le cœur de l’innovation AgriTwin.**

- Création de simulations agricoles.
- Configuration des paramètres de simulation.
- Calcul automatique des résultats côté serveur.
- Consultation des résultats.
- Comparaison de 2 à 4 résultats.
- Sélection et conservation du résultat souhaité.
- Ajout de commentaires.
- Visualisation interactive en 3D avec Three.js.
- Représentation du jumeau numérique agricole.
- Application des règles de gestion.

**Paramètres de simulation :**
- Pluviométrie.
- Température.
- Irrigation.
- Fertilisation.
- Variation.

### 6. Gestion des conseils
- Gestion des conseils agricoles.
- Consultation des recommandations.
- Aide à la prise de décision.
- Gestion des notifications.
- Système de notifications intégré.

### 7. Journal des interventions
- Gestion des observations agricoles.
- Enregistrement des actions.
- Suivi des interventions.
- Gestion des photos.
- Suivi des statuts.
- Association des actions aux observations correspondantes.
- Présélection automatique de l’observation concernée lors de l’ajout d’une action.

---

##  Grigori — Assistant virtuel

Grigori est la mascotte officielle et l’assistant virtuel intelligent d’AgriTwin.

Il accompagne les utilisateurs dans leur navigation et facilite leur expérience sur la plateforme.

### Fonctionnalités
- Assistance interactive.
- Accompagnement des utilisateurs.
- Interaction adaptée au rôle de l’utilisateur.
- Identité visuelle personnalisée.
- Stickers graphiques personnalisés.

---

##  Interfaces de la plateforme

### Front Office — Espace utilisateur

Un espace destiné aux agriculteurs permettant de :
- Gérer les exploitations et les parcelles.
- Gérer les semences et les cultures.
- Effectuer des simulations agricoles.
- Visualiser les résultats en 3D.
- Comparer les résultats.
- Consulter les conseils.
- Suivre les interventions.
- Interagir avec Grigori.
- Échanger des messages privés avec l’administration.

### Back Office — Espace administrateur

Un espace permettant de :
- Administrer les données de la plateforme.
- Gérer les utilisateurs et les ressources agricoles.
- Superviser les conseils et les interventions.
- Lire les messages des agriculteurs et y répondre.
- Assurer le suivi de la plateforme.

---

##  Sécurité et règles de gestion

- Authentification sécurisée.
- Gestion des rôles et des autorisations.
- Gestion des sessions.
- Protection CSRF.
- Utilisation des requêtes préparées PDO.
- Protection contre les injections SQL.
- Validation des données côté client et serveur.
- Vérification de la propriété des données.
- Respect des règles de gestion des simulations.

### Règles spécifiques aux simulations

- Les résultats sont calculés côté serveur.
- Un utilisateur accède uniquement à ses propres simulations et résultats.
- La suppression du dernier résultat d’une simulation est interdite.
- Un seul résultat peut être retenu par simulation.
- La comparaison est limitée à 2 à 4 résultats appartenant à l’utilisateur.

---

##  Technologies utilisées

| Technologie | Utilisation |
|---|---|
| PHP | Développement backend |
| MySQL / MariaDB | Gestion de la base de données |
| HTML5 | Structure des interfaces |
| CSS3 | Design et mise en page |
| JavaScript | Interactivité |
| Three.js | Visualisation 3D |
| PDO | Connexion sécurisée à la base de données |
| XAMPP | Environnement de développement local |
| Git et GitHub | Gestion des versions |
| VS Code | Environnement de développement |

---

##  Architecture du projet

AgriTwin repose sur l’architecture MVC (Modèle-Vue-Contrôleur), la programmation orientée objet (POO) et PDO.

### Modèle
- Gestion des données.
- Interaction avec la base de données.
- Implémentation de la logique métier.

### Vue
- Affichage des interfaces.
- Présentation des données.
- Interaction avec les utilisateurs.

### Contrôleur
- Traitement des requêtes.
- Validation des données.
- Communication entre les modèles et les vues.

### Base de données

La base de données centralisée du projet est :

`agritwin_db`

---

##  Installation du projet

### Prérequis

- XAMPP
- PHP
- MySQL ou MariaDB
- Git
- Un navigateur web

### Étape 1 — Cloner le dépôt

Ouvrir le terminal et se placer dans le dossier du projet :

cd C:\xampp\htdocs\AgriTwin_Projet

Récupérer les dernières modifications depuis GitHub :

git pull origin main

### Étape 2 — Placer le projet

Le projet doit se trouver dans le répertoire suivant :

```text
C:\xampp\htdocs\AgriTwin_Projet
```

### Étape 3 — Démarrer XAMPP

Démarrer les services :
- Apache
- MySQL

### Étape 4 — Importer la base de données

Ouvrir phpMyAdmin :

http://localhost/phpmyadmin

Créer une base de données nommée :

`agritwin_db`

Importer le fichier :

`agritwin_db.sql`

Puis importer `migration_messagerie.sql` (messagerie : ajoute la table `message`, sans supprimer de données).

### Étape 5 — Configurer la connexion

Vérifier les paramètres de connexion dans le fichier `config.php` et les adapter à votre environnement local.

### Étape 6 — Lancer l’application

Ouvrir le navigateur et accéder à :

http://localhost/AgriTwin_Projet/

---

## Objectifs du projet

- Digitaliser la gestion agricole.
- Optimiser l’utilisation des ressources.
- Anticiper les résultats agricoles.
- Comparer différents scénarios avant leur mise en œuvre.
- Faciliter la prise de décision.
- Promouvoir une agriculture durable.
- Rendre les technologies agricoles accessibles et intuitives.

---

##  Innovations principales

- Jumeau numérique agricole.
- Visualisation interactive en 3D.
- Simulation de scénarios agricoles.
- Comparaison des résultats.
- Assistant virtuel Grigori.
- Gestion centralisée des activités agricoles.
- Suivi des interventions.
- Recommandations agricoles.

---

##  Équipe du projet — 404 Found

| Membre | Responsabilité |
|---|---|
| Ferjani Mariem | Module 5 — Simulation et résultats |
| Bargaoui Chahed | Module 3 — Gestion des semences |
| Mehrez Med Rayen | Module 4 — Gestion des cultures |
| Chaieb Med Rayen | Module 2 — Gestion des parcelles |
| Laakom Mouna | Module 7 — Journal des interventions |
| Ben Othmen Nermin | Module 6 — Gestion des conseils |

---

##  Contexte académique

- **Établissement :** ESPRIT
- **Projet :** AgriTwin
- **Équipe :** 404 Found
- **Année universitaire :** 2026–2027
- **Domaine :** Agriculture intelligente et jumeau numérique
- **Architecture :** MVC, POO et PDO

---

##  Notre vision

AgriTwin ambitionne de rapprocher l’agriculture et l’innovation numérique en offrant aux agriculteurs des outils intelligents pour anticiper, simuler, gérer et optimiser leurs activités agricoles.

---

##  Dépôt GitHub

[Accéder au projet AgriTwin](https://github.com/Mariem-ferjeni/AgriTwin)

---

<div align="center">

###  AgriTwin

**Voir plus loin, cultiver mieux.**

*Une agriculture intelligente et durable.*

**404 Found — 2026–2027**

</div>
