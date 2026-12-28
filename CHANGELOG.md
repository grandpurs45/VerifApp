# Changelog

Tous les changements notables de ce projet sont documentes dans ce fichier.

Le format suit Keep a Changelog et Semantic Versioning.

## [Unreleased]

### Added
- Rien pour le moment.

## [1.12.0] - 2026-12-28

### Added
- Fiche et configuration vehicule: repartition des materiels par poste de verification, avec nombre de controles actifs et materiels inactifs separes, postes vides inclus et affectations hors configuration signalees. Une ligne compte pour un controle sans cumul des quantites attendues; aucun changement des statistiques de couverture.

## [1.11.1] - 2026-12-13

### Fixed
- Couverture historique: un ancien poste devenu introuvable apres changement de type peut etre rapproche par son libelle, sans suffixe de type, seulement si un unique poste actif du meme engin et de la meme caserne correspond. Les identifiants courants, filiations de copies et correspondances par materiel restent prioritaires; aucune reecriture des verifications ni suppression des doublons. Les gardes et compteurs bruts restent inchanges, dans les vues mensuelle, annuelle et publique.

## [1.11.0] - 2026-12-13

### Changed
- Libelle de garde 24 h simplifie dans l historique, le detail et l export, sans modification de la couverture. Roadmap actualisee avec les fonctions livrees dans cette version et les pistes non planifiees.
- Accueil du projet repense: presentation claire des modules, captures reelles sur donnees fictives avec galerie agrandissable, navigation mobile et page de fonctionnalites harmonisee. Suppression des faux indicateurs live et de la roadmap obsolete; ressources servies localement sans CDN.
- Formulaire terrain en deux etapes: identite puis garde explicite (24 h, 12 h jour ou 12 h nuit) avant acces au materiel. Retour a l identite sans perte des reponses; aucun enregistrement au clic Continuer.
- Garde jour/nuit enregistree (migration 048), utilisee dans les couvertures mensuelle, annuelle et publique, et affichee dans l historique, le detail et l export. Les anciennes gardes 12 h conservent leur classement selon l heure de saisie.
- Protection anti-multivalidation conservee: cle unique et verrou du bouton final. La cle accompagne le brouillon restaure; le brouillon d un envoi est conserve jusqu a la confirmation du serveur, puis seul celui correspondant a la verification confirmee est supprime.

## [1.10.5] - 2026-12-04

### Changed
- Anomalies: historique de traitement avec auteur, horodatage a la seconde, transitions de statut, priorite, affectation et commentaire (migration 047). La resolution affiche son auteur reel, distinct du responsable et du dernier editeur. Reouvertures et anciennes resolutions restent tracees; les auteurs des resolutions anterieures au journal ne sont pas inventes.
- Enregistrement transactionnel du traitement et du journal: un echec du journal annule la modification. Les enregistrements sans changement ne creent pas de doublon dans l historique.

## [1.10.4] - 2026-12-04

### Changed
- Anomalies: bouton Assigner et resoudre dans le traitement des anomalies actives, pour les assigner a l utilisateur connecte et les resoudre en un seul enregistrement. Priorite et commentaire saisis conserves, notification de suivi habituelle.

## [1.10.3] - 2026-12-02

### Fixed
- Couverture des verifications: apres changement de type/archivage, la filiation des postes copies est prioritaire sur les affectations actuelles du materiel. Trois formulaires de trois postes en garde 12 h sont reconnus comme trois creneaux matin sur six, meme si du materiel a ete deplace entre postes depuis la saisie. Correction partagee par les vues mensuelle, annuelle et publique, sans reecriture de l historique ni nouvelle migration.

## [1.10.2] - 2026-12-02

### Fixed
- Postes: archivage reversible des anciens postes conserves par l historique des verifications (migration 046). Les postes archives sont retires des listes de configuration courantes et des selecteurs, sans suppression ni reecriture de l historique. Archivage refuse si du materiel, meme inactif ou sur un autre engin, utilise encore le poste.
- Changement de type: les correspondances reutilisent uniquement des postes cibles non archives. Les couvertures mensuelle et annuelle conservent les verifications liees aux anciens postes.

## [1.10.1] - 2026-12-02

### Fixed
- Vehicules: le formulaire general reutilise le rattachement transactionnel des postes lors d un changement de type, au lieu de ne modifier que l engin. Reenregistrer un vehicule deja converti repare aussi les anciens rattachements du materiel, actif ou inactif, sans modifier les verifications historiques, les zones ni les QR codes.

## [1.10.0] - 2026-11-22

### Added
- Verifications: vue annuelle du taux de couverture mensuel, filtre vehicule, comparaison de deux annees disponibles et liens vers le detail mensuel; graphique servi localement et tableau accessible sans JavaScript.
- Calcul de couverture partage entre vues mensuelle et annuelle, avec taux annuel pondere par les creneaux attendus et exclusion des mois futurs.
- Suivi public des verifications par caserne: lien aleatoire genere volontairement, copiable, regenerable et revocable depuis Administration ou les statistiques (droit users.manage). Page sans connexion avec planning journalier, graphique annuel/comparaison, couverture, journees completes et compteurs agreges d anomalies, sans noms d agents ni commentaires.
- Tests de partage public: isolation caserne/vehicule, refus des liens invalides ou desactives, rotation du lien, droits de gestion et absence de donnees individuelles. Assets publics servis localement, sans dependance CDN.

## [1.9.4] - 2026-11-22

### Changed
- Vue mensuelle: libelles distinguant les verifications enregistrees des creneaux couverts/attendus; Conformite renommee Taux de couverture. Le calcul reste inchange: en mode matin et soir, une garde 24 h couvre deux creneaux mais reste un seul formulaire.

### Fixed
- Vue mensuelle mobile: calendrier et detail journalier defilables horizontalement pour eviter les chevauchements et conserver des valeurs lisibles.

## [1.9.3] - 2026-11-22

### Fixed
- Verifications: verrouillage du bouton a l envoi et cle unique de soumission en base (migration 045); une repetition du meme formulaire renvoie la verification existante sans nouvelle ligne, anomalie, occurrence ou notification. Aucune suppression automatique des doublons historiques.

## [1.9.2] - 2026-11-22

### Fixed
- Couverture mensuelle: les verifications historiques restent reconnues apres changement de type ou reparation des postes, grace aux identifiants de materiel conserves. Fusion des anciennes et nouvelles references sans doublonner les creneaux, sans reecrire l historique ni modifier les totaux de verifications.

## [1.9.1] - 2026-11-22

### Fixed
- Parc: correspondance des postes lors d un changement de type sans conserver l ancien suffixe (ex: Conducteur VSAV vers Conducteur VSSUAP); reutilisation des postes equivalents du type cible. Reenregistrer l identite repare aussi les anciens postes copies automatiquement, sans modifier les verifications passees ni les autres vehicules.

## [1.9.0] - 2026-11-22

### Added
- Navigation: rubrique Configuration dans Verifications, avec acces directs Types & postes et Vehicules & materiel; navigation laterale sur desktop et acces compacts sur mobile, sans menu horizontal en doublon sur desktop.
- Parc: modification du type et de l indicatif depuis la fiche vehicule, sans duplication; conservation du materiel, des zones, des QR codes et de l historique. Lors d un changement de type, les postes necessaires sont repris dans le type cible.

### Changed
- Parc: acces Modifier le type et l indicatif depuis la liste des vehicules, la selection et la configuration de l engin; conservation de la saisie et reouverture du formulaire en cas d erreur.
- Configuration: titres et navigation harmonises entre les types, les postes et les fiches vehicule; droits existants conserves.

