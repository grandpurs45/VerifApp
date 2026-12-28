# Roadmap VerifApp

Mise a jour: 28 decembre 2026. Derniere version: **1.12.0**.

Cette roadmap distingue les fonctions livrees et les pistes non planifiees.
Le [changelog](../CHANGELOG.md) reste la reference
pour le contenu exact de chaque version. Aucune date ni version future n est
engagee tant que son perimetre n a pas ete valide.

## Derniere Livraison - v1.12.0

- Repartition des materiels par poste dans la fiche et la configuration vehicule.
- Controles actifs et materiels inactifs separes, totaux, postes vides visibles et
  affectations hors configuration signalees.
- Une ligne compte pour un controle, independamment de sa quantite attendue.
- Consultation uniquement: aucune modification des gardes, statistiques,
  affectations ou protections anti-envoi multiple. Pas de nouvelle migration.
- Tests de comptage, isolation des vehicules/casernes, echappement et rendu mobile.

## Livraison Precedente - v1.11.1

- Rattrapage de couverture des anciens postes non reconnus apres changement de
  type, uniquement en cas de correspondance unique dans le meme engin/caserne.
- Priorite aux correspondances deja etablies; aucun changement des gardes,
  compteurs bruts ou donnees historiques. Pas de nouvelle migration.
- Tests des anciens doublons 24 h, des nouvelles gardes, des jours vides, des
  cas ambigus et de l isolation des casernes; verification MariaDB en mode strict.

## Livraison Precedente - v1.11.0

- Formulaire de verification en deux etapes: identite obligatoire, choix explicite
  de la garde (24 h, 12 h jour, 12 h nuit), puis saisie du materiel.
- Retour a l identite sans perte des reponses, conservation des brouillons et de
  la protection contre les envois multiples.
- Creneau jour/nuit enregistre et utilise par les statistiques mensuelles,
  annuelles et publiques (migration 048). Anciennes gardes conservees avec leur
  classement historique selon l heure.
- Libelles de garde simplifies: 24 h, 12 h jour ou 12 h nuit.
- Nouvelle page d accueil et presentation des modules, navigation mobile,
  captures de demonstration agrandissables, sans faux indicateurs en direct.

