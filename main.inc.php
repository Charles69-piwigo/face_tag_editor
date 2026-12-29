<?php
/*
Plugin Name: face_tag_editor
Version: auto
Description: Créer et enregistrer les tags de visages dans les métadonnées XMP et description 
Plugin URI: https://piwigo.org/ext/extension_view.php?eid=1053
Author: Charles69
Has Settings: webmaster
*/

/*
 * Copyright (C) 2025-2026 Charles69
 * SPDX-License-Identifier: GPL-2.0-or-later
 *
 * Logiciel libre : vous pouvez le redistribuer et le modifier selon les termes de la GNU General
 * Public License publiée par la Free Software Foundation, en version 2 ou, à votre choix, toute
 * version ultérieure. Il est distribué SANS AUCUNE GARANTIE. Texte complet : fichier LICENSE.
 */

//============= VERSIONS ============================================
/*

version 3.0 - 29/12/2026 (regroupe 2.6a.1 et 2.6a.2)
    compatible Piwigo 16.5 et 17
    licence du plugin : GPL version 2 ou ultérieure (fichier LICENSE)
    sécurité : jeton pwg_token exigé dans les onglets Gestion des originaux et Gestion des droits
    sécurité : la suppression des .original n'accepte que les sauvegardes des photos de la galerie
    noms d'album et d'utilisateur échappés dans la gestion des droits
    la désinstallation supprime aussi la configuration des droits ; garde dans les fichiers de langue
    Piwigo 17 / thème Macadamia : le bouton Taguer ne réagissait pas, le pied de page de ce thème
    n'affiche pas « footer_elements ». Les scripts passent par le chargeur du cœur
    (func_combine_script), affiché par tous les thèmes en 16 comme en 17 ; bouton ajouté avec
    add_picture_button (une ligne lisible dans le menu de la roue dentée)
    Macadamia : après un changement de photo en plein écran, Taguer ouvre la photo affichée
    Fabric.js embarqué dans js/vendor/fabric (règle PEM : plus de CDN), plus besoin d'Internet
    nouvelle icône (personne + crayon) ; la classe « pwg-icon » faisait dessiner une image du thème
    derrière l'icône
    corrigé : l'icône du bouton disparaissait après la première ouverture de l'éditeur

version 2.6a - 07/12/2026  (correction 2.6.1)
    corrigé (issue #7) : avec ImageMagick 7 en ligne de commande (sans l'extension PHP imagick,
    ex. image Docker piwigo/piwigo), « convert » affiche un avertissement de dépréciation sur
    stderr ; « 2>&1 » le mêlait au XMP lu, qui devenait illisible : la modale n'affichait plus
    aucun cadre, et un nouvel enregistrement effaçait cadres et tags de visage.
    - le XMP d'un JPEG est lu par segments en PHP (face_tag_write_jpeg_xmp()), comme à l'écriture :
      ImageMagick n'est plus utilisé pour lire un JPEG (getXMP, lecteur de métadonnées) ;
    - lib/imagick_wrapper.php : « magick » s'il existe, sinon « convert »/« identify », préfixés par
      $conf['ext_imagick_dir'] comme le cœur de Piwigo ; commande retenue seulement si « -version »
      répond ImageMagick ; stderr envoyé vers /dev/null (NUL sous Windows) ; XMP lu débarrassé
      de tout texte avant le paquet ;
    - un XMP présent dans le fichier mais illisible bloque l'enregistrement (erreur) au lieu d'être
      remplacé par un XMP vide.

version 2.6 - 24/11/2026  (regroupe 2.5.1 à 2.5.7)
    corrigé (2.5.7) : sur une photo dont le XMP range chaque espace de noms dans son propre
    rdf:Description (écrit par ExifTool, donc par le digiKam actuel), l'enregistrement pouvait
    rendre le XMP invalide : la déclaration d'un préfixe (ex. digiKam, dc) était retirée d'un bloc
    qui gardait un champ de ce préfixe (ex. digiKam:ColorLabel), car toute déclaration après la
    première du document était jugée en double ; seules celles déjà portées par un élément parent
    sont maintenant retirées, et un préfixe utilisé sans déclaration (fichier déjà abîmé par une
    version précédente) est redéclaré. Constaté sur 2 photos du site de dev (dont 1 déjà abîmée)
    et sur une photo écrite par digiKam
    corrigé (2.5.6) : l'éditeur écrivait à chaque enregistrement un champ digiKam:CatalogSets
    (Personnes|Nom), créé même s'il manquait ; ce champ n'existe pas chez digiKam (le vrai est
    mediapro:CatalogSets, tenu à jour depuis 2.5.5), aucun logiciel ne le lit, et il n'était pas
    mis à jour par tag_manager (anciens noms restés) ; comptage du site de dev : 31 photos sur 426,
    toutes écrites par face_tag_editor, seulement des noms de personnes. Il n'est plus écrit, et
    l'enregistrement d'une photo retire l'ancien champ (élément ou attribut). L'outil « Mots-clés
    des visages » ne le complète plus (une photo n'est plus signalée pour ce seul champ)
    corrigé (2.5.5) : à chaque enregistrement, les champs de mots-clés que l'éditeur n'écrivait pas
    restaient en retard (personne ajoutée absente, personne retirée toujours présente) : Exif
    XPKeywords (« Mots-clés » de l'Explorateur Windows), MicrosoftPhoto:LastKeywordXMP,
    mediapro:CatalogSets, acdsee:categories (élément ou attribut). Ils suivent maintenant les
    personnes écrites dans lr:hierarchicalSubject ; un champ absent n'est jamais créé, les
    mots-clés qui ne sont pas des personnes ne bougent pas ; XPKeywords réécrit sans déplacer les
    autres données Exif (vignette, MakerNote) ; un échec laisse ces champs comme avant sans bloquer
    l'enregistrement. Code repris de tag_manager (lib/secondary_keywords.php)
    ajouté (2.5.4) : liste « Noms sans cadre » dans la modale, sous les visages tagués : personnes nommées
    dans le fichier sans cadre de visage (nom Microsoft sans rectangle, région MWG sans zone, ou
    mot-clé de personne Racine|Nom sans cadre du même nom). Depuis 2.5.1 l'éditeur ne les affichait
    plus et les conservait à chaque enregistrement : impossible de les retirer (cas réel : un tag de
    personne attaché sans cadre dans digiKam, écrit comme nom sans rectangle, qui décalait les noms
    dans l'affichage de face_tag). « Retirer » les enlève du fichier à l'enregistrement : régions sans
    zone de ce nom, mots-clés de personne (dc:subject, lr:hierarchicalSubject, digiKam:TagsList,
    MicrosoftPhoto:LastKeywordXMP, mediapro:CatalogSets, digiKam:CatalogSets), IPTC 2:25, et le tag
    Piwigo de la photo ; le mot-clé simple et le tag Piwigo sont gardés si le fichier porte aussi un
    tag ordinaire de ce nom (homonyme). Une région sans zone d'un nom qui a un cadre (doublon) est
    retirée d'office. acdsee:categories et Exif XPKeywords : voir 2.5.5. Racines de personnes :
    Personnes, celle de l'outil « Mots-clés des visages », celles de tag_manager. Retrait sur le
    fichier temporaire après l'écriture habituelle (par segments JPEG) : rien n'atteint la photo si
    une étape échoue (lib/unframed_names.php)
    corrigé (2.5.3) : la modale acceptait comme nom de visage un tag ordinaire posé sur aucune photo (par
    exemple créé dans tag_manager) : il entrait dans le registre des visages, et le même tag aurait
    désigné la personne et le tag ordinaire (Piwigo n'a qu'un tag par nom), caché ensuite comme
    visage par tag_manager ; facetagwrite.checkName le refuse maintenant aussi quand il a un chemin
    ordinaire dans l'index de tag_manager (table tag_manager_paths, hors des racines réservées aux
    visages) ; message : « … sur aucune photo mais rangé dans tag_manager : ZEN|CANON » ; un tag sans
    photo et sans chemin (reste abandonné) reste accepté
    corrigé (2.5.3) : checkName ne comparait que les noms, alors que Piwigo (tag_id_from_tag_name, utilisé à
    l'enregistrement) rattache un nom sans tag au tag de même nom d'URL : « @ canon » ou « Canon! »
    devenaient le tag ordinaire « CANON », « 1970 Cannes » le tag « 1970 - Cannes » ; le tag est
    maintenant cherché comme le fait Piwigo (nom, sinon nom d'URL) et la modale affiche le tag réel :
    « Pour Piwigo, « @ canon » et « CANON » sont le même tag. »
    ajouté (2.5.2) : outil de réparation « Mots-clés des visages » (onglet d'administration masqué par défaut,
    affiché avec $conf['face_tag_editor_keywords_tool'] = true dans LocalFiles Editor, webmestres
    seulement). Une ancienne version de digiKam (écriture par Exiv2) a enregistré des visages sans
    cadre ou des valeurs erronées ; une fois les cadres remis (par exemple avec Picasa, qui écrit les
    cadres mais pas les mots-clés), des photos ont un cadre nommé sans le mot-clé de la personne.
    Pour chaque cadre de visage nommé dont le fichier n'a pas le mot-clé, l'outil ajoute ce mot-clé
    au fichier et le tag Piwigo à la photo ; n'écrit que des mots-clés, jamais les régions, et n'en
    retire aucun : dc:subject, lr:hierarchicalSubject (Racine|Nom), digiKam:TagsList (Racine/Nom),
    MicrosoftPhoto:LastKeywordXMP / mediapro:CatalogSets / digiKam:CatalogSets s'ils existent, IPTC
    2:25 (64 octets max, rien si l'IPTC est dans un autre jeu de caractères non déclaré) ; racine
    réglable (Personnes par défaut), ou celle déjà employée dans le fichier pour un autre visage ;
    écriture par segments JPEG (pixels intacts, sans exiftool), fichiers à XMP étendu ignorés,
    .original facultatif ; analyse par lots en lecture seule (toute la galerie, ou les albums cochés dans un
    arbre repris de synchro_smart, sous-albums inclus), aperçu chiffré par album avant toute écriture ; seuls les noms connus comme visages
    (registre facetag_person_tags, ou tag rangé sous une racine de personnes dans tag_manager, ex.
    Personnes|Nom : personne étiquetée autrefois sans cadre, jamais entrée au registre ; elle y est
    inscrite après écriture) sont écrits ; le tag d'un nom est trouvé comme le fait Piwigo
    (tag_id_from_tag_name : nom selon la collation, sinon nom d'URL ; ex. « @ macareux » = tag
    « macareux ») ; les cas douteux sont listés à part sans écriture :
    aucun tag de ce nom (avec les personnes d'orthographe proche, ex. Chevalier / Chevallier), tag
    ordinaire que Piwigo confond avec ce nom, tag ordinaire hors registre (homonyme) ; un nom de cadre sans tag Piwigo mais
    déjà présent dans tous les mots-clés du fichier n'est pas douteux (fichier cohérent, Piwigo pas à
    jour, ex. cadre renommé) : le tag est créé, inscrit au registre et posé sur la photo, sans écrire
    dans le fichier ; tags Piwigo ajoutés depuis la liste
    écrite, sans sync_metadata() ; analyse interruptible et reprenable (état gardé sur le serveur
    dans _data/plugins/face_tag_editor_kwscan.json, supprimé à la désinstallation), écriture
    interruptible, ce qui est déjà écrit n'est plus proposé ; présentation reprise de synchro_smart
    (barre de progression, compteurs, nouvel essai en cas d'erreur réseau) ; pwg_token exigé
    (lib/keywords_tool.php, admin/keywords_tool.php)
    corrigé (2.5.1) : lecture des cadres de visage (lib/editor_xmp_ex.php) ; les noms et les zones étaient
    relevés séparément par regex sur tout le document puis appariés par rang : un visage sans nom
    (CEWE, Picasa, digiKam), un nom Microsoft sans rectangle ou une région BarCode/Focus décalaient
    les noms (cadre nommé affiché sur un autre visage), une zone écrite en attributs (digiKam via
    ExifTool, Lightroom) n'était pas lue, deux visages de même nom n'en faisaient qu'un ; lecture
    maintenant par analyseur XML, région par région (nom et zone de la même région, balises ou
    attributs, type Face ou absent, zone normalisée, extension XMP lue à part) ; vérifié sur les 39 photos à
    régions du site de dev : 3 photos corrigées, aucune autre différence
    corrigé (2.5.1) : l'enregistrement effaçait toutes les régions du fichier pour les réécrire depuis la
    liste affichée : une erreur de lecture devenait une perte définitive, et les visages non
    identifiés, régions BarCode/Focus et données annexes (Rotation, extensions CEWE...) étaient
    supprimés ; seuls les cadres modifiés, ajoutés ou supprimés dans l'éditeur sont maintenant
    réécrits, les autres régions restent telles quelles (lib/metadata_writer.php)
    corrigé (2.5.1) : un nom de visage contenant & était écrit vide dans les régions et les mots-clés
    XMP (createElementNS)
    accepté (2.5.1) : préfixe MPReg lié à l'URI de MPRI (fichier digiKam / ExifTool 13.41), lu par ExifTool
    retrait (2.5.1) du registre des visages : mêmes cadres que l'éditeur (un nom sans zone n'est plus
    compté comme cadre)
    ajouté : index.php de redirection dans chaque dossier du plugin

version 2.5 - 10/11/2026  (regroupe 2.4b.1 à 2.4b.5)
    sécurité (2.4b.5) : les webservices getXMP, saveXMP, restoreOriginal et checkName ne
    vérifiaient aucun droit (l'option admin_status utilisée n'existe pas dans Piwigo et était
    ignorée ; seul le bouton était masqué) : n'importe qui pouvait réécrire ou restaurer une photo
    en appelant ws.php directement ; chaque fonction contrôle maintenant elle-même : admin, ou
    membre du groupe FaceTag autorisé sur cet album (can_user_tag_image) et qui voit la photo
    (albums interdits, niveau de confidentialité) ; saveXMP et restoreOriginal exigent en plus le
    pwg_token de la session (anti-CSRF) et la méthode POST ; getFaces : photo visible exigée
    corrigé (2.4b.2) : chaque enregistrement des visages ré-encodait toute l'image JPEG
    (Imagick::writeImage() ou convert externe : perte de qualité cumulative) ; pour un JPEG, seuls
    le segment XMP et le bloc IPTC (APP13) sont maintenant remplacés, les autres segments et les
    données de l'image sont recopiés octet pour octet (vérifié avant écriture), condensé IPTC
    recalculé s'il existe, fichier voisin puis renommage (lib/jpeg_segments.php) ; autres formats :
    ancienne voie Imagick inchangée
    corrigé (2.4b.1) : un nom de visage restait pour toujours dans le registre facetag_person_tags
    après la suppression ou le renommage de son cadre (cas réel : cadre "Arak" dessiné sur un
    chien puis supprimé, le tag FAUNE|Chiens famille|Arak restait caché du nuage de tags et de
    tag_manager) ; à l'enregistrement, chaque nom disparu de la photo est retiré du registre
    (ligne supprimée) si plus aucune autre photo portant ce tag n'a de cadre de ce nom (lecture
    du seul segment XMP, 200 photos au plus, sinon ligne gardée) ; lignes 'manual' jamais touchées
    ajouté (2.4b.4) : avant de valider un nom de visage (création ou renommage), la modale vérifie
    s'il existe déjà comme tag ordinaire (posé sur des photos, absent du registre des visages) ;
    si oui, le nom est refusé : la fenêtre affiche le nombre de photos, le chemin dans la photo
    s'il y en a un (ex: FAUNE|Chiens famille|Arak) et "Modifier le tag ordinaire au préalable" ;
    le champ et le bouton de validation sont retirés, seul "Annuler" reste ; webservice
    facetagwrite.checkName en lecture seule (base + segment XMP de la photo ouverte) ; une erreur
    réseau ne bloque pas
    corrigé (2.4b.3, PR #6 Gvf63) : pendant le redimensionnement d'un cadre, le nom s'éloignait
    du cadre (position multipliée par l'échelle, alors que left/top de Fabric.js n'en dépendent
    pas) ; en déplaçant un cadre déjà redimensionné, le nom revenait à la hauteur d'origine du
    cadre (hauteur sans l'échelle dans object:moving)
    ajouté : README.md (français / anglais)

version 2.4b - 23/09/2026
    corrigé (PR #5, Gvf63) : le bouton "Enregistrer" repassait en dur après une sauvegarde et
    la liste "Aucun visage tagué" n'était pas traduite dans updateFacesList() — les clés de
    traduction existaient déjà mais ces deux endroits ne les utilisaient pas
    corrigé (PR #5, Gvf63) : load_language() manquant dans admin/help.php (présent dans les
    autres pages admin du plugin)
    corrigé (PR #5, Gvf63) : typo dans un console.log de démarrage
    corrigé : $.ajax() de sauvegarde XMP avait deux clés error: dupliquées dans le même objet
    (la seconde écrasait silencieusement la première en JS) — la première contenait la logique
    de récupération "fausse erreur HTTP mais succès réel côté serveur" (stat:ok), qui ne
    s'exécutait donc jamais ; fusionné en un seul handler qui garde cette récupération et
    l'alerte utilisateur ajoutée par le PR #5

version 2.4a - 22/09/2026
    corrigé : un nom de visage contenant une apostrophe (ex: "Gigi D'Alessio") ne correspondait
    jamais au tag Piwigo existant (nouveau tag orphelin recréé à chaque sauvegarde) car
    tag_id_from_tag_name() du cœur interpole le nom dans une requête SQL sans l'échapper ; le
    cœur compense systématiquement en pré-échappant avec addslashes() avant l'appel (voir
    get_sync_metadata()), ce que le plugin ne faisait pas — issue GitHub

version 2.4 - 15/09/2026
    corrigé : les clés de traduction des messages de confirmation/erreur de restauration
    .original contenaient un \n littéral (non interprété par PHP en guillemets simples), ce
    qui empêchait toute traduction (renommées en clés courtes stables) — issue #2/PR #1 (Gvf63)
    corrigé : conflit avec geo_tag_editor quand les deux plugins chargent Trumbowyg sur la même
    page (le second chargement réinitialisait jQuery.trumbowyg et effaçait les traductions déjà
    chargées par le premier) ; ajout d'une garde de chargement unique de la librairie, symétrique
    dans les deux plugins
    ajouté : support italien (plugin.lang.php + langue Trumbowyg it.min.js, dans les deux plugins)
    corrigé : le texte du bouton "Enregistrement..." pendant la sauvegarde n'était jamais traduit
    supprimé : webservice facetagwrite.clearLog (reste de mise au point, fonction jamais implémentée,
    provoquait une erreur fatale si appelé) ; le système de log de debug reste activable manuellement
    dans le code (voir commentaire en tête de fichier)
    supprimé : 3 fichiers XML orphelins dans template/ (face_mpreg_template.xml, face_mwgrs_template.xml,
    xmp_template.xml), reliquats de l'ancienne approche "template" d'écriture XMP abandonnée en v2.3,
    non référencés par aucun code
    corrigé : clé de traduction du bouton "Enregistrer" de la modale incohérente entre main.inc.php
    (sans espace finale) et draw_faces.js/fichiers de langue (avec espace finale) -> le bouton
    s'affichait toujours en français quelle que soit la langue de l'utilisateur

version 2.3 - 18/08/2026
    version auto pour PEM piwigo & github
    ajouté .gitignore
    corrigé : la désignation saisie n'était jamais enregistrée en base (uniquement écrite dans l'IPTC du fichier)
    ajouté un éditeur wysiwyg (Trumbowyg) pour la désignation, identique à geo_tag_editor
    déplacé le champ désignation dans la colonne de droite de la modale
    les tags des visages créés/renommés sont automatiquement enregistrés dans le registre
    facetag_person_tags (table créée si nécessaire), indépendamment de l'état d'activation de
    face_tag, pour que le masquage du nuage de tags reste correct même après une désactivation
    temporaire de face_tag (la politique d'affichage/l'option restent entièrement dans face_tag)
    corrigé : l'écriture XMP (template) écrasait silencieusement toutes les métadonnées non liées
    aux visages (historique d'édition, Extended XMP...) à chaque sauvegarde ; réécrit en fusion
    DOM chirurgicale qui ne touche qu'aux 6 champs visages/tags et préserve le reste du document

version 2.2 - 23/06/2026
    conformation au standard get_original_url

version 2.1a - 24/01/2026 (non diffusé)
    traduction : méthode lazy loading
    langue uk prioritaire

version 2.1  22/12/2025
    ajouté : gestion des .original
    ajouté : gestion des droits des users
    corrigé décalage texte sur jpg exporté
    corrigé changement de langue aléatoire

version 2.0 - 18/12/2025
    PHP IMagick ou External ImageMagick requis - fonctionnement sans exiftool 
    ajouté création image avec visages tagués
    corrigé orientation 270CW
    commentaire sur consol.log et error_log
    commentaire sur les alertes débug
    méthode traduction modifée 

version 1.9D
    ajout download photo taguée

version 1.9C   16/12/2025
    suite à régression de fonctionnalités avec External Imagick seul
    fonctionnement sans exiftool 
    corrigé orientation 270CW


version 1.9 - 10/12/2025 diffusée
    changement de méthode pour la lecture des visages en php  pur
    traduction en anglais de l'interface

version 1.8 - 08/12/2025
    ajouté description ( commment )
    modifié Plugin URI

version 1.7A - 06/12/2025 
    base PHP Imagick , External Imagick, Exiftool
    corrigé problème avec item Photoshop 
    à voir 270CW ?

version 1.6 - 04/12/2025 diffusée
    à voir : 270 CW
    External Imagick & PHP IMagick
    corrigé : saisie nom annule
    corrigé : restauration fichier
    ajouté  : modification nom  
    bug enregistrement original

version 1.5 - 01/12/2025 diffusée
    contourné le problème allow_url_fopen
    bug sur restaurer l'original <- 1.4C (pas 1.4A)

version 1.4C - 30/11/2025
    pb valider qui ne fonctionne pas -> contournement
    régénération des miniatures = non nécessaire & ne fonctionne pas
    la régénération des miniatures est automatique par piwigo

version 1.4A - 29/11/2025 diffusée
    corrigé rotation 8
    corrigé caractères accentué dans les noms
    corrigé XMP nécessaires à xnview
    nouvelle façon d'écrire les XMP

version 1.3A - 27/11/2025
    ajouté logs

version 1.3 - 27/11/2025
    corrigé chemin codé en dur !!

version 1.2C - 26/11/2025
    aspect visuel css svg
    ajouté logs

version 1.2B - 26/11/2025
    ajouté logs

version 1.2A 25/11/2025
    suppression de .jpg.original après une restauration
    corrigé rotation type 6 = 90 CW
    bouton taguer noir & blanc

version 1.2 - 24/11/2025 
    changement de nom du plugin face_tag_editor
    corrigé suppression tous les visages
    corrigé photo sans XMP
    message en clair quand les fichiers sont verrouillés
    décommenter @unlink effact fichiers temporaires

version 1.1 - 23/11/2025
    ok avec les liens symboliques et upload
    ajout d'une fonction de restauration du fichier original
    ajout de conditions sur les utilisateurs autorisés

version 1.0A - 23/11/2025
    sur les fichiers jpg qui se trouvent dans ./galleries
    prise en compte des tags visage existants
    deplacement modification des cadres
    ajout suppression de visage

*/
//====================================================================

