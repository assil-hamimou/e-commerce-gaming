# A2SIL — Boutique de jeux vidéo

> Un site e-commerce complet dédié aux jeux vidéo, développé en PHP/MySQL avec un design gaming moderne.

## Fonctionnalités

| Module | Description |
|--------|-------------|
| **Accueil** | Jeux populaires, nouveautés, promotions et catégories |
| **Boutique** | Filtres, tri et pagination |
| **Fiche jeu** | Détails, avis et jeux similaires |
| **Panier** | Ajout d'articles, quantités et récapitulatif |
| **Compte** | Inscription, connexion et déconnexion |
| **Recherche** | Recherche par titre, description ou éditeur |
| **Administration** | Statistiques, catalogue, commandes et utilisateurs |

## Base de données

```
users        → Clients et administrateurs
games        → Catalogue de jeux (produits)
categories   → Genres (Action, RPG, FPS, Sport...)
platforms    → Plateformes (PS5, Xbox, PC, Switch...)
cart         → Panier (session ou compte)
orders       → Commandes
order_items  → Détails des commandes
product_codes → Codes disponibles et livrés après paiement
reviews      → Avis et notes des joueurs
```

## 📁 Structure du projet

```
game-store/
├── api/                    ← API REST JSON (pour le frontend React)
│   ├── auth.php            ← Connexion, inscription, profil
│   ├── cart.php            ← Gestion du panier (CRUD)
│   ├── categories.php      ← Liste des catégories & stats
│   ├── cors.php            ← Headers CORS & session
│   ├── games.php           ← Recherche, filtres, détails
│   ├── orders.php          ← Création et historique commandes
│   └── platforms.php       ← Plateformes (PS5, Xbox, PC...)
├── frontend/               ← Application Frontend React + Vite
│   ├── src/
│   │   ├── components/     ← Navbar, Footer, GameCard, CartDrawer, AuthModal...
│   │   ├── context/        ← CartContext & AuthContext
│   │   ├── pages/          ← HomePage, ShopPage, GameDetailPage, OrdersPage
│   │   ├── services/       ← Client API type-safe
│   │   └── types/          ← Définitions TypeScript
│   ├── package.json
│   └── vite.config.js
├── app/
│   ├── Controllers/         ← Traitement des requêtes et règles d'action (contrôleurs)
│   └── Models/              ← Requêtes SQL et accès aux données (modèles)
├── config.php              ← Configuration DB + fonctions PHP
├── database.sql            ← Schéma + données de démo
├── index.php               ← Page d'accueil classique PHP
├── includes/               ← Header & Footer classiques PHP
├── pages/                  ← Vues classiques PHP
├── admin/                  ← Panneau d'administration PHP
└── assets/                 ← Feuilles de style & images
```

## Architecture MVC

Le panneau admin suit maintenant un flux MVC simple : `admin/index.php` vérifie la session et prépare la requête, `app/Controllers/AdminController.php` traite les actions et prépare les données d'affichage, `app/Models/AdminModel.php` contient les accès SQL, et le HTML de `admin/index.php` sert de vue. Les commentaires de méthode indiquent le rôle des opérations pour faciliter leur présentation.

Le frontend React sépare aussi les responsabilités : `pages/` et `components/` affichent les vues, `context/` gère l'état partagé, `services/` communique avec l'API et `types/` décrit les modèles de données. Les pages PHP publiques historiques et certains endpoints API restent organisés par fonctionnalité; leur migration complète vers MVC devra se faire progressivement pour conserver les routes existantes.

## Lancement du Frontend React

Pour utiliser le frontend moderne en React :

```bash
cd C:\xampp\htdocs\game-store\frontend
npm.cmd run dev
```

Dans PowerShell, utilisez `npm.cmd` : cela évite l'erreur de stratégie d'exécution liée à `npm.ps1`.

Puis ouvrez votre navigateur sur : **http://localhost:5173**  
*(Assurez-vous qu'Apache et MySQL sont démarrés dans le panneau XAMPP)*

## Installation

### Prérequis
- PHP 7.4+
- MySQL 5.7+ / MariaDB
- Serveur web (Apache/Nginx) — XAMPP, WAMP, Laragon...

### Étapes

1. **Copier le projet** dans votre dossier web :
   ```
   C:\xampp\htdocs\game-store\
   ```

2. **Créer la base de données** via phpMyAdmin ou MySQL CLI :
   ```sql
   mysql -u root -p < database.sql
   ```

3. **Configurer la base** : copiez `.env.example` vers `.env` et définissez les paramètres de base de données. `.env` est ignoré par Git.

   Pour une base déjà installée, importer aussi `database_update.sql` afin d'ajouter les nouveaux produits, le suivi des paiements et l'inventaire des codes numériques.

4. **Accéder au site** :
   - Site : http://localhost/game-store
   - Administration : http://localhost/game-store/admin

5. **Créer ou renouveler le compte administrateur** : définissez `A2SIL_ADMIN_EMAIL`, `A2SIL_ADMIN_USERNAME` et un mot de passe fort dans `.env`, puis lancez `C:\xampp\php\php.exe scripts/create_admin.php`. Aucun identifiant ni mot de passe par défaut n'est livré dans les fichiers publics.

6. **Configurer les e-mails** : créez un mot de passe d'application Gmail, puis renseignez `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` et `MAIL_ENABLED=true` dans `.env`. Installez les dépendances PHP avec `composer install`. La confirmation de commande et la livraison des codes utilisent ces paramètres SMTP; les codes partent uniquement après confirmation du paiement dans l'administration.

## Démonstration rapide

Le script de présentation minuté est dans [`docs/DEMO.md`](docs/DEMO.md).

1. Dans **Administration → Stock**, importez un code de test par ligne pour un produit.
2. Créez un compte client, ajoutez ce produit au panier et confirmez la commande avec un e-mail de réception.
3. Dans **Administration → Commandes**, choisissez **Confirmer paiement + envoyer**. Le système attribue le code, marque le paiement payé et tente l'envoi de l'e-mail.
4. Présentez le statut du paiement dans le tableau de bord et, avec SMTP configuré, montrez les deux e-mails reçus par le client.

## Produits inclus

| Jeu | Plateforme | Prix |
|-----|------------|------|
| Grand Theft Auto VI | PS5 | 750 DH (promotion) |
| Grand Theft Auto V | PS5 | 350 DH |
| EA SPORTS FC 27 | PS5 | 650 DH |
| Red Dead Redemption 2 | PS5 | 450 DH |
| Valorant Points | PC | 100 DH |
| V-Bucks Fortnite | PC | 100 DH |
| FC Coins | PS5 | 100 DH |

## 🔧 Extensions possibles

- [ ] Paiement Stripe / PayPal
- [x] E-mails de confirmation de commande et de remise des codes après paiement (SMTP à configurer)
- [ ] Upload d'images pour les jeux
- [ ] Wishlist (liste de souhaits)
- [ ] Codes promo / coupons
- [x] Gestion des codes numériques en stock et livraison après paiement
- [ ] API REST pour une app mobile
- [ ] Newsletter

## 🎨 Design

- **Thème** : Gaming sombre avec accents néon violet + cyan
- **Polices** : Orbitron (titres), Rajdhani (texte)
- **Responsive** : Mobile, tablette, desktop
- **Animations** : Hover effects, notifications toast, logo flottant

---
*Développé avec PHP 8+, MySQL, CSS3, JavaScript ES6*