## [1.8.1] - 2026-11-02

### Fixed
- Emails: modele detaille de suivi d anomalie avec engin, materiel, auteur de la mise a jour, statut, priorite, responsable et commentaire de traitement.
- Emails: encodage quoted-printable des parties texte et HTML pour eviter les coupures de longues lignes au milieu des balises; normalisation des fins de ligne et echappement SMTP des lignes commencant par un point.

## [1.8.0] - 2026-11-02

### Added
- Verifications: option par materiel pour rendre non conforme une valeur inferieure ou egale au seuil minimum (mesure classique ou curseur), sans changer les regles existantes par defaut; migration 044.
- Verifications: nouveau type Valeur mesuree avec curseur, utilisable au doigt avec valeur affichee en lecture seule, echelle et pas configurables independamment des seuils de conformite.
- Migration 043: configuration des echelles de curseur par materiel.

### Fixed
- Historique: correction des variables de tri des zones non initialisees lors de l ouverture du detail ou de l export d une verification.
- Verifications: versionnement des fichiers du curseur pour eviter l affichage NaN avec un ancien script conserve en cache apres le retrait du champ editable.
- Verifications: restauration du brouillon avant sa sauvegarde lors de la saisie du nom; synchronisation du curseur, de la valeur et de la progression apres restauration.

## [1.7.0] - 2026-11-02

### Changed
- Pharmacie: tableau de stock en lecture, quantites mises en avant, badges compacts et modification en fenetre modale.
- Pharmacie: filtres depuis les indicateurs, en-tete de tableau fixe, recherche et tri, actions de statut et de suppression regroupees dans un menu.

### Fixed
- Pharmacie: conservation des valeurs saisies et reouverture du bon article apres un echec d enregistrement.
- Pharmacie: activation/desactivation limitee au statut et a la caserne active, sans reecriture du stock ou des autres reglages.

## [1.6.0] - 2026-10-31

### Changed
- Reception pharmacie: retrait de la note et de l option de nouvelle commande de reference du formulaire; la reception conserve la reference existante.
- Pharmacie: page Reception de commande et entree dediee dans le menu, formulaire retire de la page Sorties.
- Reception pharmacie: quantites et stocks previsibles alignes, recapitulatif par unite, recherche refermee apres selection et validation des quantites avant enregistrement.
- Pharmacie: bouton Ajouter un article ouvrant un formulaire en fenetre modale, avec fermeture, annulation et ouverture automatique en cas d erreur d enregistrement.

## [1.5.1] - 2026-10-31

### Fixed
- Premiere connexion: repli sur le role du compte lorsque le role de caserne est vide.
- Refus d acces gestionnaire: message explicite et trace `no_manager_access`, avec confirmation lorsque le mot de passe a bien ete change.
- Changement de mot de passe: verification de l enregistrement et conservation de l IP client dans le journal de connexion.

## [1.5.0] - 2026-07-31

### Added
- Pharmacie:
  - notifications `warning` lorsque le stock atteint un seuil surveille
  - notifications `critique` lorsque le stock passe sous le seuil configure
  - anti-doublon par article et niveau d alerte
- Audit:
  - journaux separes pour les connexions et les ouvertures QR
  - filtres et export CSV propres au journal QR
  - distinction entre IP client et IP du reverse proxy

### Changed
- Les connexions et les ouvertures QR utilisent le meme resolveur d IP client derriere proxy.
- Les notifications pharmacie affichent un niveau visuel warning ou critique.
- Les emails de seuil pharmacie utilisent un gabarit detaille avec article, stock disponible et seuil configure.

### Database
- Ajout de la migration `042_separate_qr_ip_and_pharmacy_alerts.sql`.
- Ajout de `qr_access_logs.proxy_ip_address` et de `pharmacy_stock_alert_states`.

## [1.4.1] - 2026-07-30

### Added
- Notifications:
  - ajout d un seuil configurable par caserne pour les rappels d anomalies connues
  - le premier signalement reste immediat, puis un rappel est envoye a chaque multiple du seuil
- Verifications:
  - ajout d une frequence par vehicule: `1 fois par jour` ou `matin et soir`

### Changed
- Historique mensuel:
  - calcul de couverture par poste et par creneau selon la frequence du vehicule
  - une garde de 24 h couvre matin et soir; une garde de 12 h couvre uniquement son creneau
- Emails d anomalies:
  - les occurrences intermediaires d une anomalie connue ne generent plus de mail
  - le rappel indique le numero, l engin, le controle, le nombre de remontees et la date initiale

### Database
- Ajout de la migration `041_add_verification_frequency.sql`.
- Ajout de `vehicules.verification_frequency`.

## [1.4.0] - 2026-07-30

### Added
- Notifications:
  - ajout de groupes de notification independants des roles, avec gestion des membres
  - ciblage des groupes dans les regles generales et les regles propres a chaque engin
- Anomalies:
  - ajout d un historique des occurrences pour regrouper les remontees successives d un meme probleme actif
  - affichage des dates de premiere et derniere remontee, du nombre d occurrences et de leur detail
- Securite:
  - journalisation des ouvertures de QR Codes avec date, module, engin, identite connue, IP et navigateur
  - consultation des ouvertures QR dans l audit de securite
  - compteur visible, indication de la caserne et diagnostic en cas d indisponibilite du journal QR
- Parc et materiel:
  - ajout du glisser-deposer pour reordonner les zones d un meme niveau
  - ajout d un reglage par engin pour activer ou suspendre les verifications

### Changed
- Gestion utilisateurs:
  - formulaire de creation restructure avec libelles et messages d erreur par champ
  - conservation des valeurs, des casernes et des roles lorsqu une creation est refusee
- Verification terrain:
  - les engins dont les verifications sont suspendues sont exclus du formulaire mobile et des objectifs journaliers
- Anomalies:
  - une nouvelle non-conformite sur le meme engin, poste et controle alimente l anomalie active existante
  - liste compacte avec indicateurs de priorisation et panneau de traitement repliable

### Fixed
- Notifications email:
  - correction du ciblage email lorsqu aucune preference personnelle n a encore ete enregistree
  - un utilisateur cible reste destinataire lorsqu il est aussi l auteur de la verification
  - clarification de la double activation requise entre le canal de notification et le transport email
  - journalisation serveur des notifications sans destinataire et des echecs du transport email
  - email d anomalie enrichi avec engin, poste, declarant et detail des controles non conformes
- Gestion utilisateurs:
  - correction d une double declaration JavaScript qui invalidait les interactions de la page

### Database
- Ajout de la migration `040_prepare_v14_features.sql`.
- Ajout de `vehicules.verification_active`.
- Ajout des tables `anomaly_occurrences`, `notification_groups`, `notification_group_members` et `qr_access_logs`.

## [1.3.0] - 2026-07-28

### Added
- Notifications des anomalies:
  - ajout d un ciblage des destinataires par vehicule, par role et par personne
  - heritage automatique de la regle generale lorsqu aucun ciblage personnalise n est defini
- Verifications terrain:
  - ajout du choix entre une garde de 12 h et une garde de 24 h sous le nom du verificateur
  - une verification en garde de 24 h couvre les creneaux du matin et du soir

### Fixed
- Parc et materiel:
  - affichage de la quantite attendue directement dans la liste recapitulant le materiel d un engin
- Historique des verifications:
  - exclusion des postes sans controle actif du nombre de postes attendus par jour
  - affichage du detail des postes pris en compte dans le calcul quotidien