if (!defined('PHPWG_ROOT_PATH')) die('Hacking attempt!');

if (basename(dirname(__FILE__)) != 'face_tag_editor')
{
  add_event_handler('init', 'face_tag_editor_error');
  function face_tag_editor_error()
  {
    global $page;
    $page['errors'][] = 'Désactiver le plugin et renommer le répertoire  "face_tag_editor"';
  }
  return;
}

// changt de nom du plugin de face_tag_write à face_tag_editor , mais les noms des variables sont restées tag_face_write

// Plugin constants
define('FACETAGWRITE_ID', basename(dirname(__FILE__)));
define('FACETAGWRITE_PATH', PHPWG_PLUGINS_PATH . FACETAGWRITE_ID . '/');
define('FACETAGWRITE_ADMIN', get_root_url() . 'admin.php?page=plugin-' . FACETAGWRITE_ID); // admin.php?page=plugin-face_tag_editor

// Logs -------------------------------------- à activer pour débugage -  V2.0
//error_reporting(E_ALL);
//ini_set('display_errors', 0);
//ini_set('log_errors', 1);
//ini_set('error_log', './plugins/face_tag_editor/face_tag_editor_debug.log');



// Utilisation de la méthode face_tag V2
require_once(FACETAGWRITE_PATH . 'lib/editor_xmp_ex.php');


  // Charger les classes