La migration 048 est requise. Recharger les formulaires ouverts avant la mise a
jour; consulter le [guide de mise a niveau](../README.md#mise-a-niveau-vers-v1110).

## Capacites deja disponibles

- Verifications mobiles par QR, mesures tactiles, seuils et brouillons.
- Frequence par engin, gardes de 24 h, planning mensuel, graphique annuel et
  comparaison d annees; suivi public revocable par caserne.
- Anomalies regroupees par occurrences, notifications ciblees et rappels,
  affectation, resolution et historique horodate des traitements.
- Pharmacie: stock, seuils et notifications, sorties, receptions et inventaires.
- Configuration des types, postes, zones et materiels; duplication d engins avec
  zones et materiels; changement d identite et de type sans perdre l historique.
- Multi-casernes, permissions, groupes de notifications, journaux connexions/QR,
  sauvegardes, migrations et script de mise a jour de production.

## Historique Des Livraisons

### v1.4.0
- groupes de notifications independants des roles
- routage des anomalies par groupe, role ou utilisateur
- emails d anomalies detailles
- regroupement des anomalies actives et historique des occurrences
- activation des verifications par engin
- ordre des zones par glisser-deposer
- formulaire de creation utilisateur plus robuste
- journal des ouvertures QR

### v1.4.1
- rappels d anomalies connues selon un seuil configurable
- frequence de verification quotidienne ou matin et soir par vehicule
- couverture mensuelle par poste et par creneau
- prise en compte des gardes de 24 h sur les deux creneaux

### v1.5.0
- journaux connexions et QR separes
- filtres et export CSV dedies au journal QR
- IP client distinguee de l IP reverse proxy
- notifications pharmacie aux seuils warning et critique avec anti-doublon
- emails de seuil pharmacie detailles

### v1.5.1
- repli sur le role du compte lorsque le role de caserne est vide
- message et journal explicites pour les refus d acces gestionnaire
- verification de l enregistrement du mot de passe et conservation de l IP client
- tests de regression du changement de mot de passe initial

### v1.6.0
- formulaire d ajout d article pharmacie en fenetre modale
- page et menu dedies a la reception de commandes pharmacie
- stock prevu apres reception et recapitulatif par unite
- interface de reception adaptee au mobile
- reception simplifiee sans note ni modification de commande de reference

### v1.7.0
- stock pharmacie en lecture avec modification a la demande
- filtres depuis les indicateurs et actions secondaires regroupees
- interface adaptee au mobile et en-tete de tableau fixe sur desktop
- conservation de la saisie apres un refus d enregistrement
- changement de statut isole du stock, avec test de regression

### v1.8.0
- mesures terrain par curseur tactile avec valeur en lecture seule
- echelle et pas par materiel, independants des seuils de conformite
- option de non-conformite a egalite avec le seuil minimum
- conservation de la configuration lors des duplications et reprise des brouillons
- correction du tri des zones dans le detail et l export des verifications
- tests de regression des mesures, de leur enregistrement et du detail historique

### v1.8.1
- mails de suivi d anomalie detailles, homogenes avec les signalements
- encodage MIME protegeant les balises HTML pendant le transport
- tests de restitution du contenu et de respect de la caserne active

### v1.9.0
- rubrique Configuration dediee aux verifications avec Types & postes et Vehicules & materiel
- navigation adaptee au desktop et au mobile sans menu horizontal en doublon sur desktop
- changement du type et de l indicatif sans duplication du vehicule
- rattachement transactionnel du materiel aux postes du type cible
- conservation des QR codes, de l historique et des reglages de verification
- tests de regression du renommage, du changement de type et des droits de navigation

### v1.9.1
- correspondance des postes selon leur role lors du changement de type
- remplacement du suffixe de l ancien type dans les nouveaux libelles
- reparation des anciens rattachements automatiques en reenregistrant l identite du vehicule
- conservation des postes historiques et partages; reparation idempotente et limitee au vehicule concerne

### v1.9.2
- couverture mensuelle conservee apres changement de type et reparation des postes
- regroupement des anciens et nouveaux postes via le materiel conserve, sans reecriture de l historique
- tests des gardes 12 h / 24 h, des doublons, des conversions successives et de l isolation des casernes

### v1.9.3
- verrouillage du bouton pendant l envoi des verifications
- cle unique de soumission en base et reutilisation de la verification en cas de repetition
- protection des anomalies, occurrences et notifications contre la repetition du meme formulaire
- tests des repetitions, des conflits de contenu, des erreurs transactionnelles et des controles d isolation

### v1.9.4
- distinction des formulaires enregistres et des creneaux de couverture dans la vue mensuelle
- indicateur Taux de couverture distinct de la conformite du materiel
- calendrier et detail journalier lisibles sur mobile sans chevauchement
- tests des libelles et du cas trois formulaires / six creneaux, sans modification du calcul

### v1.10.0
- vue annuelle du taux de couverture mensuel et comparaison de deux annees
- calcul partage avec le planning mensuel et liens vers les details du mois
- lien de suivi public propre a chaque caserne, genere volontairement, regenerable et revocable
- planning journalier, couverture et compteurs agreges d anomalies sans donnees individuelles
- assets servis localement et tests d isolation caserne/vehicule et de gestion des liens

### v1.10.1
- rattachement des postes du materiel dans les deux formulaires de modification du vehicule
- reparation des anciens rattachements en reenregistrant l identite actuelle de l engin
- enregistrement transactionnel du type, du materiel et des reglages de verification
- tests des materiels inactifs, du rollback et de la conservation de l historique et des QR

### v1.10.2
- archivage reversible des anciens postes conserves par les verifications historiques
- exclusion des postes archives des configurations et selecteurs courants
- refus d archivage si du materiel, meme inactif ou sur un autre engin, utilise encore le poste
- conservation des filtres historiques et des couvertures mensuelle/annuelle; migration 046
- tests d isolation, de restauration, du rollback et du rendu mobile/desktop

### v1.10.3
- couverture historique resolue par la filiation des postes copies avant les affectations actuelles du materiel
- conservation des trois creneaux lorsque trois postes sont verifies, meme apres deplacement de materiel entre postes
- traitement des copies successives, gardes de 24 h et correspondances ambigues sans reecriture de l historique
- tests mensuels/annuels, isolation des casernes et controle SQL strict MariaDB en lecture seule

### v1.10.4
- action Assigner et resoudre sur les anomalies actives
- affectation a l utilisateur connecte et resolution en un seul enregistrement
- conservation de la priorite, du commentaire et de la notification de suivi
- tests des droits d affectation, de l isolation caserne et des actions existantes; rendu mobile/desktop verifie

### v1.10.5
- historique durable des traitements d anomalies avec auteur, horodatage a la seconde et changements effectues
- auteur de resolution distinct du responsable et du dernier editeur du commentaire
- conservation des reouvertures et anciennes resolutions, noms figes meme apres suppression du compte
- ecriture transactionnelle du traitement et du journal; migration 047
- tests du rollback, des traitements sans changement, de l isolation caserne et des anciens auteurs inconnus

## Pistes Du Prochain Cycle (a prioriser)

Ces pistes ne constituent pas un engagement pour une prochaine version.

- historique de livraison des notifications email avec statut et erreur
- recherche et filtres avances dans les anomalies
- actions groupees sur les anomalies
- extension des tests automatises de parcours et integration continue

## A etudier

### Verifications
- bibliotheque de modeles reutilisables, au-dela de la duplication d engins existante
- controles periodiques autres que quotidiens
- mode hors ligne terrain avec synchronisation controlee

### Notifications
- digest quotidien des anomalies actives
- escalade selon priorite et anciennete
- canaux additionnels via integrations externes

### Pharmacie
- commandes fournisseurs et receptions partielles
- alertes de peremption
- exports consolides multi-caserne

### Plateforme
- API documentee pour integrations
- authentification SSO
- observabilite metier et statistiques de performance
- finalisation du module carburant

## Criteres de priorisation
- securite et integrite des donnees
- impact operationnel terrain
- frequence du besoin
- complexite de maintenance
- compatibilite avec les installations existantes