## [1.2.1] - 2026-07-27

### Changed
- Deploiement:
  - ajout de couleurs contextuelles dans le script de mise a jour pour distinguer les etapes, avertissements, erreurs et succes
  - desactivation automatique des couleurs hors terminal interactif ou lorsque `NO_COLOR` est defini

## [1.2.0] - 2026-07-27

### Added
- Healthcheck:
  - ajout d une page d etat lisible dans le navigateur avec statut application, base, email, version et temps de reponse
  - ajout des formats explicites `?format=html` et `?format=json` pour fiabiliser les moniteurs
- Deploiement:
  - ajout d un script de mise a jour Docker avec sauvegarde, controle Git, migrations et attente du healthcheck
  - persistance du dossier `backups` sur l hote Docker
- Notifications des anomalies:
  - ajout d un evenement lors de la creation automatique d anomalies apres une verification non conforme
  - ciblage configurable par groupes de roles et par utilisateurs precis dans chaque caserne
  - notification directe de la personne a laquelle une anomalie est affectee

### Changed
- Historique des verifications:
  - calcul de conformite mensuelle base sur la couverture quotidienne de chaque couple engin + poste
  - une journee atteint 100% uniquement lorsque tous les postes attendus ont ete verifies au moins une fois
  - plusieurs verifications du meme poste dans une journee ne comptent qu une seule fois dans la couverture

### Security
- Healthcheck:
  - masquage des erreurs internes de base de donnees hors mode debug

## [1.1.0] - 2026-07-27

### Changed
- Gestion des verifications:
  - saisie du materiel clarifiee avec libelles, position et champs conditionnels
  - materiel regroupe par emplacement avec edition repliee et filtres
  - duplication rapide et conservation optionnelle du poste, de l emplacement et du type
  - validation renforcee des quantites et des seuils de mesure

### Security
- Docker:
  - suppression des identifiants MariaDB codes en dur dans Compose
  - restriction des ports web et phpMyAdmin a l interface locale
  - desactivation de phpMyAdmin par defaut via un profil dedie
  - exclusion de tous les fichiers d environnement du contexte de build
  - activation de `no-new-privileges` et de la rotation des logs conteneurs

### Fixed
- Docker:
  - restauration du healthcheck PHP autonome, sans dependance a la commande `curl`

## [1.0.1] - 2026-07-03

### Added
- Pharmacie:
  - ajout d une annulation de sortie reservee a l administrateur plateforme, avec reintegration automatique du stock et trace d audit.

### Fixed
- Pharmacie:
  - protection du formulaire mobile contre les doubles soumissions de sortie de stock.

## [1.0.0] - 2026-05-28

### Added
- Premiere version stable de VerifApp apres le cycle `1.0.0-rc`.
- Stabilisation des modules verification terrain, backoffice, anomalies, pharmacie, inventaires, notifications, multi-caserne, audit securite, backup/restore et documentation d exploitation.

### Changed
- Alignement du workflow de release et de packaging sur la version stable `1.0.0`.
- Conservation du menu carburant en mode apercu pour rendre visible le futur module sans activer de saisie metier.

### Security
- Ajout d une protection CSRF globale sur les actions `POST`.
- Suppression de la dependance aux QR codes generes par service tiers pour eviter d exposer les liens invites contenant des tokens.

### Fixed
- Parc & materiel:
  - correction de l edition d un materiel de type presence ou mesure lorsque la base renvoie une valeur decimale comme `2.00`
  - prise en charge des decimales avec point ou virgule pour les seuils de mesure

## [1.0.0-rc.16] - 2026-05-20

### Added
- Historique des verifications:
  - ajout d une suppression directe d une verification depuis la liste, reservee a l administrateur plateforme

### Changed
- Historique des verifications:
  - la suppression nettoie les anomalies et lignes associees dans une transaction avant de supprimer la session

## [1.0.0-rc.15] - 2026-05-20

### Fixed
- Verification terrain:
  - le tri des zones respecte maintenant toute l arborescence parent/enfant pour eviter de melanger des emplacements portant le meme nom mais situes dans des parents differents
- Historique des verifications:
  - le detail d une verification reapplique le meme tri arborescent que le formulaire terrain

## [1.0.0-rc.14] - 2026-05-20

### Fixed
- Verification terrain:
  - le bouton `Nouvelle verification` apres enregistrement renvoie maintenant vers la liste des engins terrain au lieu de la page vitrine

## [1.0.0-rc.13] - 2026-05-20

### Added
- Parc & materiel:
  - ajout d une position d affichage configurable sur les zones d engin
  - conservation de la position des zones lors de la duplication d un vehicule

### Changed
- Verification terrain:
  - les zones suivent maintenant l ordre arborescent configure dans la fiche engin
- Parc & materiel:
  - le champ d ordre des zones est renomme `Position terrain` et affiche un badge `Pos. X` pour rendre son usage plus clair

## [1.0.0-rc.12] - 2026-05-19

### Fixed
- Notifications backoffice:
  - le lien `Ouvrir` marque maintenant la notification comme lue avant navigation
  - le bouton `Tout marquer lu` utilise une action AJAX avec rechargement de la cloche
  - fiabilisation du marquage global des notifications lues cote base de donnees

## [1.0.0-rc.11] - 2026-05-19

### Added
- Gestion utilisateurs:
  - ajout des champs `nom`, `prenom` et `login`
  - generation automatique du login a la creation: initiales du prenom + nom
  - gestion automatique des doublons de login avec suffixe numerique
  - connexion gestionnaire possible avec login ou email

## [1.0.0-rc.10] - 2026-05-18

### Changed
- Module pharmacie:
  - le formulaire terrain de sortie trie maintenant les articles par nombre de sorties sur les 6 derniers mois avant la date de derniere sortie

## [1.0.0-rc.9] - 2026-05-18

### Added
- Module pharmacie:
  - ajout d un parametrage par article pour activer ou non le warning lorsque le stock est exactement au seuil
  - ajout de la colonne `Surv. seuil` dans la gestion des articles

### Changed
- Module pharmacie:
  - les warnings au seuil sont desactives par defaut pour reduire le bruit operationnel
  - le compteur `Au seuil` et le filtre `Warnings uniquement` ne tiennent compte que des articles explicitement surveilles au seuil
  - ajustement de la mise en page du tableau des articles pour garder les actions visibles

## [1.0.0-rc.8] - 2026-05-18

### Added
- Module pharmacie:
  - ajout du tri cliquable sur les colonnes des articles existants
  - ajout d un filtre stock: tous, alertes, warnings, alertes + warnings
  - conservation du champ de recherche rapide avec combinaison recherche + filtre

## [1.0.0-rc.7] - 2026-05-18

### Changed
- Module pharmacie:
  - distinction visuelle entre les articles sous le seuil (alerte rouge) et les articles exactement au seuil (warning orange)
  - ajout du compteur `Au seuil` dans la page pharmacie et le dashboard
  - le filtre rapide inclut maintenant les alertes et les warnings au seuil

## [1.0.0-rc.6] - 2026-05-16

### Fixed
- Vue mensuelle matin/soir:
  - suppression de la dependance PHP `calendar` pour eviter une erreur interne sur les environnements Docker/prod qui ne fournissent pas `cal_days_in_month()`.

## [1.0.0-rc.5] - 2026-05-16

### Added
- Menu backoffice `Carburant` reserve pour le futur module de suivi de distribution carburant.

## [1.0.0-rc.4] - 2026-05-15

