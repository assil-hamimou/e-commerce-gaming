# A2SIL — démonstration en 3 minutes

## Préparer avant la présentation

- Démarrer Apache et MySQL dans XAMPP, puis lancer le frontend avec `npm.cmd run dev` dans `frontend/`.
- Installer PHPMailer avec `composer install` et configurer les e-mails dans le fichier local `.env` si l'on veut montrer la réception des messages.
- Dans **Administration → Stock**, importer un code de démonstration non utilisable pour un vrai achat. Un code est consommé par unité commandée.
- Garder le mot de passe administrateur dans le gestionnaire local; ne pas l'ajouter à une capture ou à la présentation.

## Parcours à montrer

1. **Le client passe commande** — se connecter avec un compte client, choisir le produit préparé, l'ajouter au panier puis confirmer avec une adresse e-mail de démonstration.
2. **La commande apparaît dans le backend** — ouvrir **Administration → Commandes** et présenter le client, le détail, le total et l'état « En attente » du paiement.
3. **L'administrateur gère le stock numérique** — montrer **Administration → Stock** : le nombre de codes disponibles suit les unités importées.
4. **L'administrateur confirme le paiement** — cliquer **Confirmer paiement + envoyer**. Le backend attribue les codes une seule fois, marque le paiement payé et met la commande en cours.
5. **Le client reçoit la livraison** — si SMTP est configuré, montrer l'e-mail d'accusé de commande puis celui contenant les codes. Sinon, signaler clairement que l'envoi nécessite encore le mot de passe d'application SMTP; l'attribution et l'état payé sont déjà visibles dans l'administration.

## Phrase de conclusion

« Le client commande depuis la boutique; l'administrateur suit la commande, gère le stock et confirme le paiement. Le serveur réserve alors les codes disponibles et prépare leur envoi au client. »
