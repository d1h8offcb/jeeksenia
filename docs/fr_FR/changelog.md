# Changelog plugin template

>**IMPORTANT**

>Pour rappel s'il n'y a pas d'information sur la mise à jour, c'est que celle-ci concerne uniquement de la mise à jour de documentation, de traduction ou de texte.

## 24/12/2026 (v1.0.8 - fork d1h8offcb)

- **Boutons scénarios embellis** : nouveau template `ksaction` (dashboard + mobile) appliqué aux commandes action des scénarios (Armer, Désarmer, ...) : bouton arrondi avec icône et couleur devinées depuis le nom du scénario (rouge + cadenas ouvert pour « désarmer », vert + bouclier pour « armer », bleu + éclair sinon). Le clic reste lié une seule fois à l'exécution du scénario
- **Bouton Show Events embellis** : bouton arrondi bleu avec icône historique, sur dashboard et mobile (logique du modal inchangée)
- **Ordre d'affichage piloté par le plugin** : la tuile se lit de haut en bas : Armement, Intrusion, Sabotage, puis les statuts des partitions, les binaires « (armé) », Etat/Présence, puis les boutons de scénarios, Show Events en dernier. L'ordre est ré-appliqué à chaque sauvegarde de l'équipement (un réordonnancement manuel des commandes sera écrasé à la prochaine sauvegarde ; pour une mise en page libre, utiliser la disposition « Table » de la configuration d'affichage de l'équipement)
- Mise à jour à faire après installation : **redémarrer le daemon** (la classe a changé), **sauvegarder l'équipement racine** et **chaque équipement zone**, puis Ctrl+F5

## 24/12/2026 (v1.0.7 - fork d1h8offcb)

- **Correctif application des widgets badges** : les templates n'étaient jamais appliqués aux commandes existantes. Cause : le core Jeedom force le widget des commandes sauvegardées à « core::default » (jamais vide), donc le test « widget vide ou default » ne matchait jamais. Le plugin considère maintenant « core::default » comme le widget par défaut et applique les badges (dashboard et mobile indépendamment), sans jamais toucher un widget personnalisé
- Mise à jour à faire après installation : **redémarrer le daemon** (la classe a changé), puis **sauvegarder l'équipement racine** (badges Armement, Intrusion, Sabotage, partitions) et **chaque équipement zone** (badge Etat), et Ctrl+F5

## 24/12/2026 (v1.0.6 - fork d1h8offcb)

- **Tuiles embellies** : nouveaux widgets badges (dashboard et mobile), rafraîchis en direct à chaque collecte :
  - **Armement** et binaires « <partition> (armé) » : badge bleu « Armé » / gris « Désarmé » avec icône bouclier
  - **Intrusion** et **Sabotage** : badge rouge avec le nom de l'événement si déclenché, badge vert « RAS » sinon
  - **Etat** des partitions et des zones : badge coloré selon le statut (ARMED bleu, DISARMED gris, EXIT sablier, PREALARM orange, ALARM rouge, LOST orange, NORMAL vert, BYPASSED gris)
  - Les templates ne remplacent pas un widget personnalisé choisi manuellement sur une commande
- **Correctif « Show Events »** : la fenêtre s'ouvrait vide. Le modal interroge maintenant lui-même la centrale (récupération fraîche côté serveur, plus de course avec l'exécution asynchrone de la commande) et affiche un message propre si aucun événement n'est disponible
- Mise à jour à faire après installation : **redémarrer le daemon** (la classe a changé), puis **sauvegarder une fois l'équipement racine** pour appliquer les nouveaux widgets aux commandes existantes, et Ctrl+F5

## 24/12/2026 (v1.0.5 - fork d1h8offcb)