### Fixed
- Connexion gestionnaire:
  - affichage de la version applicative sur l ecran de connexion.
- Historique des verifications:
  - correction de la vue mensuelle matin/soir qui pouvait generer une erreur interne selon la configuration SQL du serveur.

## [1.0.0-rc.2] - 2026-04-29

### Fixed
- Generation des URLs publiques/QR en environnement reverse proxy:
  - detection HTTPS compatible `X-Forwarded-Proto` / `X-Forwarded-Host`
  - correction des liens QR qui passaient en `http` derriere Traefik
- Option de forçage HTTPS global:
  - ajout `APP_FORCE_HTTPS` pour redirection automatique vers HTTPS
- Harmonisation de la resolution d URL publique dans les ecrans BO (admin, dashboard, pharmacie, engins).

### Changed
- Documentation installation:
  - ajout de la recommandation `APP_URL=https://...` + `APP_FORCE_HTTPS=1` en reverse proxy.

## [1.0.0-rc.1] - 2026-04-22

### Added
- Outils d exploitation:
  - script de backup complet (`scripts/backup.php`)
  - script de restore complet (`scripts/restore.php`)
- Documentation v1:
  - `docs/ADMIN_GUIDE.md`
  - `docs/USER_GUIDE.md`
  - `docs/RUNBOOK_INCIDENT.md`
  - `docs/ONBOARDING_CASERNE.md`
  - `docs/ROLLBACK.md`
- Landing publique modernisee:
  - page vitrine `/` enrichie (fonctionnalites, captures, architecture, roadmap)
  - page `Fonctionnalites avancees` refondue
  - footer pro et navigation coherente

### Changed
- Durcissement application:
  - gestion centralisee des erreurs fatales avec code incident
  - mode debug global configurable en BO (`Parametres application`)
- Healthcheck enrichi:
  - ajout details `smtp` et `timezone`
- Login gestionnaire:
  - suppression du lien `Retour terrain` sur l ecran de connexion

## [0.19.2] - 2026-04-20

### Fixed
- Audit securite login:
  - les tentatives avant selection de caserne restent en `undefined` (pas de rattachement force a une caserne)
  - les audits caserne incluent bien les evenements `undefined` des utilisateurs rattaches a la caserne
  - affichage explicite `undefined` dans la vue globale
- Permissions administration:
  - suppression du contournement legacy qui donnait `users.manage` au role `responsable_materiel`
  - acces au module Administration de nouveau strictement controle par les permissions du role

## [0.19.1] - 2026-04-18

### Added
- Notifications email:
  - configuration SMTP complete dans `Parametres application` (transport, host, port, securite, auth, user/pass, timeout)
  - bouton d envoi de mail de test depuis l administration
  - details d erreur plus explicites sur les echecs d envoi
- Notifications sorties pharmacie:
  - emails formates en HTML (multipart texte + HTML)
  - tableau detaille des lignes sorties (article, quantite, commentaire)
  - affichage explicite du nom de la caserne dans le contenu

### Changed
- Canal email:
  - prise en charge `mail()` PHP ou SMTP direct selon les reglages
  - conservation du mot de passe SMTP existant si le champ reste vide lors de la sauvegarde
- Documentation:
  - mise a jour README + exemples d environnement pour la configuration notifications email

### Fixed
- Notifications:
  - correction de l envoi sur evenement `pharmacy.output.created` avec rendu detaille
- Utilisateurs:
  - prevention du crash sur collision d email (retour erreur geree au lieu d erreur fatale SQL)

## [0.19.0] - 2026-04-17

### Added
- Notifications:
  - activation du canal email (en plus de la cloche in-app)
  - preferences utilisateur par evenement: `Cloche (in-app)` et `Email`
  - nouveaux reglages `.env` pour l envoi email:
    - `NOTIFICATIONS_EMAIL_ENABLED`
    - `NOTIFICATIONS_EMAIL_FROM`
    - `NOTIFICATIONS_EMAIL_FROM_NAME`

### Changed
- Parametres notifications:
  - libelles canal clarifies (`Canal principal dans l interface backoffice` / `Canal email (serveur SMTP requis)`)
- Alerte d expiration de session:
  - popup plus visible (centre haut, contraste renforce, actions `Fermer` / `Se reconnecter`)

### Fixed
- Expiration session:
  - correction du seuil d expiration (`>=` au lieu de `>`) pour eviter la prolongation a la minute exacte.

## [0.18.1] - 2026-04-15

### Added
- Configuration engin (materiel):
  - recherche instantanee dans la liste des materiels (libelle, poste, zone, type)
  - filtre par zone pour afficher uniquement le materiel d une zone cible

### Changed
- UX configuration engin:
  - recherche texte + filtre zone combinables sans rechargement de page

## [0.18.0] - 2026-04-15

### Added
- Notifications (jalon):
  - centre de notifications (cloche) dans le backoffice
  - historique des notifications
  - parametres notifications (application/caserne)
  - preferences utilisateur dans `Mon compte` (abonnements par type)

### Changed
- Parametres application:
  - ajout du reglage `Fuseau horaire global` (IANA)
  - application du fuseau cote PHP et SQL session pour harmoniser les heures
- Configuration engin:
  - arborescence zones repliée par defaut au chargement

### Fixed
- Zones engin:
  - apres enregistrement, l arborescence ne se redeplie plus automatiquement

## [0.17.3] - 2026-04-15

### Added
- Parametres application:
  - nouveau reglage `Fuseau horaire global` (IANA) pour aligner les horodatages de l application

### Changed
- Horodatage global:
  - application du fuseau choisi cote PHP et sur la session SQL (dates/heure coherentes)
- Configuration engin:
  - arborescence des zones repliée par defaut au chargement

### Fixed
- Zones engin:
  - apres enregistrement d une zone, la page ne redeplie plus automatiquement toute l arborescence

## [0.17.2] - 2026-04-15

### Added
- Configuration engin (zones):
  - vue arborescente repliable par niveaux pour mieux lire les structures longues
  - bouton `+` par zone pour creer directement une sous-zone au bon endroit via modale

### Changed
- Edition des zones:
  - actions `Enregistrer` / `Supprimer` alignees et stabilisees pour eviter les glitches visuels
  - prevention des selections de parent invalides (descendance)

## [0.17.1] - 2026-04-14

### Changed
- Configuration vehicules:
  - remplacement des formulaires bas de page par une barre d actions de selection au-dessus du tableau (`Activer`, `Desactiver`, `Dupliquer`, `Supprimer`)
  - passage de la duplication en modale, pour une saisie plus claire

### Fixed
- Suppression vehicule:
  - blocage de la suppression simple d un vehicule actif (passage en inactif obligatoire avant suppression)
  - correction d affichage de la fleche du menu `Supprimer / Supprimer tout`

## [0.17.0] - 2026-04-14

### Added
- Racine publique:
  - nouvelle page vitrine projet sur `/` (sans exposition de liens operationnels)
  - lien externe vers le projet GitHub
- Pharmacie:
  - nouveau sous-menu `Statistiques`
  - nouvelle page dediee `manager_pharmacy/statistics` pour la consommation 12 mois
  - conservation des indicateurs: total 12 mois, moyenne mensuelle, mois de pic, top articles

### Changed
- Flux terrain QR:
  - separation des routes `home/index` (vitrine) et `home/terrain` (entree terrain)
  - redirection QR verification vers `home&action=terrain`
- Pharmacie:
  - page `Sorties` recentree sur l operationnel (filtres, synthese, reception, acquittement)
  - bloc statistiques retire de `Sorties` et deplace dans la page dediee