require_once(FACETAGWRITE_PATH . 'lib/imagick_wrapper.php');
require_once(FACETAGWRITE_PATH . 'lib/jpeg_segments.php');
require_once(FACETAGWRITE_PATH . 'lib/unframed_names.php'); // 2.5.4 : noms sans cadre
require_once(FACETAGWRITE_PATH . 'lib/secondary_keywords.php'); // 2.5.5 : XPKeywords, LastKeywordXMP…
require_once(FACETAGWRITE_PATH . 'lib/metadata_writer.php');
require_once(FACETAGWRITE_PATH . 'lib/metadata_merger.php');
require_once(FACETAGWRITE_PATH . 'lib/file_resolver.php');
require_once(FACETAGWRITE_PATH . 'lib/restore_original.php');
require_once(FACETAGWRITE_PATH . 'lib/rights_manager.php');
require_once(FACETAGWRITE_PATH . 'img/icon_svg.php'); // image du bouton taguer


//===================== CHARGEMENT DES LANGUES , UK PAR DEFAUT ==================
// Charger d'abord l'anglais comme base
load_language('plugin.lang', FACETAGWRITE_PATH, array('language' => 'en_UK', 'no_fallback' => true));
// Puis charger la langue de l'utilisateur (qui écrasera l'anglais si c'est du français)
load_language('plugin.lang', FACETAGWRITE_PATH);
//=================================================================================


