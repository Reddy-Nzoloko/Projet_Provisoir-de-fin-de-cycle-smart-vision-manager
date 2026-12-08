# Installation et fonctionnement

Ce guide décrit l’état attendu de l’application après chaque étape et ce qui se passe lorsqu’on l’utilise. Il s’adresse à une installation locale XAMPP comme à une base déjà créée.

## 1. Préparer l’environnement

**Action**

- Démarrez Apache et MySQL depuis le panneau XAMPP.
- Vérifiez que PHP 8.1 ou supérieur dispose de l’extension `pdo_mysql`.
- Gardez l’accès à Internet pour le chargement de Tailwind CSS et de Chart.js depuis leur CDN.

**État attendu** : Apache et MySQL sont démarrés; le dossier du projet est accessible, par exemple à l’adresse `http://localhost/Smart_vision_Manager/`.

**Fonctionnement** : Apache exécute les fichiers PHP. L’application ouvre une connexion PDO à MySQL à chaque requête; elle ne démarre pas le serveur MySQL et ne crée pas automatiquement les tables.

## 2. Créer le schéma initial (nouvelle base uniquement)

**Action** : dans phpMyAdmin, ouvrez l’onglet **Importer** et importez [`script.sql`](./script.sql).

> **Attention :** ce script supprime et recrée les tables de `smart_vision_manager`. Ne l’exécutez pas sur une base qui contient des données à conserver.

**État attendu** : la base contient les tables de l’application et les rôles prédéfinis. Aucun compte administrateur ni compte client n’est créé.

**Fonctionnement** : ce schéma stocke les comptes, les clients, les équipements, les accès, les abonnements et les mesures. Les comptes initiaux sont créés ensuite par l’application ou par l’administrateur, pas avec un mot de passe prédéfini dans le SQL.

## 3. Configurer la connexion à MySQL

**Action** : vérifiez les variables d’environnement disponibles pour PHP/Apache :

| Variable | Valeur par défaut |
|---|---|
| `DB_HOST` | `127.0.0.1` |
| `DB_PORT` | `3306` |
| `DB_DATABASE` | `smart_vision_manager` |
| `DB_USERNAME` | `root` |
| `DB_PASSWORD` | vide (configuration locale XAMPP uniquement) |

Si une variable est définie, elle doit correspondre à la configuration MySQL. Après une modification de l’environnement utilisé par Apache, redémarrez Apache.

**État attendu** : l’application se connecte au schéma configuré et affiche l’écran de connexion ou le tableau de bord; elle n’affiche pas l’erreur de base de données.

**Fonctionnement** : la connexion est centralisée dans `app/Core/Database.php`. Si le service MySQL, les identifiants, le nom du schéma ou une table nécessaire pose problème, le détail technique est écrit dans le journal d’erreurs PHP/Apache. L’écran utilisateur ne donne pas les détails de connexion.

### Comprendre « Base de données indisponible »

Ce message est générique : il peut signaler une connexion impossible **ou une table manquante**. Consultez `C:\xampp\apache\logs\error.log` juste après avoir reproduit l’erreur :

- `Connection refused`, `Access denied` ou `Unknown database` : vérifiez que MySQL est démarré, puis `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` et `DB_PASSWORD`.
- `Base table or view not found` : la connexion fonctionne, mais la table mentionnée dans le journal n’existe pas encore. Appliquez la migration qui la crée; ne réimportez pas `script.sql` sur une base existante.
- Par exemple, `Table 'smart_vision_manager.comptes_clients' doesn't exist` indique que la migration `006_client_accounts.sql` n’a pas encore été appliquée.

**État attendu après correction** : le message ne réapparaît plus et la page demandée se charge.

## 4. Mettre à jour une base déjà installée

**Action** : dans phpMyAdmin, sélectionnez `smart_vision_manager`, ouvrez **SQL**, puis exécutez le contenu de chaque migration applicable, une seule fois, depuis `database/migrations/` :

| Migration | Ajout ou modification |
|---|---|
| `001_password_resets.sql` | Table requise pour la réinitialisation des mots de passe. |
| `003_custom_equipment_types.sql` | Types d’équipements personnalisés. |
| `004_equipment_subnet_mask.sql` | Masque de sous-réseau des équipements. |
| `005_equipment_ptp_relationship.sql` | Rattachement des équipements aux antennes PTP et adaptation de champs techniques. |
| `006_client_accounts.sql` | Table `comptes_clients` requise pour les comptes et la connexion des clients. |
| `007_client_password_change.sql` | Oblige le client à remplacer le mot de passe temporaire remis par l’administrateur. |

N’exécutez que les migrations correspondant aux fonctionnalités utilisées ou aux erreurs de table manquante constatées. Une migration déjà appliquée ne doit pas être rejouée si son SQL n’est pas conçu pour cela.

**État attendu pour l’espace client** : dans phpMyAdmin, la requête `SHOW TABLES LIKE 'comptes_clients';` retourne la table `comptes_clients`. La liste d’administration des clients et la connexion client peuvent alors interroger les comptes clients.

**Fonctionnement** : une migration complète un schéma existant sans réinitialiser toutes les tables. La migration 006 crée la table des mots de passe clients hachés et la relie à la table `clients`.

## 5. Créer le premier compte administrateur

**Action** : ouvrez la page de connexion et cliquez sur **Créer le compte administrateur**. Choisissez un nom complet, un identifiant et un mot de passe de 12 à 72 octets.