### Fixed
- Pages d acces refuse:
  - suppression des exemples d URL QR affiches publiquement sur la page `field denied`

## [0.16.9] - 2026-04-11

### Added
- Pharmacie (sorties):
  - nouveau bloc `Reception de commande` en saisie libre (mode multi-lignes)
  - recherche article + ajout rapide + quantite recue par ligne
  - option `Marquer comme nouvelle commande de reference` a la validation

### Changed
- Reception commande:
  - abandon du mode pre-rempli uniquement depuis la synthese des sorties
  - passage a un mode de saisie manuelle adapte au reel terrain (ecarts stock/sorties possibles)

### Fixed
- Flux reception:
  - mise a jour automatique du stock en `+ quantite recue`
  - tracabilite des receptions via mouvements `entree`

## [0.16.8] - 2026-04-11

### Added
- Pharmacie:
  - nouveau motif de sortie `Materiel perdu` dans le formulaire terrain
- BO Pharmacie:
  - exposition des indicateurs article `Sorties 6 mois` et `Derniere sortie`

### Changed
- Tri des articles pharmacie:
  - classement par usage recent (6 derniers mois) pour accelerer la saisie terrain
  - fallback alphabetique pour les articles sans sortie recente

### Fixed
- BO Pharmacie:
  - ajustement de mise en page de la table articles apres ajout des indicateurs de sorties

## [0.16.7] - 2026-04-11

### Added
- Pharmacie inventaire:
  - QR dedie `Inventaire mobile` dans `Administration -> Parametres application`
  - generation/regeneration token dedie inventaire
  - impression A4 de l affiche QR inventaire
  - message imprime QR inventaire configurable par caserne
- Inventaire (BO + terrain):
  - support des lignes `Materiel en trop (hors liste)`
  - migrations:
    - `028_create_pharmacy_inventory_module.sql`
    - `029_allow_inventory_extra_lines.sql`

### Changed
- Inventaire terrain (UX mobile):
  - passage en inventaire complet: quantite obligatoire pour tous les articles actifs
  - progression sticky en tete (`x / total`)
  - filtre rapide `Tous / A saisir`
  - cartes allegees pour lecture/saisie plus rapide
  - commentaires d ecart replis par defaut
- Inventaire BO:
  - ajout du bloc `Materiel en trop (hors liste)` pour les ecarts non references

### Fixed
- Acces inventaire mobile:
  - compatibilite token dedie inventaire + fallback token pharmacie

## [0.16.6] - 2026-04-10

### Added
- Dashboard gestionnaire (module verifications):
  - nouvel indicateur `Taux de verification du mois (jusqu a hier)`
  - calcul de couverture des creneaux `matin/soir` du 1er du mois a J-1 (jour en cours exclu)
  - affichage detaille `creneaux couverts / attendus`

### Changed
- Dashboard:
  - regroupement visuel des KPIs par module (`Anomalies`, `Verifications`, `Pharmacie`) pour une lecture plus claire

### Fixed
- Couleur des cartes d alerte:
  - passage en vert automatique quand la valeur est a `0` (anomalies ouvertes, non conformes, alertes stock)
  - maintien en rouge uniquement lorsqu une alerte est presente

## [0.16.5] - 2026-04-10

### Added
- Sorties pharmacie (backoffice):
  - acquittement des sorties (`Acquitter` / `Prise en compte`)
  - marquage `Commande passee` (horodatage + auteur + note optionnelle)
  - synthese des sorties depuis la derniere commande pour preparation reappro
  - migration `027_add_pharmacy_ack_and_orders.sql`

### Changed
- Filtres sorties pharmacie:
  - ajout du filtre `Acquittement` (`A acquitter`, `Deja acquittees`, `Toutes`)
  - filtre par defaut positionne sur `A acquitter`

### Fixed
- Suivi pharmacie:
  - meilleure lisibilite de l etat de prise en compte dans la liste des sorties

## [0.16.4] - 2026-04-10

### Added
- Sortie pharmacie terrain:
  - option `Autre (hors liste)` deplacee en fin de liste de selection
  - support DB des sorties hors liste via migration `026_allow_free_label_outputs.sql`

### Changed
- Sortie pharmacie terrain:
  - pour `Autre`, la quantite n est plus saisie (forcee a `1`)
  - commentaire rendu obligatoire avec minimum 5 caracteres

### Fixed
- Gestion d erreur:
  - message explicite si la migration `026` n est pas appliquee (au lieu d un message generique)

## [0.16.3] - 2026-04-10

### Added
- Parametres application:
  - bouton `Imprimer A4` sur les QR `Verification terrain` et `Sortie pharmacie`
  - generation d une affiche d impression A4 portrait (QR grand format + lien)

### Changed
- BO Pharmacie (stock):
  - ajout d un acces rapide vers le formulaire terrain de sortie materiel (lien tokenise + caserne)
  - ouverture en nouvel onglet pour usage direct terrain

### Fixed
- Navigation BO Pharmacie:
  - clarification du rappel de lien pour eviter la confusion avec l historique des sorties

## [0.16.2] - 2026-04-10

### Added
- Backoffice:
  - vrai bouton `Retour` visible dans la banniere (remplace le lien discret)
  - sous-menu `Pharmacie` dans la navigation gauche (`Stock`, `Sorties`)
- Pharmacie:
  - migration `025_add_pharmacy_output_reason_requirement.sql`
  - nouveau parametre article `motif_sortie_obligatoire`
  - filtre rapide `Voir erreurs uniquement` sur la liste des articles

### Changed
- Sortie pharmacie terrain (QR):
  - selection article optimisee smartphone: recherche live + ajout direct en ligne
  - champ `Motif` masque quand non requis pour l article
  - champ `Motif` obligatoire quand l article l exige
  - numero d intervention obligatoire si motif = `utilise`
- Stock pharmacie:
  - sorties autorisees meme si stock insuffisant (stock negatif possible)

### Fixed
- Navigation:
  - parcours plus lisible sur les pages avec retour (bouton explicite)

## [0.16.1] - 2026-04-10

### Added
- Pharmacie:
  - champ de recherche instantanee sur `Articles existants` (filtre local par nom, sans rechargement)
  - compteur dynamique des lignes visibles apres filtrage

### Changed
- Configuration engin:
  - remplacement des encarts d aide repetitifs du mode `Presence (check)` par un bouton info `i`
  - aide contextualisee via popover cliquable (desktop + mobile), plus compacte
  - interaction popover amelioree (fermeture au clic exterieur, un seul ouvert)

## [0.16.0] - 2026-04-07

### Added
- UX mobile terrain V2 (par caserne):
  - nouveaux parametres `manager_admin/settings`:
    - densite mobile (`normal` / `compact`)
    - barre de progression fixe
    - brouillon automatique
    - duree de conservation du brouillon (heures)
    - aide champs manquants (scroll + surlignage)
- Brouillon terrain intelligent:
  - sauvegarde locale auto (`localStorage`) et reprise dans le meme creneau (matin/soir)
  - isolation par contexte: caserne + vehicule + poste + verificateur (compte ou nom saisi)
  - affichage du temps restant avant expiration du brouillon
- Zones:
  - migration `024_allow_same_zone_name_in_different_branches.sql` pour autoriser les memes noms de zone sur des branches differentes de l arbre.