// ==================== CHARGER JQUERY ====================
add_event_handler('loc_begin_page_header', 'face_tag_write_load_jquery');
function face_tag_write_load_jquery()
{
  global $template;
  
  $template->append('head_elements', '
  <script type="text/javascript">
    if (typeof jQuery === "undefined") {
      document.write(\'<script type="text/javascript" src="' . get_root_url() . 'themes/default/js/jquery.min.js"><\/script>\');
    }
  </script>
  ');
}

// ==================== CHARGER LE CSS DU BOUTON ====================
add_event_handler('loc_begin_page_header', 'face_tag_write_load_css');
function face_tag_write_load_css()
{
  global $template;
  
  $template->append('head_elements', '
  <link rel="stylesheet" href="' . FACETAGWRITE_PATH . 'css/face_tag_button.css?v=' . @filemtime(FACETAGWRITE_PATH . 'css/face_tag_button.css') . '">
  <link rel="stylesheet" href="' . FACETAGWRITE_PATH . 'css/face_tag_modal.css?v=' . @filemtime(FACETAGWRITE_PATH . 'css/face_tag_modal.css') . '">
  <link rel="stylesheet" href="' . FACETAGWRITE_PATH . 'css/vendor/trumbowyg/trumbowyg.min.css">
  <link rel="stylesheet" href="' . FACETAGWRITE_PATH . 'css/vendor/trumbowyg/trumbowyg.colors.min.css">
  <link rel="stylesheet" href="' . FACETAGWRITE_PATH . 'css/vendor/fonts/roboto.css">
  <link rel="stylesheet" href="' . FACETAGWRITE_PATH . 'css/vendor/fonts/raleway.css">
  ');
}

// ==================== CHARGER SCRIPT ====================
add_event_handler('loc_begin_page_tail', 'face_tag_write_load_scripts');
function face_tag_write_load_scripts()
{
  global $template, $page, $user;
  
  if (!isset($page['image_id'])) {
    return;
  }
  
  // Récupérer la configuration
  $config_string = conf_get_param('face_tag_editor_config', false);
  $config = $config_string ? unserialize($config_string) : array();
  
  // Définir les valeurs par défaut
  $save_original = isset($config['save_original']) ? $config['save_original'] : true;
  
  // Choisir la langue Trumbowyg (fr/de/ru/it disponibles localement, en par défaut sinon)
  $piwigo_lang = isset($user['language']) ? $user['language'] : 'en_UK';
  $trumbowyg_lang = 'en';
  if (strpos($piwigo_lang, 'fr') === 0) {
    $trumbowyg_lang = 'fr';
  } elseif (strpos($piwigo_lang, 'de') === 0) {
    $trumbowyg_lang = 'de';
  } elseif (strpos($piwigo_lang, 'ru') === 0) {
    $trumbowyg_lang = 'ru';
  } elseif (strpos($piwigo_lang, 'it') === 0) {
    $trumbowyg_lang = 'it';
  }
  // Chargeur de scripts du cœur, et pas « footer_elements » : le thème Macadamia (Piwigo 17) ne l'affiche pas.
  // Trumbowyg : identifiants communs avec geo_tag_editor, chargé une seule fois si les deux plugins les
  // utilisent. Son script principal efface les traductions déjà chargées (issue #2) : la langue vient après.
  $dir = 'plugins/' . FACETAGWRITE_ID . '/';
  $scripts = array(
    'trumbowyg'            => array('jquery', 'js/vendor/trumbowyg/trumbowyg.min.js'),
    'trumbowyg.fontsize'   => array('trumbowyg', 'js/vendor/trumbowyg/plugins/trumbowyg.fontsize.min.js'),
    'trumbowyg.fontfamily' => array('trumbowyg', 'js/vendor/trumbowyg/plugins/trumbowyg.fontfamily.min.js'),
    'trumbowyg.colors'     => array('trumbowyg', 'js/vendor/trumbowyg/plugins/trumbowyg.colors.min.js'),
  );
  if ($trumbowyg_lang !== 'en') {
    $scripts['trumbowyg.lang'] = array('trumbowyg', 'js/vendor/trumbowyg/langs/' . $trumbowyg_lang . '.min.js');
  }
  $scripts['facetag.editor'] = array(implode(',', array_keys($scripts)), 'template/draw_faces.js');

  foreach ($scripts as $id => $script) {
    $template->func_combine_script(array(
      'id'      => $id,
      'load'    => 'footer',
      'require' => $script[0],
      'path'    => $dir . $script[1],
      'version' => @filemtime(FACETAGWRITE_PATH . $script[1]),
    ));
  }

  $template->block_footer_script(array(), '
  // Configuration globale pour face_tag_editor
  window.faceTagConfig = {
      saveOriginal: ' . ($save_original ? 'true' : 'false') . '
  };
  window.FaceTagFabricUrl = "' . get_root_url() . $dir . 'js/vendor/fabric/fabric.min.js";
  window.FaceTagTrumbowygSvgPath = "' . FACETAGWRITE_PATH . 'css/vendor/trumbowyg/icons.svg";
  window.FaceTagTrumbowygLang = "' . $trumbowyg_lang . '";
  ');
}

// ==================== AJOUTER LE BOUTON ====================
add_event_handler('loc_end_picture', 'face_tag_write_add_button');

// ==================== VÉRIFICATION DES DROITS D'ACCÈS ====================  V2.1
function face_tag_write_check_access()
{
  global $user, $page;
  
  // Webmaster : accès total
  if (is_webmaster())
  {
    return true;
  }
  
  // Administrateur : accès total
  if (is_admin())
  {
    return true;
  }
  
  // Vérifier si l'utilisateur appartient au groupe 'FaceTag'
  if (!empty($user['id']))
  {
    // Charger les fonctions de gestion des droits
    include_once(FACETAGWRITE_PATH . 'lib/rights_manager.php');
    
    if (!user_in_facetag_group($user['id'])) {
      return false;
    }
    
    // Si on est sur une page photo, vérifier les droits spécifiques
    if (isset($page['image_id'])) {
      return can_user_tag_image($user['id'], $page['image_id']);
    }
    
    // Sinon (page générale), autoriser
    return true;
  }
  
  // Accès refusé
  return false;
}

// ==================== CONTRÔLE DES DROITS DANS LES WEBSERVICES ====================  V2.4b.5
/**
 * Indique si l'utilisateur courant voit la photo (albums interdits et niveau de confidentialité).
 */
function face_tag_write_image_visible($image_id)
{
  $query = '
SELECT 1
  FROM ' . IMAGES_TABLE . ' AS i
  INNER JOIN ' . IMAGE_CATEGORY_TABLE . ' AS ic ON ic.image_id = i.id
  WHERE i.id = ' . intval($image_id) . '
  ' . get_sql_condition_FandF(
        array('forbidden_categories' => 'ic.category_id', 'visible_images' => 'i.id'),
        'AND'
      ) . '
  LIMIT 1
;';
  return pwg_db_num_rows(pwg_query($query)) > 0;
}

/**
 * Contrôle serveur d'un webservice du plugin (le masquage du bouton ne protège rien) :
 * admin/webmestre, ou membre du groupe FaceTag autorisé sur cette photo et qui la voit.
 * Avec $need_token, le pwg_token de la session est exigé (écritures, contre les appels CSRF).
 *
 * @return PwgError|null null si l'accès est accordé
 */
function face_tag_write_ws_guard($params, $need_token)
{
  global $user;

  if ($need_token
      && (empty($params['pwg_token']) || $params['pwg_token'] !== get_pwg_token()))
  {
    return new PwgError(403, 'Invalid security token');
  }

  if (is_admin())
  {
    return null;
  }

  $image_id = empty($params['image_id']) ? 0 : intval($params['image_id']);
  if (is_a_guest() || empty($user['id']) || $image_id <= 0)
  {
    return new PwgError(401, 'Access denied');
  }

  include_once(FACETAGWRITE_PATH . 'lib/rights_manager.php');
  if (!user_in_facetag_group($user['id'])
      || !can_user_tag_image($user['id'], $image_id)
      || !face_tag_write_image_visible($image_id))
  {
    return new PwgError(403, 'Access denied');
  }

  return null;
}

//---------------------------------------------------------------------------
function face_tag_write_add_button()
{
  global $template, $picture, $user;
  
  // Vérifier les droits d'accès
  if (!face_tag_write_check_access())
  {
    return;
  }
 
  $query = '
  SELECT path, file, comment
  FROM ' . IMAGES_TABLE . '
  WHERE id = ' . intval($picture['current']['id']);
  
  $result = pwg_query($query);
  $row = pwg_db_fetch_assoc($result);
  
  if (!$row) return;
  
  $original_path = $row['path'];
  $image_url = embellish_url(get_root_url() . $original_path);

  // Un attribut class="..." dans le HTML indique une page élaborée dépendant de CSS externe
  // (ex. collée depuis un logiciel tiers) : on passe alors la description en lecture seule
  // pour ne pas risquer de la dégrader avec l'éditeur (même logique que geo_tag_editor).
  $description_is_readonly = (bool) preg_match('/class\s*=\s*["\']/i', $row['comment'] ?? '');

  // Compatibilité pdp : laisser le plugin de protection réécrire l'URL si actif
  // (redirige vers serve_original.php?id=X qui vérifie les droits avant de servir)
  include_once(PHPWG_ROOT_PATH . 'include/derivative.inc.php');
  $src_image = new SrcImage(array(
    'id'   => $picture['current']['id'],
    'path' => $row['path'],
    'file' => $row['file'],
  ));
  $image_url = trigger_change('get_original_url', $image_url, $src_image);

  $save_url = get_root_url() . 'ws.php?format=json&method=facetagwrite.saveXMP';
  $pwg_token = get_pwg_token();   // 2.4b.5 : exigé par saveXMP / restoreOriginal
  
  // Vérifier si le fichier de backup .original existe
  $real_local_path = face_tag_write_resolve_path($row['path']);
  $has_original = file_exists($real_local_path . '.original') ? 'true' : 'false';

  // Textes traduits
  $tag_text = l10n('Taguer');
  $tag_title = l10n('Taguer les visages');

  // VERSION 1 : Thème par défaut - SANS styles inline
  $button_html = '
    <a href="#" 
       id="facetag-open-editor"
       data-image-id="' . $picture['current']['id'] . '"
       data-image-src="' . $image_url . '"
       data-save-url="' . $save_url . '"
       data-pwg-token="' . $pwg_token . '"
       data-has-original="' . $has_original . '"
       data-description="' . htmlspecialchars($row['comment'] ?? '', ENT_QUOTES, 'UTF-8') . '"
       data-description-is-readonly="' . ($description_is_readonly ? 'true' : 'false') . '"
       class="pwg-state-default pwg-button" 
       title="' . $tag_title . '" 
       rel="nofollow">
      <span class="facetag-icon">' . FACETAGWRITE_ICON . '</span>
      <span class="pwg-button-text">' . $tag_text . '</span>
    </a>';

  // VERSION 2 : Thèmes Bootstrap - SANS styles inline
  if ($user['theme'] == 'bootstrapdefault' || $user['theme'] == 'bootstrap_darkroom') {
    $button_html = '
      <a href="#" 
         id="facetag-open-editor"
         data-image-id="' . $picture['current']['id'] . '"
         data-image-src="' . $image_url . '"
         data-save-url="' . $save_url . '"
         data-pwg-token="' . $pwg_token . '"
         data-has-original="' . $has_original . '"
         data-description="' . htmlspecialchars($row['comment'] ?? '', ENT_QUOTES, 'UTF-8') . '"
       data-description-is-readonly="' . ($description_is_readonly ? 'true' : 'false') . '"
         class="btn btn-primary" 
         title="' . $tag_title . '" 
         rel="nofollow">
        ' . FACETAGWRITE_ICON . ' ' . $tag_text . '
      </a>';
  }
  
  $template->add_picture_button($button_html);
}
// ==================== WEB SERVICE ====================
add_event_handler('ws_add_methods', 'face_tag_write_ws_methods');

function face_tag_write_ws_methods($arr)
{
  $service = &$arr[0];

  //----------------------------
  $service->addMethod(
  'facetagwrite.getFaces',
  'facetagwrite_ws_get_faces',
  array(
    'image_id' => array('default' => null),
  ),
  'Récupère les faces déjà parsées d\'une image',
  null,
  array()   // 2.4b.5 : admin_status n'existe pas dans Piwigo ; photo visible exigée dans la fonction
);

  
  $service->addMethod(
    'facetagwrite.checkName',
    'face_tag_write_ws_check_name',
    array(
      'name' => array('default' => null),
      'image_id' => array('default' => null, 'type' => WS_TYPE_INT),
    ),
    'Indique si un nom de visage existe déjà comme tag ordinaire (lecture seule)',
    null,
    array()   // droits vérifiés dans la fonction (face_tag_write_ws_guard)
  );

  $service->addMethod(
    'facetagwrite.getXMP',
    'face_tag_write_get_xmp',
    array(
      'image_id' => array('default' => null, 'type' => WS_TYPE_INT),
    ),
    'Récupère les données XMP des visages (face_tag_write)',
    null,
    array()   // droits vérifiés dans la fonction (face_tag_write_ws_guard)
  );
  
  $service->addMethod(
    'facetagwrite.saveXMP',
    'face_tag_write_save_xmp',
    array(
      'image_id' => array('default' => null, 'type' => WS_TYPE_INT),
      'faces' => array('default' => null, 'type' => WS_TYPE_NOTNULL),
      'pwg_token' => array('default' => null),
      'remove_unframed' => array('default' => null), // 2.5.4 : JSON, noms sans cadre à retirer
    ),
    'Sauvegarde les données XMP des visages (face_tag_write)',
    null,
    array('post_only' => true)   // droits + pwg_token vérifiés dans la fonction
  );

  $service->addMethod(
    'facetagwrite.restoreOriginal',
    'face_tag_write_restore_original',
    array(
      'image_id' => array('default' => null, 'type' => WS_TYPE_INT),
      'pwg_token' => array('default' => null),
    ),
    'Restaure le fichier .original (supprime tous les tags)',
    null,
    array('post_only' => true)   // droits + pwg_token vérifiés dans la fonction
  );
}

// ==================== WEB SERVICE POUR LIRE LES XMP ====================
function face_tag_write_get_xmp($params, &$service)
{
  // 2.4b.5 : contrôle des droits côté serveur
  $denied = face_tag_write_ws_guard($params, false);
  if ($denied)
  {
    return $denied;
  }
  
  header('Content-Type: application/json; charset=UTF-8');
  
  $old_error_reporting = error_reporting(E_ERROR | E_PARSE);
  $old_display_errors = ini_get('display_errors');
  ini_set('display_errors', '0');

  //*error_log('**** DEBUT LOG ****');
  
  //*error_log('1 (333) Image ID -> ' . $params['image_id']);
  
  if (empty($params['image_id']))
  {
    //*error_log('ERROR (337) : Missing image_id');
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return new PwgError(WS_ERR_INVALID_PARAM, 'Missing image_id');
  }
  
  $query = '
  SELECT path
  FROM ' . IMAGES_TABLE . '
  WHERE id = ' . intval($params['image_id']);
  
  $result = pwg_query($query);
  $row = pwg_db_fetch_assoc($result);

  //error_log('STEP1: Query executed');
  
  if (!$row)
  {
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return new PwgError(404, 'Image not found');
  }
  
  
  $real_local_path = face_tag_write_resolve_path($row['path']);

  if ($real_local_path === false) {
    error_log('❌ Impossible de résoudre le chemin du fichier');
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return new PwgError(500, 'Cannot resolve file path');
  }

  if (!file_exists($real_local_path)) {
    error_log('❌ Le fichier n\'existe pas: ' . $real_local_path);
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return new PwgError(404, 'File not found at resolved path');
  }

  //*error_log('=== GET XMP ===');
  //*error_log('2 (378) Fichier local -> ' . $real_local_path);

  // Créer un fichier temporaire
  $temp_dir = PHPWG_ROOT_PATH . '_data/tmp';
  if (!is_dir($temp_dir)) {
    mkdir($temp_dir, 0755, true);
    if (!is_dir($temp_dir)) {
      error_log("Créer un repertoire tmp, ./_data/tmp avec des droits en écriture");
    }
  } else {
    //*error_log("3 - le rep ./_data/tmp existe");
  }


  $temp_file = $temp_dir . '/facetag_write_' . uniqid() . '.jpg';

  // Lire le fichier local directement (pas de allow_url_fopen nécessaire)
  $image_content = @file_get_contents($real_local_path);
  if ($image_content === false) {
    //*error_log('ERROR: file_get_contents du fichier local FAILED');
    $last_error = error_get_last();
    if ($last_error) {
      //*error_log('ERROR: PHP error = ' . $last_error['message']);
    }
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return new PwgError(500, 'Cannot read image file');
  }

  //*error_log('STEP2B: file_get_contents SUCCESS, size = ' . strlen($image_content) . ' bytes');

  @file_put_contents($temp_file, $image_content);
  //error_log('STEP3: Temp file size = ' . filesize($temp_file) . ' octets');
  //*error_log('Temp file size = ' . filesize($temp_file) . ' octets');

  // 2.6.1 (issue #7) : JPEG lu par segments, sans ImageMagick ; autres formats : wrapper
  $jpeg_xmp = face_tag_write_jpeg_xmp($temp_file);
  if ($jpeg_xmp !== null) {
    $xmp_data = $jpeg_xmp ? array('_raw_xmp' => $jpeg_xmp) : array();
  } elseif (function_exists('facetag_extract_xmp')) {
    //error_log('STEP4: Using facetag_extract_xmp');
    $xmp_data = facetag_extract_xmp($temp_file);
  } else {
    //*error_log('STEP4: Using face_tag_write_extract_xmp');
    $xmp_data = face_tag_write_extract_xmp($temp_file);
  }

  // Check if extraction had an error
  if (isset($xmp_data['error'])) {
    //*error_log('ERROR: XMP extraction failed - ' . $xmp_data['error']);
    @unlink($temp_file);
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return array(
      'stat' => 'ok',
      'result' => array(
        'xmp' => array('_raw_xmp' => '', 'error' => $xmp_data['error']),
        'orientation' => 1
      )
    );
  }
  
  // Récupérer l'orientation EXIF
  $orientation = 1;
  if (function_exists('exif_read_data')) {
    //error_log('STEP5: Reading EXIF');
    $exif = @exif_read_data($temp_file);
    if ($exif && isset($exif['Orientation'])) {
      $orientation = $exif['Orientation'];
      //error_log('STEP5: Orientation = ' . $orientation); 
    }else{
      //error_log('STEP5: No orientation found, using 1'); 
    }
  }else{
    //*error_log('ERROR: exif_read_data not available'); 
  }
  
  // Nettoyer
  @unlink($temp_file);
  
  error_reporting($old_error_reporting);
  ini_set('display_errors', $old_display_errors);
  
  //*error_log('SUCCESS: Returning data');

  // === AJOUT : Parser les faces côté serveur ===
  require_once(FACETAGWRITE_PATH . 'lib/metadata_reader.php');
  $reader = new FaceTagMetadataReader();
  $metadata = $reader->readAll($real_local_path);
  
  $faces = isset($metadata['xmp']['faces']) ? $metadata['xmp']['faces'] : array();
  
  //*error_log('Faces parsées côté serveur: ' . count($faces));
  
  // Ajouter les faces au XMP
  if (!isset($xmp_data['faces'])) {
    $xmp_data['faces'] = $faces;
  }

  // 2.5.4 : personnes nommées dans le fichier sans cadre (liste à part dans la modale)
  $xmp_data['unframed'] = facetagwrite_unframed_list($real_local_path);

  return array(
    'stat' => 'ok',
    'result' => array(
      'xmp' => $xmp_data,
      'image_id' => $params['image_id'],
      'orientation' => $orientation
    )
  );
}

// ==================== LECTURE DU XMP D'UN JPEG (2.6.1) ====================
/**
 * XMP principal d'un JPEG, lu par segments en PHP (lib/jpeg_segments.php), comme à l'écriture.
 * Ne dépend pas d'ImageMagick : avec ImageMagick 7 en ligne de commande, l'avertissement de
 * dépréciation de « convert » se mêlait au XMP lu, et les cadres disparaissaient (issue #7).
 *
 * @return string|false|null XMP, false si le JPEG n'en a pas, null si ce n'est pas un JPEG lisible
 */
function face_tag_write_jpeg_xmp($image_path)
{
  $data = @file_get_contents($image_path);
  if ($data === false || substr($data, 0, 2) !== "\xFF\xD8") {
    return null;
  }
  $meta = facetagwrite_jpeg_read_meta($data);
  if ($meta === null) {
    return null;
  }
  return ($meta['xmp'] !== false && trim($meta['xmp']) !== '') ? $meta['xmp'] : false;
}

// ==================== FONCTION D'EXTRACTION XMP ====================
function face_tag_write_extract_xmp($image_path)
{
  try
  {
    // Use wrapper for fallback support
    $imagick = ImagickWrapper::load($image_path);

    if ($imagick->hasError())
    {
      return array('error' => $imagick->getError());
    }

    $properties = $imagick->getImageProperties();

    $xmp_data = array();

    foreach ($properties as $key => $value)
    {
      if (strpos($key, 'xmp:') === 0 ||
          strpos($key, 'dc:') === 0 ||
          strpos($key, 'Iptc4xmpCore:') === 0 ||
          strpos($key, 'mwg-rs:') === 0 ||
          strpos($key, 'MP:') === 0)
      {
        $xmp_data[$key] = $value;
      }
    }

    $xmp_profile = $imagick->getImageProfile('xmp');
    if ($xmp_profile)
    {
      $xmp_data['_raw_xmp'] = $xmp_profile;
    }

    $imagick->clear();
    $imagick->destroy();

    return $xmp_data;
  }
  catch (Exception $e)
  {
    return array('error' => $e->getMessage());
  }
}

// ==================== WEB SERVICE POUR SAUVEGARDER ====================
function face_tag_write_save_xmp($params, &$service)
{
  // 2.4b.5 : contrôle des droits côté serveur + jeton de session
  $denied = face_tag_write_ws_guard($params, true);
  if ($denied)
  {
    return $denied;
  }
  
  header('Content-Type: application/json; charset=UTF-8');
  
  $old_error_reporting = error_reporting(E_ERROR | E_PARSE);
  $old_display_errors = ini_get('display_errors');
  ini_set('display_errors', '0');
  
  //*error_log('=== SAVE XMP REQUEST ===');

// Nettoyer les anciens fichiers temporaires (>1h)
$temp_dir = PHPWG_ROOT_PATH . '_data/tmp';
if (is_dir($temp_dir)) {
  $files = glob($temp_dir . '/facetag_*');
  $now = time();
  foreach ($files as $file) {
    if (is_file($file) && ($now - filemtime($file)) > 3600) {
      @unlink($file);
    }
  }
}

  
  if (empty($params['image_id']))
  {
    error_log('Missing image_id');
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return new PwgError(WS_ERR_INVALID_PARAM, 'Missing image_id');
  }
  
  if (empty($params['faces']))
  {
    error_log('ERREUR Missing faces data');
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return new PwgError(WS_ERR_INVALID_PARAM, 'Missing faces data');
  }
  
 // Récupérer la description - forcer null si vide    ---------------------------------------------------------        V1.9A

$description = isset($params['description']) ? stripslashes(trim($params['description'])) : null;
if ($description === '') {
  $description = null;
  //*error_log('Description vide - sera supprimée');
} else if ($description !== null) {
  //*error_log('Description reçue: ' . strlen($description) . ' caractères');
} else {
  //*error_log('Description non fournie (null)');
}

// La description n'est envoyée par le JS que si le champ était éditable (pas en lecture seule).
// Si elle n'a pas été envoyée, on ne touche ni à l'IPTC ni au commentaire en base : on garde
// tel quel ce qui existe déjà (voir $comment_to_keep plus bas).
$description_sent = isset($params['description']);
  
 $faces_json = $params['faces'];

 //error_log('FACES JSON reçu (raw bytes): ' . bin2hex(substr($faces_json, 0, 100)));

  
  if (strpos($faces_json, '\\"') !== false) {
    $faces_json = stripslashes($faces_json);
  }
  
  $faces = json_decode($faces_json, true);
  
  
 
  if (!is_array($faces))
  {
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return new PwgError(WS_ERR_INVALID_PARAM, 'Invalid faces data');
  }
  
  // 2.5.4 : noms sans cadre à retirer (liste de noms, JSON) ; revérifiés sur le fichier à l'écriture
  $remove_unframed = array();
  if (!empty($params['remove_unframed'])) {
    $decoded = json_decode(stripslashes($params['remove_unframed']), true);
    if (!is_array($decoded)) {
      $decoded = json_decode($params['remove_unframed'], true);
    }
    if (is_array($decoded)) {
      foreach ($decoded as $n) {
        if (is_string($n) && trim($n) !== '') {
          $remove_unframed[] = trim($n);
        }
      }
    }
  }

  // Permettre tableau vide pour supprimer tous les tags
  if (count($faces) === 0) {
    //*error_log('-> Suppression de tous les visages (tableau vide)');
  }
  
  //*error_log('-> ' . count($faces) . ' visages à  enregistrer');
  
  $query = '
  SELECT path, comment
  FROM ' . IMAGES_TABLE . '
  WHERE id = ' . intval($params['image_id']);
  
  $result = pwg_query($query);
  $row = pwg_db_fetch_assoc($result);
  
  if (!$row)
  {
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return new PwgError(404, 'Image not found');
  }
  
  // Valeur de comment à réaffirmer en base après l'écriture des métadonnées :
  // - description envoyée -> c'est la nouvelle valeur (HTML riche compris, peut être null pour effacer)
  // - description non envoyée (champ en lecture seule) -> on garde la valeur actuelle en base
  $comment_to_keep = $description_sent ? $description : $row['comment'];
  
  // Construire le chemin local et le résoudre (gère les liens symboliques)
  $real_local_path = face_tag_write_resolve_path($row['path']);

  //*error_log('Fichier local: ' . $real_local_path);

  if ($real_local_path === false) {
    //*error_log('❌ Impossible de résoudre le chemin du fichier');
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return new PwgError(500, 'Cannot resolve file path');
  }

  //*error_log('Chemin local résolu: ' . $real_local_path);

  // Vérifier que le fichier existe et est accessible
  if (!file_exists($real_local_path)) {
    //*error_log('❌ Le fichier n\'existe pas: ' . $real_local_path);
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return new PwgError(404, 'File not found at resolved path');
  }

  // Vérifier les permissions en lecture
  if (!is_readable($real_local_path)) {
    //*error_log('❌ Le fichier n\'est pas lisible');
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return new PwgError(403, 'File is not readable');
  }

  // Créer un répertoire temporaire si nécessaire
  $temp_dir = PHPWG_ROOT_PATH . '_data/tmp';
  if (!is_dir($temp_dir)) {
    mkdir($temp_dir, 0755, true);
    if (!is_dir($temp_dir)) {
      //*error_log('⚠️ Impossible de créer le répertoire temporaire');
      error_reporting($old_error_reporting);
      ini_set('display_errors', $old_display_errors);
      return new PwgError(500, 'Cannot create temporary directory');
    }
  }

  // Créer un fichier temporaire pour lire les métadonnées originales
  $temp_file = $temp_dir . '/facetag_write_' . uniqid() . '.jpg';
  $temp_for_reading = $temp_dir . '/facetag_read_' . uniqid() . '.jpg';

  // Copier le fichier original vers le fichier temporaire (pour écriture)
  if (!@copy($real_local_path, $temp_file)) {
    //*error_log('❌ Impossible de copier le fichier vers le fichier temporaire');
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return new PwgError(500, 'Cannot copy file to temporary location');
  }

  // Copier aussi pour lecture des métadonnées
  if (!@copy($real_local_path, $temp_for_reading)) {
    //*error_log('❌ Impossible de copier le fichier pour la lecture des métadonnées');
    @unlink($temp_file);
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return new PwgError(500, 'Cannot copy file for metadata reading');
  }
  
  //*error_log('Fichier pour lecture métadonnées: ' . $temp_for_reading);
  
// ------------------------- BACKUP . original ------------------------------------------------------- V2.1
  // Récupérer le paramètre save_original depuis la requête 
$save_original_param = isset($params['save_original']) ? $params['save_original'] : null;

// Si non fourni dans la requête, utiliser la config par défaut
if ($save_original_param === null) {
  $config_string = conf_get_param('face_tag_editor_config', false);
  $config = $config_string ? unserialize($config_string) : array();
  $save_original = isset($config['save_original']) ? $config['save_original'] : true;
} else {
  // Convertir en booléen (au cas où c'est une string 'true'/'false' depuis JS)
  $save_original = ($save_original_param === 'true' || $save_original_param === true || $save_original_param === 1);
}

// Créer backup SEULEMENT si activé
$backup_path = $real_local_path . '.original';
$backup_created = false;

if ($save_original && !file_exists($backup_path)) {
  if (@copy($real_local_path, $backup_path)) {
    @chmod($backup_path, 0444);
    $backup_created = true;
    //*error_log('Backup créé');
  }
} else {
  if (!$save_original) {
    //*error_log('Création backup désactivée dans la config');
  } else {
    //*error_log('Backup existe déjà');
  }
}

//----------------------------------------------------------------------------------------------------------
  
  // IMPORTANT : Toujours rendre le fichier writable avant modification
  // (car il peut avoir été mis en 0644 lors d'une précédente sauvegarde)
  @chmod($real_local_path, 0666);
  //*error_log('Permissions du fichier mises à 0666 pour permettre l\'écriture');
  
// ✅ AJOUTER CE LOG
//$perms = fileperms($real_local_path);
//error_log('Permissions actuelles: ' . decoct($perms & 0777));


  
  // Noms des visages présents AVANT l'écriture : sert à retirer du registre facetag_person_tags
  // les noms qui disparaissent de la photo (voir face_tag_write_unregister_removed_faces()).
  // null = fichier illisible -> aucun retrait (prudence).
  $previous_face_names = face_tag_write_face_names_in_file($real_local_path);

  $writer = new FaceTagMetadataWriterSimple();
  $merger = new FaceTagMetadataMerger();
  
  // Fusionner métadonnées (on passe le fichier de lecture pour lire les métadonnées existantes)
  $merged_data = $merger->merge($temp_for_reading, $faces);
  //*error_log('Métadonnées fusionnées');
  
  // Nettoyer le fichier de lecture
  @unlink($temp_for_reading);
  
  // Dériver une version texte brut de la description pour l'IPTC (2#120 ne supporte pas le HTML) ;
  // ne l'écrire dans le fichier que si elle a été explicitement envoyée par le client.
  $iptc_description = ($description !== null) ? face_tag_html_to_plain_text($description) : null;
  
  // Écrire métadonnées sur le fichier temporaire
  try {
    $result = $writer->writeMetadata($temp_file, $faces, $merged_data, $iptc_description, $description_sent);
  } catch (Exception $e) {
    //*error_log('Exception: ' . $e->getMessage());
    @unlink($temp_file);
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return new PwgError(500, 'Exception: ' . $e->getMessage());
  }
  
  // 2.5.4 : noms sans cadre retirés du fichier temporaire, avant qu'il remplace la photo.
  // Retire aussi les régions sans zone d'un nom qui a maintenant un cadre (doublon). JPEG seulement.
  $unframed_removed = array();
  if ($result['success'])
  {
    $tmp_data = @file_get_contents($temp_file);
    $u = ($tmp_data === false) ? array('error' => 'fichier_illisible')
      : facetagwrite_unframed_remove_data($tmp_data, $remove_unframed, facetagwrite_person_roots());
    if ($u['error'] !== null && !empty($remove_unframed))
    {
      @unlink($temp_file);
      error_reporting($old_error_reporting);
      ini_set('display_errors', $old_display_errors);
      return new PwgError(500, 'Cannot remove names without a face frame: ' . $u['error']);
    }
    if ($u['error'] === null && $u['changed'])
    {
      if (@file_put_contents($temp_file, $u['data']) !== strlen($u['data']))
      {
        @unlink($temp_file);
        error_reporting($old_error_reporting);
        ini_set('display_errors', $old_display_errors);
        return new PwgError(500, 'Cannot write temporary file');
      }
      $unframed_removed = $u['removed'];
      // Tags Piwigo : le mot-clé simple retiré du fichier ne doit pas être reposé sur la photo
      if (!empty($u['leaf_removed']))
      {
        $merged_data['all_subjects'] = array_values(array_diff($merged_data['all_subjects'], $u['leaf_removed']));
      }
    }

    // 2.5.5 : champs secondaires (XPKeywords, LastKeywordXMP, mediapro:CatalogSets,
    // acdsee:categories) mis d'accord avec les personnes écrites. Un échec ne bloque pas
    // l'enregistrement : ces champs restent alors comme avant (comportement jusqu'à 2.5.4).
    $tmp_data = @file_get_contents($temp_file);
    if ($tmp_data !== false)
    {
      $known = array_merge(is_array($previous_face_names) ? $previous_face_names : array(), $remove_unframed);
      $sec = facetagwrite_sec_sync_data($tmp_data, facetagwrite_person_roots(), $known);
      if ($sec['error'] === null && $sec['changed'])
      {
        if (@file_put_contents($temp_file, $sec['data']) !== strlen($sec['data']))
        {
          @file_put_contents($temp_file, $tmp_data); // retour à l'état d'avant cette étape
        }
      }
      elseif ($sec['error'] !== null)
      {
        error_log('face_tag_editor: champs secondaires non mis à jour : ' . $sec['error']);
      }
    }
  }

  if ($result['success'])
  {
    //*error_log(' XMP écrit sur fichier temporaire');

    // Essayer d'écrire sur le chemin résolu
    //*error_log('>> main.inc.php');
    //*error_log('Tentative copie vers: ' . $real_local_path);
    //*error_log('Fichier existe: ' . (file_exists($real_local_path) ? 'OUI' : 'NON'));
    //*error_log('Writable: ' . (is_writable($real_local_path) ? 'OUI' : 'NON'));
    
    if (@copy($temp_file, $real_local_path)) {
      //*error_log('Fichier copié vers: ' . $real_local_path);
      @chmod($real_local_path, 0644);
      // Forcer le vidage du cache PHP et système
      clearstatcache(true, $real_local_path);
      // Mettre à jour la date de modification pour forcer le rechargement
      @touch($real_local_path);
      //*error_log('Cache vidé et date de modification mise à jour');
    } else {
      //*error_log('Échec copie - Dernière tentative: écriture directe');

      // Dernière tentative : lire le temp et écrire directement
      $content = file_get_contents($temp_file);
      if (@file_put_contents($real_local_path, $content) !== false) {
        //*error_log('Écriture directe réussie');
        @chmod($real_local_path, 0644);
        // Forcer le vidage du cache PHP et système
        clearstatcache(true, $real_local_path);
        // Mettre à jour la date de modification pour forcer le rechargement
        @touch($real_local_path);
        //*error_log('Cache vidé et date de modification mise à jour');
      } else {
        //*error_log('Toutes les méthodes ont échoué');
        @unlink($temp_file);
        error_reporting($old_error_reporting);
        ini_set('display_errors', $old_display_errors);
        return new PwgError(500, 'Cannot write to file - check permissions on: ' . $real_local_path);
      }
    }

    // Nettoyer le fichier temporaire
    @unlink($temp_file);
    
    // Régénérer les miniatures  
    
    try {
      face_tag_write_regenerate_metadata($params['image_id'], $faces, $comment_to_keep, $real_local_path, $merged_data['all_subjects']);
      //*error_log(' Métadata synchronisées');
    } catch (Exception $e) {
      //*error_log('Erreur synchro metadonnées: ' . $e->getMessage());
    }

    try {
      face_tag_write_register_facetag_person_tags($params['image_id'], $faces);
    } catch (Exception $e) {
      error_log('face_tag_editor: erreur enregistrement facetag_person_tags: ' . $e->getMessage());
    }

    try {
      if ($previous_face_names !== null) {
        face_tag_write_unregister_removed_faces($params['image_id'], $previous_face_names, $faces);
      }
    } catch (Exception $e) {
      error_log('face_tag_editor: erreur retrait facetag_person_tags: ' . $e->getMessage());
    }

    
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    
    $response = array(
      'stat' => 'ok',
      'message' => 'XMP saved successfully',
      'faces_count' => count($faces),
      'backup_created' => $backup_created,
      'unframed_removed' => $unframed_removed
    );
    
    // Propager le warning si exiftool manque
    if (isset($result['warning'])) {
      $response['warning'] = $result['warning'];
      //*error_log('⚠ Warning propagé au client: ' . $result['warning']);
    }
    
    return $response;

  }
  else
  {
    //*error_log(' Échec écriture XMP: ' . $result['error']);
    @unlink($temp_file);
    error_reporting($old_error_reporting);
    ini_set('display_errors', $old_display_errors);
    return new PwgError(500, 'Failed to write XMP: ' . $result['error']);
  }
}

// ==================== SYNCHRONISATION DES METADONNEES ====================
/**
 * Met à jour les tags Piwigo de la photo d'après l'ensemble exact des
 * mots-clés qui viennent d'être écrits dans le fichier (visages ET tags
 * généraux préexistants comme "Scan Alain"), et rafraîchit les champs
 * impactés par la réécriture (taille, date de synchro).
 *
 * N'appelle PAS sync_metadata() : cette fonction core RELIT le fichier et
 * reconstruit les tags depuis les métadonnées IPTC/EXIF, ce qui s'est avéré
 * peu fiable lors d'une mise à jour (ex: un tiret dans un nom disparaît).
 * On utilise ici $all_subjects, la liste EXACTE déjà calculée par
 * FaceTagMetadataMerger et utilisée par le writer pour composer le XMP/IPTC
 * — la même source de vérité, sans repasser par un roundtrip fichier ->
 * Piwigo. Remplace entièrement les tags de la photo par cet ensemble : un
 * tag qui n'est plus dans $all_subjects (visage renommé/retiré) est retiré,
 * ceux qui manquent sont ajoutés.
 *
 * Réaffirme aussi systématiquement la colonne 'comment' (désignation) avec la valeur voulue
 * par l'appelant ($description, HTML riche compris) : c'est la seule mise à jour de ce champ,
 * donc l'appelant doit y passer soit la nouvelle valeur envoyée par le client, soit la valeur
 * actuelle inchangée si le client n'en a pas envoyé (voir $comment_to_keep dans
 * face_tag_write_save_xmp()).
 *
 * @param int $image_id
 * @param array $faces Visages actuellement tagués (chaque élément a une clé 'name') — non utilisé directement ici, gardé pour compat d'appel
 * @param string|null $description Valeur voulue pour piwigo_images.comment (HTML riche compris), null pour effacer
 * @param string|null $file_path Chemin réel du fichier réécrit sur le disque
 * @param array $all_subjects Liste exacte des mots-clés écrits dans le fichier (issus de FaceTagMetadataMerger::merge()['all_subjects'])
 */
function face_tag_write_regenerate_metadata($image_id, $faces = array(), $description = null, $file_path = null, $all_subjects = array())
{
  if (!function_exists('tag_id_from_tag_name')) {
    include_once(PHPWG_ROOT_PATH . 'admin/include/functions.php');
  }

  $names = array();
  foreach ($all_subjects as $name)
  {
    $name = trim((string)$name);
    if ($name !== '' && !in_array($name, $names))
    {
      $names[] = $name;
    }
  }

  if (empty($names))
  {
    // Aucun mot-clé du tout (ni visage, ni tag général) : la photo perd tous ses tags.
    pwg_query('DELETE FROM ' . IMAGE_TAG_TABLE . ' WHERE image_id = ' . intval($image_id) . ';');
  }
  else
  {
    $tag_ids = array();
    foreach ($names as $name)
    {
      // tag_id_from_tag_name() interpole le nom dans une requête SQL sans
      // l'échapper (bug connu du cœur) : tous les appelants du cœur
      // pré-échappent avec addslashes() avant l'appel (voir
      // get_sync_metadata() dans admin/include/functions_metadata.php), on
      // fait de même ici sinon un nom avec apostrophe (ex: "Gigi D'Alessio")
      // ne correspond jamais au tag existant et un doublon est créé à chaque
      // sauvegarde.
      $tag_ids[] = tag_id_from_tag_name(addslashes($name));
    }
    $tag_ids = array_unique($tag_ids);

    // Retire les tags qui ne correspondent plus à un mot-clé du fichier
    pwg_query('
DELETE FROM ' . IMAGE_TAG_TABLE . '
  WHERE image_id = ' . intval($image_id) . '
    AND tag_id NOT IN (' . implode(',', $tag_ids) . ')
;');

    $existing_tag_ids = query2array('
SELECT tag_id
  FROM ' . IMAGE_TAG_TABLE . '
  WHERE image_id = ' . intval($image_id) . '
    AND tag_id IN (' . implode(',', $tag_ids) . ')
;', null, 'tag_id');

    $missing_tag_ids = array_diff($tag_ids, $existing_tag_ids);
    if (!empty($missing_tag_ids))
    {
      $inserts = array();
      foreach ($missing_tag_ids as $tag_id)
      {
        $inserts[] = array('image_id' => $image_id, 'tag_id' => $tag_id);
      }
      mass_inserts(IMAGE_TAG_TABLE, array('image_id', 'tag_id'), $inserts);
    }
  }

  // Réaffirmer la désignation (comment) en base : c'est la seule mise à jour de ce champ, elle
  // doit donc couvrir tous les cas (nouvelle valeur HTML riche, effacement, ou valeur inchangée
  // transmise telle quelle par l'appelant quand la description n'a pas été envoyée par le client).
  $comment_sql = ($description === null || strlen($description) == 0)
    ? 'NULL'
    : "'" . pwg_db_real_escape_string($description) . "'";
  pwg_query('UPDATE ' . IMAGES_TABLE . ' SET comment = ' . $comment_sql . ' WHERE id = ' . intval($image_id) . ';');

  // Le fichier a été réécrit sur le disque (métadonnées ajoutées/modifiées) :
  // on rafraîchit sa taille et sa date de synchro sans repasser par
  // sync_metadata().
  $update_fields = array('date_metadata_update' => "'" . date('Y-m-d') . "'");
  if ($file_path !== null && is_file($file_path))
  {
    $filesize_kb = @filesize($file_path);
    if ($filesize_kb !== false)
    {
      $update_fields['filesize'] = intval(floor($filesize_kb / 1024));
    }
  }
  $set_clauses = array();
  foreach ($update_fields as $field => $value)
  {
    $set_clauses[] = $field . ' = ' . $value;
  }
  pwg_query('UPDATE ' . IMAGES_TABLE . ' SET ' . implode(', ', $set_clauses) . ' WHERE id = ' . intval($image_id) . ';');

  invalidate_user_cache();
  //*error_log('✓ Tags Piwigo mis à jour directement pour image ' . $image_id);

  return true;
}

// ==================== INTÉGRATION AVEC LE PLUGIN face_tag ====================
/**
 * Le plugin face_tag peut masquer les tags de visage du nuage de tags public, via un registre
 * (table facetag_person_tags, tag_id -> is_face_tag=1) qu'il relit à chaque affichage du nuage
 * si son option "masquer les tags visage" est cochée. Cette politique d'affichage (option +
 * filtrage) reste entièrement dans face_tag, inchangée.
 *
 * En revanche, la tenue à jour du registre lui-même NE DOIT PAS dépendre de l'état d'activation
 * de face_tag : si face_tag est désactivé temporairement pendant qu'on crée/renomme des visages
 * avec face_tag_editor, puis réactivé, les tags créés dans l'intervalle doivent déjà être dans
 * le registre - sinon ils restent visibles dans le nuage jusqu'à un scan manuel, comme si
 * l'option avait été "annulée" (cas remonté par l'utilisateur le 2026-08-17). On enregistre donc
 * ici systématiquement, à chaque sauvegarde de visages, que face_tag soit actif ou non, avec
 * exactement la même requête SQL que face_tag utilise pour ses propres écritures (même table,
 * mêmes règles de préservation d'une ligne 'manual').
 *
 * @return string Nom complet (avec préfixe) de la table facetag_person_tags
 */
function face_tag_write_ensure_facetag_person_tags_table()
{
  global $prefixeTable;
  $table = $prefixeTable . 'facetag_person_tags';

  // Même définition que facetag_ensure_sync_tables() dans face_tag/admin/functions.inc.php :
  // indépendante de face_tag pour que la table existe même s'il n'a jamais été activé.
  pwg_query('
CREATE TABLE IF NOT EXISTS ' . $table . ' (
  tag_id           INT UNSIGNED NOT NULL,
  is_face_tag      TINYINT(1)   NOT NULL DEFAULT 1,
  source           ENUM(\'auto\',\'manual\') NOT NULL DEFAULT \'auto\',
  example_image_id INT UNSIGNED NULL,
  updated_at       DATETIME NOT NULL,
  PRIMARY KEY (tag_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;');

  return $table;
}

/**
 * Enregistre les tag_id des visages de la photo dans le registre facetag_person_tags,
 * inconditionnellement (voir docblock ci-dessus).
 *
 * @param int $image_id
 * @param array $faces Visages actuellement tagués (chaque élément a une clé 'name')
 */
function face_tag_write_register_facetag_person_tags($image_id, $faces)
{
  if (empty($faces))
  {
    return;
  }

  if (!function_exists('tag_id_from_tag_name'))
  {
    include_once(PHPWG_ROOT_PATH . 'admin/include/functions.php');
  }

  $names = array();
  foreach ($faces as $face)
  {
    if (empty($face['name']))
    {
      continue;
    }
    $name = trim((string)$face['name']);
    if ($name !== '' && !in_array($name, $names))
    {
      $names[] = $name;
    }
  }

  if (empty($names))
  {
    return;
  }

  $person_tags_table = face_tag_write_ensure_facetag_person_tags_table();
  $now = date('Y-m-d H:i:s');

  foreach ($names as $name)
  {
    // Même pré-échappement que dans face_tag_write_regenerate_metadata() ci-dessus.
    $tag_id = tag_id_from_tag_name(addslashes($name));

    pwg_query('
INSERT INTO ' . $person_tags_table . ' (tag_id, is_face_tag, source, example_image_id, updated_at)
VALUES (' . intval($tag_id) . ', 1, \'auto\', ' . intval($image_id) . ', \'' . $now . '\')
ON DUPLICATE KEY UPDATE
  example_image_id = IF(source=\'manual\', example_image_id, VALUES(example_image_id)),
  updated_at = IF(source=\'manual\', updated_at, VALUES(updated_at))
;');
  }
}

/**
 * Nombre maximal d'autres photos dont on relit les cadres de visage avant de retirer un nom du
 * registre. Au-delà, on garde la ligne (prudence) et on le signale dans le journal d'erreurs.
 */
define('FACETAGWRITE_UNREGISTER_MAX_FILES', 200);

/**
 * Noms des cadres de visage (MPReg et mwg-rs) d'un fichier JPEG, par simple lecture du segment
 * XMP (pas d'Imagick, pas de getimagesize/exif : appelé sur beaucoup de fichiers).
 *
 * @param string $file_path Chemin réel du fichier
 * @return string[]|null Noms (sans doublon), tableau vide si aucun visage, null si illisible
 */
function face_tag_write_face_names_in_file($file_path)
{
  $fp = @fopen($file_path, 'rb');
  if (!$fp)
  {
    return null;
  }
  fclose($fp);

  $parts = facetag_editor_segment_parts($file_path);
  if ($parts === null)
  {
    return array();
  }

  // 2.5.1 : mêmes cadres que ceux affichés par l'éditeur (nom ET zone dans la même région),
  // et non plus tout nom trouvé dans le document (un nom Microsoft sans rectangle n'est pas un cadre)
  $names = array();
  foreach (facetag_editor_faces_from_xmp(array($parts['main'], $parts['ext'])) as $face)
  {
    if (!in_array($face['name'], $names))
    {
      $names[] = $face['name'];
    }
  }
  return $names;
}

/**
 * tag_id des noms donnés, SANS créer de tag (contrairement à tag_id_from_tag_name()).
 * La comparaison est faite par MySQL, donc avec les mêmes règles que Piwigo (casse et accents
 * selon la collation de la table des tags).
 *
 * @param string[] $names
 * @return int[] tag_id trouvés (sans doublon)
 */
function face_tag_write_existing_tag_ids($names)
{
  $quoted = array();
  foreach ($names as $name)
  {
    $name = trim((string)$name);
    if ($name !== '')
    {
      $quoted[] = '\'' . pwg_db_real_escape_string($name) . '\'';
    }
  }
  if (empty($quoted))
  {
    return array();
  }
  $ids = query2array('SELECT id FROM ' . TAGS_TABLE . ' WHERE name IN (' . implode(',', $quoted) . ');', null, 'id');
  return array_values(array_unique(array_map('intval', $ids)));
}

/**
 * Retire du registre facetag_person_tags les noms de visage qui viennent de disparaître de la
 * photo (cadre supprimé ou renommé), quand plus aucune autre photo ne porte de cadre de ce nom.
 *
 * Sans ce retrait, un tag reste marqué « visage » pour toujours : cas réel d'un cadre « Arak »
 * dessiné sur un chien puis supprimé, le tag (FAUNE|Chiens famille|Arak, 95 photos) restait caché
 * du nuage de tags et de tag_manager.
 *
 * - Lignes source = 'manual' : jamais touchées.
 * - Aucune table ne dit quelles photos portent un cadre d'un nom donné : on relit les cadres
 *   (segment XMP seulement) des autres photos qui portent ce tag dans Piwigo, en s'arrêtant au
 *   premier cadre trouvé, FACETAGWRITE_UNREGISTER_MAX_FILES fichiers au plus. Fichier illisible
 *   ou plafond dépassé -> la ligne est gardée.
 * - La ligne est SUPPRIMÉE (et non passée à is_face_tag = 0) : les insertions de face_tag et de
 *   face_tag_editor ne remettent jamais is_face_tag à 1 sur une ligne existante, une ligne à 0
 *   empêcherait le tag de redevenir « visage » si un cadre est redessiné plus tard.
 *
 * @param int $image_id
 * @param string[] $previous_names Noms des cadres lus dans le fichier avant l'écriture
 * @param array $faces Visages enregistrés (chaque élément a une clé 'name')
 */
function face_tag_write_unregister_removed_faces($image_id, $previous_names, $faces)
{
  if (empty($previous_names))
  {
    return;
  }

  $new_names = array();
  foreach ($faces as $face)
  {
    if (!empty($face['name']))
    {
      $new_names[] = $face['name'];
    }
  }

  // Comparaison par tag_id : un simple changement de casse ou d'accent (même tag Piwigo) n'est
  // pas un retrait.
  $removed_ids = array_diff(
    face_tag_write_existing_tag_ids($previous_names),
    face_tag_write_existing_tag_ids($new_names)
  );
  if (empty($removed_ids))
  {
    return;
  }

  $person_tags_table = face_tag_write_ensure_facetag_person_tags_table();
  $auto_ids = query2array('
SELECT tag_id FROM ' . $person_tags_table . '
  WHERE tag_id IN (' . implode(',', array_map('intval', $removed_ids)) . ')
    AND source = \'auto\'
;', null, 'tag_id');

  foreach ($auto_ids as $tag_id)
  {
    $tag_id = intval($tag_id);

    $others = query2array('
SELECT i.path
  FROM ' . IMAGE_TAG_TABLE . ' AS it
  INNER JOIN ' . IMAGES_TABLE . ' AS i ON i.id = it.image_id
  WHERE it.tag_id = ' . $tag_id . '
    AND it.image_id <> ' . intval($image_id) . '
  LIMIT ' . (FACETAGWRITE_UNREGISTER_MAX_FILES + 1) . '
;', null, 'path');

    if (count($others) > FACETAGWRITE_UNREGISTER_MAX_FILES)
    {
      error_log('face_tag_editor: tag ' . $tag_id . ' gardé dans facetag_person_tags (plus de '
        . FACETAGWRITE_UNREGISTER_MAX_FILES . ' autres photos à vérifier)');
      continue;
    }

    $still_face = false;
    foreach ($others as $path)
    {
      $file = face_tag_write_resolve_path($path);
      $names = ($file === false) ? null : face_tag_write_face_names_in_file($file);
      if ($names === null)
      {
        $still_face = true; // illisible : on ne peut pas conclure, on garde la ligne
        break;
      }
      if (!empty($names) && in_array($tag_id, face_tag_write_existing_tag_ids($names)))
      {
        $still_face = true;
        break;
      }
    }

    if (!$still_face)
    {
      pwg_query('
DELETE FROM ' . $person_tags_table . '
  WHERE tag_id = ' . $tag_id . '
    AND source = \'auto\'
;');
    }
  }
}

// ==================== NOM DE VISAGE DÉJÀ UTILISÉ COMME TAG ORDINAIRE ====================
/**
 * Chemins ordinaires de ces tags dans l'index de tag_manager (2.5.3) : lignes « tag » au statut ok,
 * avec au moins un niveau parent, hors des racines que tag_manager réserve aux visages (réglage
 * tag_manager_config['reserved'], « Personnes » par défaut). Tableau vide si tag_manager n'a pas de table.
 * 2.5.3 : avec $persons = true, renvoie au contraire les chemins SOUS ces racines (tag rangé comme
 * personne, ex. Personnes|Nom : sert à l'outil « Mots-clés des visages »).
 *
 * @param int[] $tag_ids
 * @param bool $persons
 * @return string[] chemins « A|B|Nom »
 */
function face_tag_write_tag_manager_paths($tag_ids, $persons = false)
{
  global $prefixeTable;
  if (empty($tag_ids))
  {
    return array();
  }
  $table = $prefixeTable . 'tag_manager_paths';
  if (pwg_db_num_rows(pwg_query('SHOW TABLES LIKE \'' . pwg_db_real_escape_string($table) . '\';')) === 0)
  {
    return array();
  }

  $reserved = array('Personnes');
  $raw = conf_get_param('tag_manager_config', null);
  $tm = is_array($raw) ? $raw : (is_string($raw) ? json_decode($raw, true) : null);
  if (is_array($tm) && !empty($tm['reserved']) && is_array($tm['reserved']))
  {
    $reserved = $tm['reserved'];
  }
  $fold = function ($s) {
    $s = trim((string)$s);
    return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
  };
  $reserved = array_map($fold, $reserved);

  $paths = array();
  $rows = query2array('
SELECT path
  FROM ' . $table . '
  WHERE kind = \'tag\'
    AND status = \'ok\'
    AND tag_id IN (' . implode(',', array_map('intval', $tag_ids)) . ')
;');
  foreach ($rows as $row)
  {
    $levels = array_values(array_filter(array_map('trim', explode('|', $row['path'])), 'strlen'));
    if (count($levels) > 1 && in_array($fold($levels[0]), $reserved, true) === (bool)$persons)
    {
      $paths[] = implode('|', $levels);
    }
  }
  return $paths;
}

/**
 * Webservice facetagwrite.checkName (lecture seule) : appelé par la modale avant de valider un nom
 * de visage. Signale un tag Piwigo du même nom, posé sur au moins une photo, qui n'est PAS dans le
 * registre des visages (facetag_person_tags, is_face_tag = 1) : c'est très probablement un tag
 * ordinaire (cas réel : cadre « Arak » dessiné sur un chien, tag FAUNE|Chiens famille|Arak sur
 * 95 photos). Depuis 2.5, la modale refuse alors le nom (« Modifier le tag ordinaire au préalable »).
 *
 * 2.5.3 : un tag ordinaire posé sur aucune photo est signalé aussi, s'il a un chemin ordinaire dans
 * l'index de tag_manager (table tag_manager_paths : tag voulu, rangé dans l'arbre, hors des racines
 * réservées aux visages). Sinon, en devenant un nom de visage, il entrerait dans le registre : Piwigo
 * n'ayant qu'un tag par nom, le même tag désignerait la personne et le tag ordinaire (homonyme), et
 * tag_manager le cacherait comme visage. Un tag sans photo et sans chemin (reste abandonné) reste accepté.
 *
 * Comparaison des noms par MySQL (mêmes règles que Piwigo). Le chemin du tag est pris, si possible,
 * dans les mots-clés hiérarchiques de la photo ouverte (lecture du seul segment XMP).
 *
 * @return array ('warn' => bool, 'count' => nb de photos, 'paths' => chemins trouvés dans la photo,
 *                'nophoto' => bool (tag sans photo rangé dans tag_manager), 'tm_paths' => ses chemins,
 *                'tag_names' => noms réels des tags trouvés s'ils s'écrivent autrement que le nom saisi)
 *
 * Le tag est cherché comme le fait Piwigo (tag_id_from_tag_name) : par nom, sinon par nom d'URL
 * (2.5.3 : « @ macareux » et « macareux » sont le même tag pour Piwigo).
 */
function face_tag_write_ws_check_name($params, &$service)
{
  global $prefixeTable;

  // 2.4b.5 : contrôle des droits côté serveur
  $denied = face_tag_write_ws_guard($params, false);
  if ($denied)
  {
    return $denied;
  }

  $name = trim(stripslashes((string)$params['name']));
  $result = array('warn' => false, 'count' => 0, 'paths' => array(), 'nophoto' => false, 'tm_paths' => array(), 'tag_names' => array());
  if ($name === '')
  {
    return $result;
  }

  $registry = $prefixeTable . 'facetag_person_tags';
  $has_registry = (pwg_db_num_rows(pwg_query('SHOW TABLES LIKE \'' . pwg_db_real_escape_string($registry) . '\';')) > 0);

  // 2.5.3 : tag que Piwigo associerait à ce nom, avec la même règle que tag_id_from_tag_name()
  // (enregistrement de la modale, synchronisation des métadonnées) : nom (collation MySQL), sinon
  // nom d'URL. Ex. « @ macareux » = tag « macareux » : Piwigo ne peut pas avoir les deux.
  $where = 't.name = \'' . pwg_db_real_escape_string($name) . '\'';
  if (count(query2array('SELECT id FROM ' . TAGS_TABLE . ' AS t WHERE ' . $where . ';')) === 0)
  {
    $where = 't.url_name = \'' . pwg_db_real_escape_string(trigger_change('render_tag_url', $name)) . '\'';
  }

  $rows = query2array('
SELECT t.id, t.name, COUNT(it.image_id) AS nb
  FROM ' . TAGS_TABLE . ' AS t
  LEFT JOIN ' . IMAGE_TAG_TABLE . ' AS it ON it.tag_id = t.id
  WHERE ' . $where
  . ($has_registry ? '
    AND t.id NOT IN (SELECT tag_id FROM ' . $registry . ' WHERE is_face_tag = 1)' : '') . '
  GROUP BY t.id, t.name
;');

  foreach ($rows as $row)
  {
    $result['count'] += intval($row['nb']);
    // Écriture différente du nom saisi (casse, accents, symboles) : la modale montre le tag réel
    if ($row['name'] !== $name && !in_array($row['name'], $result['tag_names'], true))
    {
      $result['tag_names'][] = $row['name'];
    }
  }
  if ($result['count'] === 0)
  {
    // 2.5.3 : tag ordinaire sans photo, mais rangé dans l'arbre de tag_manager
    $tag_ids = array();
    foreach ($rows as $row)
    {
      $tag_ids[] = intval($row['id']);
    }
    $result['tm_paths'] = face_tag_write_tag_manager_paths($tag_ids);
    if (!empty($result['tm_paths']))
    {
      $result['warn'] = true;
      $result['nophoto'] = true;
    }
    return $result;
  }
  $result['warn'] = true;

  // Chemin(s) de ce nom dans la photo ouverte, hors racine Personnes
  if (!empty($params['image_id']))
  {
    $img = query2array('SELECT path FROM ' . IMAGES_TABLE . ' WHERE id = ' . intval($params['image_id']) . ';');
    $file = empty($img) ? false : face_tag_write_resolve_path($img[0]['path']);
    $xmp = ($file === false) ? null : @facetag_editor_segment($file);
    if ($xmp && preg_match('/<lr:hierarchicalSubject>(.*?)<\/lr:hierarchicalSubject>/s', $xmp, $block)
      && preg_match_all('/<rdf:li>([^<]*)<\/rdf:li>/', $block[1], $lis))
    {
      $fold = function ($s) {
        return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
      };
      foreach ($lis[1] as $raw)
      {
        $path = html_entity_decode($raw, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $levels = array_values(array_filter(array_map('trim', explode('|', $path)), 'strlen'));
        if (count($levels) > 1 && $levels[0] !== 'Personnes'
          && $fold(end($levels)) === $fold($name))
        {
          $result['paths'][] = implode('|', $levels);
        }
      }
    }
  }

  return $result;
}

// ==================== DÉRIVATION TEXTE BRUT POUR IPTC ====================
// L'IPTC (tag 2#120, Caption-Abstract) ne supporte pas le HTML. On en dérive une version
// texte brut pour le fichier, sans jamais relire ce texte brut pour reconstituer le HTML
// riche stocké en BDD (round-trip à sens unique, portage de geo_tag_editor).
function face_tag_html_to_plain_text($html)
{
  $text = preg_replace('/<br\s*\/?>/i', "\n", $html);
  $text = preg_replace('/<\/p>/i', "\n", $text);
  $text = html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8');
  $text = trim($text);
  return ($text === '') ? null : $text;
}

//------------------------------------------------------------------------------
// Nouvelle fonction Web Service
function facetagwrite_ws_get_faces($params, &$service)
{
  // 2.4b.5 : seulement une photo que l'utilisateur voit (sauf admin)
  if (!empty($params['image_id']) && !is_admin() && !face_tag_write_image_visible($params['image_id']))
  {
    return new PwgError(403, 'Access denied');
  }
  if (empty($params['image_id']))
  {
    return new PwgError(WS_ERR_INVALID_PARAM, 'Missing image_id');
  }
  
  // Récupérer le chemin de l'image
  $query = '
SELECT path
FROM ' . IMAGES_TABLE . '
WHERE id = ' . intval($params['image_id']);
  
  $result = pwg_query($query);
  $row = pwg_db_fetch_assoc($result);
  
  if (!$row) {
    return new PwgError(404, 'Image not found');
  }
  
  $image_path = PHPWG_ROOT_PATH . $row['path'];
  $image_path = face_tag_write_resolve_path($row['path']);
  
  if (!file_exists($image_path)) {
    return new PwgError(404, 'Image file not found');
  }
  
  // Utiliser metadata_reader pour lire les faces
  require_once(FACETAGWRITE_PATH . 'lib/metadata_reader.php');
  $reader = new FaceTagMetadataReader();
  $metadata = $reader->readAll($image_path);
  
  //*error_log('=== getFaces Web Service ===');
  //*error_log('Faces trouvées: ' . (isset($metadata['xmp']['faces']) ? count($metadata['xmp']['faces']) : 0));
  
  // Retourner les faces au format JSON
  return array(
    'image_id' => $params['image_id'],
    'orientation' => isset($metadata['orientation']) ? $metadata['orientation'] : 1,
    'faces' => isset($metadata['xmp']['faces']) ? $metadata['xmp']['faces'] : array()
  );
}




// ==================== TRADUCTIONS Méthode Lazy Loading ====================

add_event_handler('ws_add_methods', 'facetag_add_ws_methods');

function facetag_add_ws_methods($arr)
{
  $service = &$arr[0];
  
  $service->addMethod(
    'facetag.getTranslations',
    'facetag_ws_get_translations',
    array(),
    'Get translations for face tag editor'
  );
}

function facetag_ws_get_translations($params, &$service)
{
  load_language('plugin.lang',FACETAGWRITE_PATH);
  // Créer le tableau JavaScript
  $translations = array(
    'Éditeur de visages' => l10n('Éditeur de visages'),
    'Image' => l10n('Image'),
    'Instructions :' => l10n('Instructions :'),
    'Cliquez et faites glisser sur l\'image pour dessiner un rectangle autour d\'un visage. Double-cliquez sur un cadre pour renommer un visage' => l10n('Cliquez et faites glisser sur l\'image pour dessiner un rectangle autour d\'un visage. Double-cliquez sur un cadre pour renommer un visage'),
    'Visages tagués' => l10n('Visages tagués'),
    'Aucun visage tagué' => l10n('Aucun visage tagué'),
    'Tout effacer' => l10n('Tout effacer'),
    'Restaurer l\'original' => l10n('Restaurer l\'original'),
    'Restaurer le fichier .original (supprime tous les tags)' => l10n('Restaurer le fichier .original (supprime tous les tags)'),
    'Description...' => l10n('Description...'),
    'Description' => l10n('Description'),
    'Lecture seule : mise en forme HTML complexe détectée, non modifiable ici.' => l10n('Lecture seule : mise en forme HTML complexe détectée, non modifiable ici.'),
    'Annuler' => l10n('Annuler'),
    'Enregistrer ' => l10n('Enregistrer '),
    'Enregistrement...' => l10n('Enregistrement...'),
    'existant' => l10n('existant'),
    'Supprimer' => l10n('Supprimer'),
    'Nommer la personne' => l10n('Nommer la personne'),
    'Nom de la personne' => l10n('Nom de la personne'),
    'Personnes existantes :' => l10n('Personnes existantes :'),
    'Valider' => l10n('Valider'),
    'Veuillez entrer un nom' => l10n('Veuillez entrer un nom'),
    'Renommer la personne' => l10n('Renommer la personne'),
    'Ancien nom :' => l10n('Ancien nom :'),
    'Nouveau nom' => l10n('Nouveau nom'),
    'Autres personnes :' => l10n('Autres personnes :'),
    'Renommer' => l10n('Renommer'),
    'Taguer' => l10n('Taguer'),
    'Taguer les visages' => l10n('Taguer les visages'),
    'Aucun visage à effacer' => l10n('Aucun visage à effacer'),
    '✅ Fichier original restauré avec succès !' => l10n('✅ Fichier original restauré avec succès !'),
    'error_no_original_file' => l10n('error_no_original_file'),
    '❌ Accès refusé. Vous n\'avez pas les permissions nécessaires.' => l10n('❌ Accès refusé. Vous n\'avez pas les permissions nécessaires.'),
    '✅ Visages enregistrés avec succès !' => l10n('✅ Visages enregistrés avec succès !'),
    'Visages: ' => l10n('Visages: '),
    'Backup créé: Oui (.original)' => l10n('Backup créé: Oui (.original)'),
    'Backup: Déjà existant' => l10n('Backup: Déjà existant'),
    'Voulez-vous vraiment supprimer tous les tags de visages de cette image ?' => l10n('Voulez-vous vraiment supprimer tous les tags de visages de cette image ?'),
    'Êtes-vous sûr de vouloir effacer tous les rectangles ?' => l10n('Êtes-vous sûr de vouloir effacer tous les rectangles ?'),
    'confirm_restore_original' => l10n('confirm_restore_original'),
    'confirm_face_name_is_tag' => l10n('confirm_face_name_is_tag'),
    'confirm_face_name_is_tag_path' => l10n('confirm_face_name_is_tag_path'),
    'face_name_is_tag_blocked' => l10n('face_name_is_tag_blocked'),
    'face_name_is_tag_nophoto' => l10n('face_name_is_tag_nophoto'),
    'face_name_same_tag' => l10n('face_name_same_tag'),
    'Télécharger JPG' => l10n('Télécharger JPG'),
    'Télécharger l\'image avec les rectangles visibles' => l10n('Télécharger l\'image avec les rectangles visibles'),
    'Aucun visage tagué à télécharger' => l10n('Aucun visage tagué à télécharger'),
    'Erreur lors de la génération de l\'image' => l10n('Erreur lors de la génération de l\'image'),
    // 2.5.4 : noms sans cadre
    'Noms sans cadre' => l10n('Noms sans cadre'),
    'unframed_help' => l10n('unframed_help'),
    'nom sans zone' => l10n('nom sans zone'),
    'mot-clé de personne' => l10n('mot-clé de personne'),
    'aussi tag ordinaire (gardé)' => l10n('aussi tag ordinaire (gardé)'),
    'cadre dessiné' => l10n('cadre dessiné'),
    'Retirer' => l10n('Retirer'),
    'Garder' => l10n('Garder')
  );

   return $translations;
  
}



?>