- **Intrusion pilotée par la centrale** : la détection ne combine plus zone ALARM + partition armée, la centrale est la seule à décider. L'intrusion = **au moins une partition dont le statut remonté par la centrale est ALARM** (statut qu'elle n'émet que sur une partition armée en intrusion réelle, cf. statuts ARMED / ARMED_IMMEDIATE / EXIT / PREALARM / ALARM). La commande **Intrusion**, les actions « Sur intrusion » / « Sur fin d'intrusion » et les scénarios reposent tous sur cet état
- Les zones (ALARM/LOST) restent visibles par équipement zone pour le diagnostic ; le sabotage reste calculé sur les zones LOST (perte de communication, indépendante de l'armement)
- Mise à jour à faire après installation : **redémarrer le daemon** (la classe a changé)

## 24/12/2026 (v1.0.4 - fork d1h8offcb)

- **Correctif intrusion** : les actions « Sur intrusion » ne se déclenchaient que sur l'état ALARM d'une zone, même centrale désarmée. L'intrusion est désormais la conjonction **au moins une zone en ALARM ET au moins une partition armée** : une zone qui passe en ALARM alors que tout est désarmé laisse la commande Intrusion à 0 et ne déclenche ni les actions ni les scénarios
- Conséquence : désarmer pendant une intrusion déclenche « Sur fin d'intrusion » (l'événement est terminé)
- La commande **Intrusion** (déclencheur de scénario) suit la même logique ; les états des zones (ALARM/LOST) restent visibles sur chaque équipement zone
- Les partitions sont interrogées avant les zones dans le cycle de rafraîchissement ; si l'interrogation des partitions échoue, la commande Intrusion et ses actions ne sont pas touchées pendant ce cycle
- Mise à jour à faire après installation : **redémarrer le daemon** (la classe a changé)

## 23/12/2026 (v1.0.3 - fork d1h8offcb)

- **Ergonomie** : la section « Actions sur événements » de la page de l'équipement est remontée en haut de la colonne de droite, juste après les paramètres de la centrale, pour être visible sans faire défiler la page ; les blocs « Informations » et « Evenements » passent en dessous

## 23/12/2026 (v1.0.2 - fork d1h8offcb)

- **Actions sur événements configurables directement dans le plugin** : sur la page de l'équipement racine, une nouvelle section « Actions sur événements » permet d'associer des listes d'actions (sélecteur de commandes natif Jeedom, avec valeur pour les commandes slider/couleur/message) exécutées par le plugin au changement d'état :
  - **Sur armement** / **Sur désarmement** : l'alarme passe d'armée à désarmée ou inversement
  - **Sur intrusion** / **Sur fin d'intrusion** : au moins une zone passe en ALARM / plus aucune
  - **Sur sabotage** / **Sur fin de sabotage** : au moins une zone est perdue (LOST) / plus aucune
- Les actions ne se déclenchent pas au tout premier relevé après installation (état initial inconnu), uniquement sur les transitions réelles
- Exécution journalisée dans le log `jeeksenia` (niveau info), erreurs d'exécution capturées et journalisées

## 23/12/2026 (v1.0.1 - fork d1h8offcb)

- **Nouvelles commandes info sur l'équipement racine**, directement utilisables comme déclencheurs de scénario :
  - **Armement** (binaire, historisée) : 1 si au moins une partition est armée
  - **Intrusion** (binaire, historisée) : 1 si au moins une zone est en ALARM
  - **Sabotage** (binaire) : 1 si au moins une zone est perdue (LOST)
- **Pour chaque partition** : ajout d'une commande binaire « nom de partition (armé) » (historisée) en complément du statut texte, qui passe désormais par le type générique ALARM_MODE
- **Robustesse des identifiants chiffrés** : si le mot de passe ou le PIN (chiffrés en base) ressortent vides, cas observé après une mise à jour du core Jeedom, un message d'erreur explicite est journalisé au lieu d'un échec silencieux côté centrale (401, PIN vide)
- **Corrections** : variable indéfinie dans `createOrUpdateChildEQ`, plantage possible si l'appel `scenariosOptions` échouait, `isHistorized` désormais défini explicitement à la création des commandes (mode strict MySQL), les équipements désactivés ne sont plus interrogés par le daemon
- Ajout du numéro de version dans `info.json`, description corrigée (Lares 16/48 IP), compatibilité core 4.4+
- Après installation : sauvegarder une fois l'équipement racine pour créer les nouvelles commandes

## 06/06/2023
- donne le choix 16 ou 48 dans la configuration de l'equipement 'centrale'. 

## 03/06/2023
- affiche les evenements de la centrale depuis le dashboard directement avec le boutton Show Events

## 03/06/2023
- affiche les evenements de la centrale dans la page de configuration de l'equipement centrale.

## 03/06/2023
- **pour chaque partition** : une commande info est creer sur l'equipement racine pour chacune des partitions de l'alarme et contient le status d'armement.

## 01/06/2023
- **pour chaque scenario** : une commande action sur l'equipement racine par scenario configuré dans l alarme. Declencher cette action appelle le scenario sur la centrale KSenia.
- Encryption: le `password` et le `pincode` sont encryptés dans la base de donnees.

## 01/05/2023

- Update Child equipment with the KSenia Zone status
- Présence : commande sur l'equipement root pour compter le nombre de zone avec detection de mouvement confirmée

## 30/04/2023

- Version Initiale.
