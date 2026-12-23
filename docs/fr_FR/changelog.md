# Changelog plugin template

>**IMPORTANT**

>Pour rappel s'il n'y a pas d'information sur la mise à jour, c'est que celle-ci concerne uniquement de la mise à jour de documentation, de traduction ou de texte.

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