**État attendu** : vous êtes connecté et le tableau de bord s’affiche. L’option de création initiale disparaît dès qu’un compte utilisateur existe.

**Fonctionnement** : le mot de passe est stocké avec `password_hash()`. L’application ne fournit aucun identifiant ou mot de passe par défaut. Les formulaires concernés sont protégés contre les requêtes CSRF.

## 6. Utiliser l’espace d’administration

**Action** : après connexion, utilisez les modules disponibles dans le menu, notamment **Clients** et **Équipements**.

**État attendu** : les listes reflètent les données enregistrées en base. Les fiches client et équipement peuvent être ajoutées ou modifiées depuis leurs formulaires.

**Fonctionnement**

- **Tableau de bord** : présente des indicateurs, des paiements et du trafic provenant des tables de la base. Les graphiques ne peuvent afficher que les données effectivement enregistrées.
- **Clients** : permet d’ajouter, modifier et supprimer une fiche client. La suppression est refusée si d’autres enregistrements y font référence.
- **Équipements** : permet d’ajouter, modifier et supprimer des équipements. La suppression peut être refusée lorsqu’un autre enregistrement les référence.
- **Accès clients** : relie un client actif à un équipement enregistré, et éventuellement à une station. Après avoir ajouté le client et son matériel, ouvrez ce module depuis le menu **Accès clients**, ou utilisez **Créer un accès** dans la ligne du client. Indiquez le nom de l’accès, puis sélectionnez le matériel, la station et le statut. Un même équipement ne peut pas être affecté à plusieurs accès en attente, actifs ou suspendus. Un accès associé à un abonnement ou à un historique ne peut pas être supprimé; changez son statut ou résiliez-le pour garder l’historique.
- Les modules marqués **BIENTÔT** ne sont pas encore des fonctions opérationnelles.

**État attendu** : la liste **Accès clients** affiche le client, le matériel associé, la station et le statut. L’accès créé constitue le rattachement administratif entre le client et son matériel; il peut ensuite être utilisé pour relier un abonnement au bon client.

## 7. Créer et utiliser un compte client

**Action** : assurez-vous que les migrations `006_client_accounts.sql` et `007_client_password_change.sql` sont appliquées. Dans **Clients**, créez ou modifiez une fiche et saisissez un mot de passe temporaire ainsi que sa confirmation. Remettez ce mot de passe au client par un canal sûr. Un mot de passe temporaire d’au moins 6 caractères (72 octets maximum) est requis pour créer ou réinitialiser son accès; laissez les deux champs vides en modification pour conserver le mot de passe actuel.

**État attendu** : la fiche indique que l’espace client est activé. À sa première connexion avec son code client et le mot de passe temporaire, le client est invité à choisir son mot de passe personnel avant de pouvoir accéder à son espace.

**Fonctionnement** : il n’y a pas d’inscription publique. Un client doit avoir une fiche active et un mot de passe configuré par l’administrateur. Celui-ci ne voit ni ne récupère le mot de passe en clair. Le changement du mot de passe temporaire est obligatoire à la première connexion; le client doit saisir le mot de passe temporaire, puis un nouveau mot de passe d’au moins 6 caractères (72 octets maximum) deux fois. Ensuite, il peut changer son mot de passe depuis son profil, en confirmant le mot de passe actuel. Dans **Mon profil**, il peut modifier son prénom, son nom, son postnom, son téléphone, son e-mail et son adresse; le code client, le statut et les notes restent sous contrôle administratif. Son espace affiche aussi ses abonnements et les mesures de consommation disponibles sur les 30 derniers jours. Le client ne voit que les données rattachées à son propre compte et peut se déconnecter depuis son espace.

## 8. Configurer la récupération de mot de passe (facultatif)

**Action** : appliquez `001_password_resets.sql`, puis configurez dans l’environnement Apache :

- `APP_BASE_URL` (par exemple `http://localhost/Smart_vision_Manager` en local ou l’URL HTTPS publique en production)
- `MAIL_FROM`
- `SMTP_HOST`, `SMTP_PORT`, `SMTP_USERNAME`, `SMTP_PASSWORD`
- `SMTP_ENCRYPTION` (`tls` pour le port 587 ou `ssl` pour le port 465)

Pour Gmail, utilisez `smtp.gmail.com`, le port `587`, le chiffrement `tls` et un mot de passe d’application Google. Redémarrez Apache après modification de son environnement.

**État attendu** : une demande valide affiche un message de confirmation générique; si le compte correspond et que le SMTP fonctionne, il reçoit un lien temporaire.

**Fonctionnement** : le jeton de réinitialisation expire après une heure et son empreinte est enregistrée en base. N’ajoutez jamais le mot de passe SMTP aux fichiers du dépôt. Un compte doit avoir une adresse e-mail enregistrée.

## 9. Préparer le déploiement

**État attendu avant mise en production** : l’application est servie en HTTPS et MySQL utilise un compte dédié disposant uniquement des droits nécessaires.

**Fonctionnement et précautions** : les cookies de session sont configurés `HttpOnly` et `SameSite=Lax`; en HTTPS, le cookie est également marqué `Secure`. Les connexions client et administration sont distinctes. Les mots de passe ne sont jamais stockés en clair. Tailwind, Chart.js et certaines polices sont chargés par CDN dans ce prototype; pour un déploiement, compilez localement les ressources front-end et épinglez leurs versions.
