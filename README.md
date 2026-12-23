# Plugin Alarme KSENIA Lares 16 Jeedom V4 

plugin-jeeksenia is a Jeedom V4 plugin for the KSENIA lares 16IP alarm

if you have another KSENIA Lares model ( with more input like 32 or 48 ) please contact me as i would like to make this plugin capable of supporting these models as well - thank you

## Fork maintained by d1h8offcb

Fork du plugin original [amg0/plugin-jeeksenia](https://github.com/amg0/plugin-jeeksenia), conservant le même ID de plugin (`jeeksenia`), les mêmes classes et la même structure d'équipements : les installations existantes sont conservées.

Modifications (voir `docs/fr_FR/changelog.md`) :

- **Actions sur événements** configurables directement dans la page de l'équipement racine (sur armement, désarmement, intrusion, fin d'intrusion, sabotage, fin de sabotage), exécutées par le plugin au changement d'état, sans scénario Jeedom
- nouvelles commandes info utilisables comme déclencheurs de scénario : **Armement**, **Intrusion**, **Sabotage** sur l'équipement racine, et une commande binaire « (armé) » par partition
- robustesse des identifiants chiffrés (mot de passe / PIN) : message d'erreur explicite après une mise à jour du core Jeedom si les valeurs ne sont plus déchiffrables
- corrections de bug (variable indéfinie, `scenariosOptions` en échec, `isHistorized` explicite, équipements désactivés non interrogés)

Après installation de la mise à jour : **sauvegarder une fois l'équipement racine** pour créer les nouvelles commandes.