### Changed
- Terrain:
  - mode `Presence` simplifie en reponse forcee `Present / Manquant`
  - quantite attendue re-affichee dans le libelle (ex: `2 Biseptine`)
  - commentaire global deplace en fin de formulaire
  - passe visuelle mobile (cartes allegees, progression plus lisible, etats repondu/manquant plus clairs)
- Configuration engin:
  - `Presence (check)` accepte de nouveau une quantite attendue (entier > 0)
  - aide explicite sur la hierarchie de zones (`Cellule > Sac PS > Sacoche rouge`)

### Fixed
- Zones:
  - correction du blocage sur les sous-zones homonymes (ancienne contrainte unique trop stricte)
  - message d erreur plus explicite en cas de doublon au meme niveau
- Validation terrain:
  - suppression du faux positif de non-reponse en mode presence
  - detection des controles incomplets plus fiable avant enregistrement

## [0.15.1] - 2026-04-05

### Changed
- Compte / securite:
  - changement du mot de passe depuis `Mon compte` via modal (plus ergonomique)
  - flux connecte: l ecran dedie `change_password_form` redirige vers `Mon compte`
  - gestion des erreurs/succes de changement de mot de passe integree a `Mon compte`
- Navigation caserne:
  - selecteur de caserne masque quand une seule caserne est accessible
  - affichage sidebar simplifie en mode mono-caserne

### Fixed
- Modal mot de passe:
  - les messages d erreur sont maintenant visibles directement dans la modal
- Isolation caserne:
  - un admin caserne ne voit plus les comptes `admin` plateforme
  - controle d acces renforce sur la fiche utilisateur `manager_users/show`

## [0.15.0] - 2026-04-05

### Added
- Utilisateurs:
  - nouvelle page dediee `Fiche utilisateur` (`manager_users/show`) pour l edition complete d un compte
  - actions groupees sur la liste des comptes:
    - activation en masse
    - desactivation en masse
    - changement de mot de passe en masse via modal
  - recherche rapide `nom / email` sur la liste comptes
  - confirmation forte de suppression definitive (modal + saisie `SUPPRIMER`)
- Multi-caserne / roles:
  - role local par caserne stocke dans `utilisateur_casernes.role_code`
  - support du role effectif par caserne en session manager et acces terrain
  - gestion de caserne prioritaire utilisateur (selection par defaut a la connexion)
- Base de donnees:
  - migration `023_add_role_to_user_caserne_membership.sql`

### Changed
- Gestion des comptes:
  - separation explicite entre:
    - role plateforme
    - role local par caserne
  - compte `admin` plateforme verrouille en edition (role systeme)
  - suppression utilisateur rendue definitive (au lieu de simple desactivation)
- Navigation utilisateurs:
  - la liste reste compacte; la fiche d edition n est plus affichee sous le tableau
  - ouverture fiche via clic ligne ou bouton `Ouvrir fiche`
- Securite perimetre caserne:
  - un administrateur de caserne ne voit et ne gere que les comptes de sa caserne active
  - les comptes admin plateforme sont masques pour les admins caserne
  - creation/edition limitees a la caserne active pour les admins caserne

### Fixed
- Suppression compte:
  - gestion robuste des references historiques (`verifications.utilisateur_id`, `anomalies.assigne_a`)
    pour eviter les erreurs de contrainte selon les schemas
- Auth multi-caserne:
  - coherences de role/session renforcees entre connexion, selection caserne et controles d acces

## [0.14.1] - 2026-04-03

### Added
- Pharmacie:
  - nouvelle migration `021_group_pharmacy_outputs.sql` pour ajouter `sortie_ref` sur les mouvements
  - historique des sorties regroupe par session de sortie (plusieurs articles en un enregistrement)
  - nouvelle page historique dediee avec filtres (`manager_pharmacy/outputs`)

### Changed
- Pharmacie:
  - tableau des articles aligne par colonnes fixes (`Nom`, `Unite`, `Quantite`, `Seuil`, `Etat`, `Action`)
  - libelles clarifies (`Stock` -> `Quantite`) et saisie admin en nombres entiers
  - bloc "Dernieres sorties" limite aux 10 dernieres sorties groupees + lien "Voir tout + filtres"
  - declarant obligatoire sur le formulaire terrain de sortie stock
  - menu sidebar: suppression du doublon "Mon compte" (garde uniquement le bouton bas)
  - activation du menu "Pharmacie" sur toutes les routes `manager_pharmacy/*`

### Fixed
- Pharmacie:
  - logique des alertes stock corrigee:
    - ignore les articles inactifs
    - ignore les seuils nuls/non renseignes
    - alerte uniquement si `quantite < seuil`
  - validation serveur entiers uniquement (admin + terrain) pour eviter les incoherences `0.5`
  - normalisation de saisie (`15,00` / `15.00`) acceptee si la valeur correspond a un entier

## [0.14.0] - 2026-04-03

### Added
- Verifications:
  - nouvelle vue mensuelle matin/soir (`verifications/monthly`) avec:
    - calendrier mensuel lisible
    - indicateurs globaux (volume, couverture, conformite)
    - detail journalier matin/soir
- Parametres application:
  - reglage par caserne de l heure de bascule matin/soir
    (`verification_evening_hour_caserne_{id}`)
  - valeur par defaut: `18h00`

### Changed
- Regle temporelle verifications:
  - `matin` = avant l heure configuree
  - `soir` = a partir de l heure configuree
- Flux QR vehicule terrain:
  - ecran postes simplifie (sans code poste, vehicule plus visible)
  - suppression de l etape numerotee et du retour vehicules en contexte QR engin
  - wording harmonise en `verification` (au lieu de `checklist`)
- Parc & materiel:
  - gestion du materiel recentree au niveau de l engin (zones + materiel sur la page engin)
  - suppression de la section globale `Materiel (controles)` de la page liste vehicules
  - libelles d action clarifies (`Configurer engin`, `Configurer zones & materiel`)

### Fixed
- Actions materiel:
  - redirections post-action (ajout/modification/suppression) maintenues sur la page de l engin cible
    pour eviter les allers-retours vers la page globale.

## [0.13.0] - 2026-04-02

### Added
- Parc vehicules:
  - fiche vehicule dediee (resume + QR engin)
  - ecran zones dedie par vehicule
  - duplication vehicule avec 3 niveaux:
    - vehicule seul
    - vehicule + zones
    - vehicule + zones + materiel
- QR terrain:
  - QR engin individuel (token par vehicule/caserne) avec actions:
    - generer / regenerer
    - supprimer
    - copier lien
    - ouvrir lien
    - imprimer QR (format A6)
- UI gestion parc:
  - tableau vehicules avec selection et actions de masse guidees
  - badges d etat QR engin (`Genere` / `Non genere`)

### Changed
- Vehicules:
  - creation/edition basees sur `type + indicatif` (construction nom automatique)
  - ouverture de la fiche vehicule en cliquant sur le nom
- Codes postes:
  - normalisation/validation stricte (majuscules, sans espaces, max 10 caracteres) front + back

### Fixed
- Suppression vehicule:
  - ajout du mode `Supprimer tout` (vehicule + zones + materiel + historique) en transaction
  - correction de suppression des hierarchies de zones (suppression feuilles -> parents)
  - garde-fou: `Supprimer tout` interdit si vehicule actif
- UX suppression:
  - split button (`Supprimer` direct + menu `Supprimer tout`)
  - confirmation danger dediee pour `Supprimer tout` (sans popup navigateur en doublon)

## [0.12.0] - 2026-04-01

### Added
- Multi-caserne:
  - migration `019_add_caserne_multitenant.sql` (tables `casernes`, `utilisateur_casernes`)
  - selection de caserne obligatoire a la connexion gestionnaire pour les comptes lies a plusieurs casernes
  - switch de caserne active depuis le shell backoffice
- Authentification:
  - nouvel ecran `manager_select_caserne.php`
  - controle d acces verificateur sur la caserne du lien QR
- Utilisateurs:
  - affectation multi-caserne depuis le CRUD utilisateurs (selection multiple)

### Changed
- Isolation des donnees par caserne:
  - scope `caserne_id` applique aux modules parc/materiel, verifications, anomalies et pharmacie
  - liens invites (terrain + pharmacie) incluent la caserne active
- Seed demo:
  - `001_demo_data.sql` compatible schema multi-caserne

## [0.11.1] - 2026-03-30

### Added
- Rien pour le moment.

### Fixed
- Checklist terrain:
  - correction du calcul de progression pour les controles `Check` (plus de comptage automatique au chargement)

## [0.11.0] - 2026-03-30

### Added
- Parametres applicatifs en base de donnees:
  - migration `018_create_app_settings.sql`
  - stockage des tokens QR (`field_qr_token`, `pharmacy_qr_token`) dans `app_settings`

### Changed
- Lecture des parametres sensibles:
  - priorite a `app_settings`, fallback sur `.env` si la table est absente/non migree
- Docker:
  - retour du montage `.env.docker` en lecture seule (plus besoin d ecriture runtime)
- Documentation:
  - base de connaissance QR mise a jour pour le stockage BDD et le depannage SQL

### Fixed
- Regeneration QR administration:
  - suppression de la dependance aux droits d ecriture du fichier `.env`
  - messages d erreur alignes sur les causes BDD (`settings_store_unavailable`, `settings_store_failed`)

## [0.10.3] - 2026-03-29

### Added
- Base de connaissance de depannage QR:
  - section README dediee aux erreurs de permissions `.env`
  - section DEPLOYMENT dediee au diagnostic et correctifs

### Changed
- Docker:
  - montage `.env.docker` en ecriture dans `docker-compose.yml` pour permettre la regeneration des tokens QR
- Parametres application:
  - message d aide detaille dans l interface en cas d erreur d ecriture `.env`

## [0.10.2] - 2026-03-29

### Added
- Rien pour le moment.

### Changed
- Roles et acces:
  - permissions du role `Administrateur` systeme affichees en grise et non modifiables
  - verrou backend pour refuser toute tentative de mise a jour des permissions du role systeme
- Docker/documentation:
  - montage `.env.docker` en ecriture dans `docker-compose.yml` pour permettre la regeneration QR
  - ajout d une base de connaissance de depannage (README + DEPLOYMENT)

### Fixed
- Parametres application (QR):
  - gestion defensive des permissions fichier `.env` pour eviter les warnings PHP
  - retour utilisateur propre `env_write_failed` en cas de droits insuffisants
  - message d aide detaille directement dans l interface administration

## [0.10.1] - 2026-03-29

### Added
- Rien pour le moment.

### Changed
- Parametres application (administration):
  - boutons `Generer/Regenerer lien + QR` pour verification terrain et pharmacie
  - regeneration = nouveau token, nouveau lien, nouveau QR
  - confirmation explicite avant regeneration (anciens liens/QR invalides)

## [0.10.0] - 2026-03-29

### Added
- Parametres application (administration):
  - generation des liens invites (terrain + pharmacie)
  - generation des QR codes associes directement depuis l administration

## [0.9.0] - 2026-03-29

### Changed
- Configuration des controles (manager):
  - nouveaux libelles metier du type de reponse: `Valeur`, `Check`, `Choix`
  - `Check` utilise le flux presence/absence
  - `Choix` utilise le flux fonctionnel/non fonctionnel
- Checklist terrain:
  - affichage adapte selon le type choisi:
    - `Check` => grosse case a cocher `Objet present`
    - `Choix` => `Fonctionnel / Non fonctionnel`
    - `Valeur` => saisie numerique avec seuils
- Backoffice:
  - detail verification integre au shell commun (menu lateral + bandeau)
  - nouvel espace `Mon compte` (profil + changement mot de passe)
  - menu `Administration` recentre sur le parametrage applicatif (roles/utilisateurs uniquement)
  - `Mon compte`: edition du profil (nom/email) et suppression du lien "retour dashboard"
  - changement de mot de passe accessible depuis `Mon compte` (plus reserve a la premiere connexion)
  - expiration de session gestionnaire configurable via `MANAGER_SESSION_TTL_MINUTES`
  - edition profil en mode `Editer` (lecture par defaut, champs activables a la demande)
  - ajout d un menu `Parametres application` dans `Administration`

### Fixed
- `Mon compte`:
  - correction du crash `Call to undefined method ManagerController::redirect()`

## [0.8.5] - 2026-03-28

### Added
- Rien pour le moment.

## [0.8.4] - 2026-03-28

### Added
- Rien pour le moment.

### Fixed
- Checklist terrain (controles mesure):
  - blocage des valeurs hors plage configuree (`min/max`) cote formulaire
  - validation serveur renforcée pour refuser l'enregistrement hors plage
- Vue anomalies:
  - filtre statut par defaut positionne sur `Actives (A traiter + En cours)`

## [0.8.3] - 2026-03-28

### Added
- Rien pour le moment.

### Changed
- Checklist terrain (controles statut/quantite):
  - suppression du choix `NA`
  - passage a 2 choix explicites: `Present` / `Absent`
  - commentaire obligatoire si `Absent`
- Controles quantite/mesure:
  - saisie et configuration passees en unites entieres (pas de decimales)

### Fixed
- Validation serveur de saisie alignee sur l'UI:
  - seules les valeurs `ok` et `nok` sont acceptees pour les controles statut/quantite
- Validation serveur des valeurs numeriques:
  - rejet des decimales pour les controles quantite/mesure

## [0.8.2] - 2026-03-28

### Added
- Rien pour le moment.

### Fixed
- Checklist terrain (controles quantite):
  - fusion de la quantite attendue avec le libelle article sur une seule ligne lisible mobile
  - suppression du bloc dedie "quantite attendue" pour eviter l'information en double

## [0.8.1] - 2026-03-28

### Added
- Rien pour le moment.

### Fixed
- Affichage de version:
  - priorite au fichier `VERSION` (release courante)
  - `APP_VERSION` utilise uniquement en fallback
  - suppression de la valeur figee `APP_VERSION=0.2.0` dans `.env.docker`

## [0.8.0] - 2026-03-28

### Added
- Backoffice shell unifie:
  - navigation laterale desktop
  - navigation mobile persistante
  - entete standardise avec actions communes
- Modularisation des vues gestionnaire via partials partages:
  - `public/views/partials/backoffice_shell_top.php`
  - `public/views/partials/backoffice_shell_bottom.php`

### Changed
- Ecrans backoffice migres vers le shell commun (PC + smartphone):
  - dashboard
  - administration
  - roles et acces
  - utilisateurs
  - anomalies
  - historique
  - pharmacie
  - configuration types
  - configuration vehicules

### Fixed
- Visibilite du module Administration alignee sur la permission `users.manage`:
  - bouton lateral masque pour les profils non autorises
  - acces direct a `/manager_admin/menu` protege avec la meme permission

## [0.7.1] - 2026-03-28

### Fixed
- Dashboard gestionnaire:
  - correction des liens invites (QR) pour utiliser l'hote public courant de la requete
  - fallback sur `APP_URL` si le contexte HTTP n'est pas disponible

## [0.7.0] - 2026-03-28

### Added
- Module roles et acces:
  - creation de roles (admin systeme non supprimable)
  - association des roles aux fonctionnalites manager
  - ecran dedie de gestion des permissions
- Module utilisateurs (CRUD):
  - creation de comptes
  - modification profil (nom, email, role, statut)
  - desactivation securisee (pas de suppression physique)
  - reset mot de passe avec changement obligatoire a la prochaine connexion
- Menu administration dedie avec navigation centralisee.

### Database
- Migration `017_create_roles_permissions.sql`.

## [0.6.0] - 2026-03-27

### Added
- Assignation des anomalies:
  - responsable assigne par anomalie (`assigne_a`)
  - action rapide "M'assigner cette anomalie"
  - filtres par assignation (y compris non assignees)
- Module pharmacie separe:
  - gestionnaire: CRUD articles stock (stock actuel, unite, seuil alerte)
  - terrain QR: declaration rapide des sorties de stock
  - declaration multi-articles en un seul formulaire
  - historique des mouvements de sortie
- Liens "acces invites" dans le dashboard gestionnaire:
  - verification terrain
  - sortie pharmacie
  - copie rapide des URLs QR

### Changed
- Vue anomalies gestionnaire simplifiee et plus lisible (cartes, badges, filtres).
- Statuts anomalies harmonises (`cloturee` consolidee vers `resolue`).
- Verification terrain:
  - pour les controles `quantite`, saisie simplifiee en `OK/NOK/NA`
  - la quantite attendue reste informative (pas de valeur obligatoire a saisir)
- Acces QR verification: retour en mode sans authentification obligatoire.
- UX pharmacie:
  - message de confirmation explicite apres enregistrement
  - formulaire masque apres succes avec action "nouvelle sortie"
  - backoffice pharmacie recompose pour une lecture plus claire.

### Database
- Migration `015_add_assignee_to_anomalies.sql`.
- Migration `016_create_pharmacy_module.sql`.

## [0.5.0] - 2026-03-27

### Added
- Controles quantitatifs et de mesure:
  - type de saisie `statut`, `quantite`, `mesure`
  - valeur attendue, unite, seuil minimum/maximum configurables
  - calcul automatique `OK/NOK` pour les saisies numeriques
- Sous-zones hierarchiques dans les engins (`zone parent > sous-zone`).

### Changed
- Administration materiel:
  - parametrage des champs quantitatifs/mesures dans le CRUD controles
  - affichage/contextualisation des champs selon le type de saisie
  - selecteur de zone avec chemin complet hierarchique
- Verification terrain:
  - saisie numerique pour les controles `quantite/mesure`
  - regroupement par chemin de zone hierarchique
- Detail/export des verifications:
  - affichage des valeurs relevees pour les controles non `statut`
  - affichage des chemins de zones hierarchiques.

### Database
- Migration `013_add_quantitative_controls.sql`.
- Migration `014_add_zone_hierarchy.sql`.

## [0.4.0] - 2026-03-25

### Changed
- Ergonomie administration refondue (gestionnaire):
  - navigation plus claire entre `Types & postes` et `Vehicules & zones`
  - listes avec recherche et filtres instantanes (types, postes, vehicules, zones, materiel)
  - section materiel en mode edition tableau plus lisible (entetes, actions alignees)
- Feedback UX en administration:
  - toasts succes/erreur auto-dismiss
  - etats de chargement sur boutons (`Ajout`, `Maj`, `Suppression`)
  - prevention du double-submit
  - confirmations de suppression homogenes

## [0.3.2] - 2026-03-25

### Changed
- Configuration Docker/documentation: suppression de `APP_VERSION` dans l'exemple d'environnement pour activer le versionning automatique via le fichier `VERSION`.
- Documentation de deploiement mise a jour pour recommander de ne pas fixer `APP_VERSION`.

## [0.3.1] - 2026-03-25

### Fixed
- Correction du filtrage dynamique en configuration materiel gestionnaire:
  - reconstruction visible des listes `postes` et `zones` selon le vehicule selectionne
  - comportement fiable sur navigateurs ou `hidden/disabled` sur `<option>` etait peu lisible

## [0.3.0] - 2026-03-25

### Added
- Compte administrateur initial sur installation vierge (`admin` / `admin`) avec changement de mot de passe obligatoire a la premiere connexion.
- Ecran dedie de changement de mot de passe gestionnaire.
- Separation de la configuration gestionnaire en 2 pages:
  - `Types d engins` (types + postes)
  - `Vehicules` (vehicules + zones + materiel)

### Changed
- Ergonomie de la grille materiel (controles): actions Modifier/Supprimer alignees sur chaque ligne.
- Filtrage dynamique dans la configuration materiel:
  - postes filtres selon le type du vehicule selectionne
  - zones filtrees selon le vehicule selectionne
- Messages d erreur de suppression plus explicites en cas de dependances metier (FK).

## [0.2.0] - 2026-03-24

### Added
- Authentification verificateur (optionnelle) avec session terrain.
- Nouvelle vue de connexion terrain (`field_login`) et logout verificateur.
- Migration `011_add_utilisateur_to_verifications.sql` pour tracer l'utilisateur de verification.
- Seed `003_verificateur_user.sql`.
- Affichage automatique de la version applicative via `VERSION` / `APP_VERSION`.
- Script de release `scripts/release.ps1` pour automatiser `VERSION + CHANGELOG`.

### Changed
- Parcours terrain mobile-first refondu (`home`, `postes`, `controles`, `verification_saved`).
- Checklist tactile: boutons OK/NOK/NA plus lisibles, progression live, CTA sticky.
- Saisie commentaire conditionnelle en NOK (UI).
- Auth terrain assouplie: acces QR sans login obligatoire (login verificateur reste disponible).
- Seeds utilisateurs rendus idempotents (`ON DUPLICATE KEY UPDATE`) pour reset credentials.

### Fixed
- Correction UX: etat visuel de selection OK/NOK/NA.
- Stabilisation de la migration hierarchique des controles avec donnees historiques.

## [0.1.0] - 2026-03-24

### Added
- Separation fonctionnelle en 2 espaces:
  - `terrain` (acces QR, verification mobile)
  - `gestionnaire` (auth, dashboard, pilotage)
- Workflow complet de verification:
  - formulaire POST
  - creation `verifications` + `verification_lignes`
  - creation d'anomalie automatique sur `NOK`
- Espace gestionnaire:
  - historique filtre des verifications
  - detail verification
  - export imprimable/PDF
  - suivi des anomalies (filtres + mise a jour statut/priorite)
- CRUD gestionnaire:
  - vehicules
  - postes
  - controles
  - zones (hierarchie par vehicule)
- Base de donnees:
  - migration `007_create_anomalies.sql`
  - migration `008_create_utilisateurs.sql`
  - migration `009_create_zones.sql`
  - migration `010_link_controles_to_vehicle_zone.sql`
  - seed `002_manager_user.sql`

### Changed
- Routing principal normalise vers `index.php?controller=X&action=Y` avec compatibilite legacy.
- Validation metier renforcee pour eviter les incoherences `vehicule/poste`.
- Hierarchie metier formalisee:
  - type d'engin -> engins
  - engin -> zones + postes compatibles
  - controle lie a `vehicule + poste + zone`

### Fixed
- Correction d'un conflit Git dans `README.md`.
- Correction du crash si la table `anomalies` est absente (mode degrade).
- Correction migration `010` pour remapper les historiques (`verification_lignes`) avant suppression des anciens controles.
