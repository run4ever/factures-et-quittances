<?php

function quittances_func( ) {

    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

if(is_user_logged_in()){

    global $wpdb;
    require(dirname(__FILE__) . '/../../tools/enums.php');
    require(dirname(__FILE__) . '/../../tools/mymenu.php');

   wp_enqueue_style('bootstrap-min_css', 'https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css', array(), false, 'all');
   wp_enqueue_script('jquery', 'https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js', '','',true );
   wp_enqueue_script('tdb_quittances', plugins_url($pluginName) . '/js/tdb_quittances.js?1025', '','',true );
   wp_enqueue_style('font-awesome-min_css', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css', array(),false, 'all');

   $script_upd_loyer = plugins_url($pluginName) . "/scripts/update_loyer.php";
   $script_upd_proprio = plugins_url($pluginName) . "/scripts/update_proprio.php";
   $script_upd_locataire = plugins_url($pluginName) . "/scripts/update_locataire.php";

   $user = wp_get_current_user();
   $sql = "SELECT t1.*, t2.loyer, t2.charges FROM " . $wpdb->prefix . "qtnc_locataires as t1 left join " . $wpdb->prefix . "qtnc_appartements as t2 on t1.id_appartement = t2.id WHERE t2.id_proprio = " . $user->id . " ORDER BY t1.date_from DESC";

  $locataires = $wpdb->get_results($sql);
  $proprio = $wpdb->get_row("SELECT * FROM " . $wpdb->prefix . "qtnc_proprietaires WHERE user_id = $user->id");  

    $html = "<div class='wrap'>";
    $html .= display_menu();
    $html .= "<div class=\"qt-entete\">";
        $html .= "<h2 class=\"qt-titre\">Gestion locative</h2>";
        $html .= "<button type=\"button\" id=\"btn_infos_proprio\" class=\"qt-btn-proprio d-none d-md-flex\" onclick=\"basculerInfosProprio()\" aria-expanded=\"false\" aria-controls=\"bloc_proprio\">"
            . "<svg aria-hidden=\"true\" width=\"18\" height=\"18\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M3 11l9-7 9 7\"></path><path d=\"M5 10v10h14V10\"></path></svg> Infos propriétaire</button>";
    $html .= "</div>";

    if(isset($_GET['envoi']) && $_GET['envoi'] == 'ok'){
        $html .= "<div class=\"col-12 col-md-8 alert alert-success\" role=\"alert\">La quittance a bien été envoyée au locataire.</div>";
    }
    if(isset($_GET['lien']) && $_GET['lien'] == 'nouveau'){
        $html .= "<div class=\"col-12 col-md-8 alert alert-success\" role=\"alert\">Nouveau lien créé : l'ancien lien de l'espace locataire ne fonctionne plus. Le nouveau sera envoyé avec la prochaine quittance.</div>";
    }
    if(isset($_GET['envoi']) && $_GET['envoi'] == 'termine'){
        $html .= "<div class=\"col-12 col-md-8 alert alert-warning\" role=\"alert\">Le bail de ce locataire est terminé, rien n'a été ajouté ni envoyé.</div>";
    }
    if(isset($_GET['loyer']) && $_GET['loyer'] == 'ok'){
        $html .= "<div class=\"col-12 col-md-8 alert alert-success\" role=\"alert\">Le loyer a bien été enregistré (sans envoi de quittance).</div>";
    }
    if(isset($_GET['loyer']) && $_GET['loyer'] == 'supprime'){
        $html .= "<div class=\"col-12 col-md-8 alert alert-success\" role=\"alert\">La quittance a bien été supprimée.</div>";
    }
    if(isset($_GET['envoi']) && $_GET['envoi'] == 'deja'){
        $html .= "<div class=\"col-12 col-md-8 alert alert-warning\" role=\"alert\">Ce loyer avait déjà été enregistré, rien n'a été ajouté ni envoyé.</div>";
    }

    $html .= "<div id=\"bloc_proprio\" class=\"qt-proprio\">";
    $html .= "<div class=\"row tableTitle mt30\">";
        $html .= "<div class=\"col-10\">";
              $html .= "Infos propriétaire";
        $html .= "</div>";
        $html .= "<div class=\"col-1\" id=\"editer_infos\" style=\"display:none;\">";
              $html .= "<img id=\"edit_proprio\" src=\"" . plugins_url($pluginName) . "/images/crayon.png\" class=\"clicable\" width=\"25\">";
              $html .= "<img id=\"edit_proprio_annuler\" src=\"" . plugins_url($pluginName) . "/images/cancel.png\" class=\"clicable\" style=\"display:none;\" width=\"25\">";
        $html .= "</div>";
        $html .= "<div id=\"masquer_infos\" class=\"col-1\" style=\"display:none;\" onclick=\"showInfos(false)\">";
              $html .= "<img id=\"see_info_annuler\" src=\"" . plugins_url($pluginName) . "/images/masquer.png\" class=\"clicable\" width=\"30\">";
        $html .= "</div>";
  $html .= "</div>";

  $html .= "<div id=\"infos_proprio\" class=\"row mb10\" style=\"display:none;\">";
  $html .= "<div class=\"col-12 col-md-8\">";
        $html .= "<form id=\"form_copro\" method=POST action=$script_upd_proprio accept-charset=\"UTF-8\">";
        $html .= "<input type=\"hidden\" name=\"action\" value=\"0\">";
  
        $html .= "<div class=\"row mb10\">";
            $html .= "<div class=\"col-12 col-md-6\">";
            $html .= "<label for=\"entete\" class=\"myFormLabels\">Entête quittance</label>";
            $html .= "<input type=\"text\" class=\"form-control editable\" name=\"entete\" ";
            if(isset($proprio->nom_entete)){$html .= "value=\"$proprio->nom_entete\" ";}
            $html .= "required disabled>";
            $html .= "</div>";
            $html .= "<div class=\"col-12 col-md-6\">";
            $html .= "<label for=\"nom_court\" class=\"myFormLabels\">Nom dans le paragraphe</label>";
            $html .= "<input type=\"text\" class=\"form-control editable\" name=\"nom_court\" ";
            if(isset($proprio->nom_contenu)){$html .= "value=\"$proprio->nom_contenu\" ";}
            $html .= "required disabled>";
            $html .= "</div>";
        $html .= "</div>";
        $html .= "<div class=\"row mb10\">";
            $html .= "<div class=\"col-12 col-md-6\">";
            $html .= "<label for=\"adresse\" class=\"myFormLabels\">Adresse</label>";
                $html .= "<input type=\"text\" class=\"form-control editable\" name=\"adresse\" ";
                if(isset($proprio->adresse)){$html .= "value=\"$proprio->adresse\" ";}
                $html .= "required disabled>";
            $html .= "</div>";
            $html .= "<div class=\"col-12 col-md-6\">";
            $html .= "<label for=\"signature\" class=\"myFormLabels\">Signature mail envoyé</label>";
                $html .= "<input type=\"text\" class=\"form-control editable\" name=\"signature\" ";
                if(isset($proprio->signature_email)){$html .= "value=\"$proprio->signature_email\" ";}
                $html .= "required disabled>";
            $html .= "</div>";
        $html .= "</div>";
        $html .= "<div class=\"row mb10\">";
            $html .= "<div class=\"col-12 col-md-6\">";
            $html .= "<label for=\"email\" class=\"myFormLabels\">E-mail</label>";
                $html .= "<input type=\"text\" class=\"form-control editable\" name=\"email\" ";
                if(isset($proprio->email)){$html .= "value=\"$proprio->email\" ";}
                $html .= "required disabled>";
                $html .= "</div>";
            $html .= "<div class=\"col-12 col-md-6\">";
            $html .= "<label for=\"email_nom\" class=\"myFormLabels\">Nom associé à l'e-mail</label>";
                $html .= "<input type=\"text\" class=\"form-control editable\" name=\"email_nom\" ";
                if(isset($proprio->email_nom)){$html .= "value=\"$proprio->email_nom\" ";}
                $html .= "required disabled>";
            $html .= "</div>";
        $html .= "</div>";
        $html .= "<div class=\"row mb10\">";
            $html .= "<div class=\"col-12\">";
            $html .= "<button id=\"edit_save\" type=\"submit\" class=\"btn btn-success lh11\" style=\"display:none; margin-top:25px; width:100%;\">Enregistrer</button>";
            $html .= "</div>";
        $html .= "</div>";
        $html .= "</form>";
    $html .= "</div>";
    $html .= "<div class=\"col-12 col-md-4\">";
        $html .= "<div class=\"row mb10\">";
        $html .= "<label class=\"myFormLabels\">Signature de la quittance</label>";
        $html .= "<div id=\"old-photo\" class=\"col-12\">";
                $img_name = (!isset($proprio->signature_pdf) || $proprio->signature_pdf == null) ? "default.png" : $proprio->signature_pdf;
                $html .= "<img";
                $html .= " class=\"clicable\" onclick=\"masquer_photo()\"";
                $html .= " id=\"edit_photo\" src=\"".get_home_url()."/wp-content/uploads/quittances/images/" . $img_name ."\" height=\"180\" >";
            $html .= "</div>";
            $html .= "<div id=\"new-photo\" class=\"col-12\">";
                $html .= "<form id=\"form_profile_picture\" method=POST action='$script_upd_proprio' style=\"display:none;\" class=\"mt-3\" accept-charset=\"UTF-8\" enctype=\"multipart/form-data\">";
                    $html .= "<input type=\"hidden\" name=\"action\" value=\"2\">";
                    $html .= "<input type='hidden' id='MAX_FILE_SIZE' name='MAX_FILE_SIZE' value='5242880' />";
                    $html .= "<div class=\"row\">";
                        $html .= "<div class=\"col-12 mb-3\">";
                                    $html .= "<label for=\"photofile\" style=\"font-weight:bold; margin-bottom:5px;\">Charger une nouvelle signature :</label>";
                                    $html .= "<input class=\"form-control\" type=\"file\" id=\"photofile\" name=\"photofile\" required>
                                </div>";
                    $html .= "</div>";
                    $html .= "<div class=\"row\">";
                        $html .= "<div class=\"col-12 md-3\" style=\"text-align:right;\">";
                                $html .= "<button type=\"button\" id=\"edit_photo_annuler\" class=\"btn btn-danger\" style=\"margin-right:20px;\">Annuler</button>";
                                $html .= "<button type=\"submit\" id=\"edit_save_img\" class=\"btn btn-success\">Enregistrer la nouvelle signature</button>";
                        $html .= "</div>";
                    $html .= "</div>";
                $html .= "</form>";
            $html .= "</div>";
        $html .= "</div>";
    $html .= "</div>";
    $html .= "</div>";
    $html .= "<div id=\"phrase_pour_afficher\" onclick=\"showInfos(true)\" class=\"row mb10 clicable d-md-none\">";
        $html .= "<div class=\"col-12 col-md-12\" style=\"text-align:center;\">";
            $html .= "Cliquer pour afficher";
        $html .= "</div>";
    $html .= "</div>";
    $html .= "</div>"; // fin #bloc_proprio




        /*
        $html .= "<div class=\"col-12 col-md-3\">";
        $html .= "<label for=\"entete\" class=\"myFormLabels\">Entête quittance</label>";
        $html .= "<input type=\"text\" class=\"form-control editable\" name=\"entete\" value=\"$proprio->nom_entete\" required disabled>";
        $html .= "</div>";

        $html .= "<div class=\"col-12 col-md-3\">";
        $html .= "<label for=\"nom_court\" class=\"myFormLabels\">Nom dans le paragraphe</label>";
        $html .= "<input type=\"text\" class=\"form-control editable\" name=\"nom_court\" value=\"$proprio->nom_contenu\" required disabled>";
        $html .= "</div>";

        $html .= "<div class=\"col-12 col-md-3\">";
        $html .= "<label for=\"adresse\" class=\"myFormLabels\">Adresse</label>";
        $html .= "<input type=\"text\" class=\"form-control editable\" name=\"adresse\" value=\"$proprio->adresse\" required disabled>";
        $html .= "</div>";

        $html .= "<div class=\"col-12 col-md-2\">";
        $html .= "<label for=\"signature_pdf\" class=\"myFormLabels\">Image signature PDF</label>";
        $html .= "<input type=\"text\" class=\"form-control editable\" name=\"signature_pdf\" value=\"$proprio->signature_pdf\" required disabled>";
        $html .= "</div>";

    $html .= "</div>";
    $html .= "<div class=\"row mb10\">";

    $html .= "<div class=\"col-12 col-md-3\">";
        $html .= "<label for=\"email_nom\" class=\"myFormLabels\">Nom associé à l'e-mail</label>";
        $html .= "<input type=\"text\" class=\"form-control editable\" name=\"email_nom\" value=\"$proprio->email_nom\" disabled>";
        $html .= "</div>";

        $html .= "<div class=\"col-12 col-md-3\">";
        $html .= "<label for=\"email\" class=\"myFormLabels\">E-mail</label>";
        $html .= "<input type=\"text\" class=\"form-control editable\" name=\"email\" value=\"$proprio->email\" disabled>";
        $html .= "</div>";

        $html .= "<div class=\"col-12 col-md-3\">";
        $html .= "<label for=\"signature\" class=\"myFormLabels\">Signature mail envoyé</label>";
        $html .= "<input type=\"text\" class=\"form-control editable\" name=\"signature\" value=\"$proprio->signature_email\" required disabled>";
        $html .= "</div>";

        $html .= "<div class=\"col-12 col-md-2 r-5\">";
        $html .= "<button id=\"edit_save\" type=\"submit\" class=\"btn btn-success lh11\" style=\"display:none; margin-top:25px; width:100%;\">Enregistrer</button>";
        $html .= "</div>";
*/
  //$html .= "</div>";

    // ===== Deux colonnes sur ordinateur (loyers perçus | ajout) ; l'une sous l'autre sur mobile =====
    $html .= "<div class=\"qt-colonnes\">";
    $html .= "<div class=\"qt-principal\">";

    // Mobile : titre de section habituel ; ordinateur : titre et résumé sur une ligne
    $html .= "<div class=\"row tableTitle mt30 d-md-none\" style=\"margin-top: 20px;\"><div class=\"col-12\">Loyers perçus</div></div>";

    // Résumé du mois en cours (baux en cours seulement)
    $fin_mois_courant = date('Y-m-t');
    $periodes = array();
    $nb_baux = 0; $nb_recus = 0; $total_attendu = 0;
    foreach($locataires as $locataire){
        $periodes[$locataire->id] = qtnc_prochaine_periode($locataire->id);
        if($periodes[$locataire->id]['actif']){
            $nb_baux++;
            $total_attendu += $locataire->loyer + $locataire->charges;
            if($periodes[$locataire->id]['from'] > $fin_mois_courant){$nb_recus++;}
        }
    }
    $resume = "";
    if($nb_baux > 0){
        $resume = esc_html(ucfirst(qtnc_mois_annee_fr(date('Y-m-d')))) . " : $nb_recus loyer" . ($nb_recus > 1 ? "s" : "") . " reçu" . ($nb_recus > 1 ? "s" : "") . " sur $nb_baux · " . number_format($total_attendu, 0, ',', ' ') . " € attendus";
        $html .= "<p class=\"lp-resume d-md-none\">$resume</p>";
    }
    $html .= "<header class=\"qt-section-tete d-none d-md-flex\"><h3>Loyers perçus</h3>" . ($resume ? "<p>$resume</p>" : "") . "</header>";

if(count($locataires) > 0){

    $anciens = array();
    $mois_courts = array('jan.','fév.','mars','avr.','mai','juin','juil.','août','sep.','oct.','nov.','déc.');
    foreach($locataires as $locataire){

        $adresse = $wpdb->get_var("select adresse from " . $wpdb->prefix . "qtnc_appartements where id = ".$locataire->id_appartement);
        $periode = $periodes[$locataire->id];
        $mois = qtnc_mois_annee_fr($periode['from']);
        $montant = $locataire->loyer + $locataire->charges;
        $loyersPayes = $wpdb->get_results("select * from " . $wpdb->prefix . "qtnc_loyers where id_locataire = " . $locataire->id . " order by period_from desc");
        $url_espace = qtnc_url_espace_locataire(qtnc_token_locataire($locataire->id));

        // Une carte par bail en cours (mobile et ordinateur)
        if($periode['actif']){
            $html .= qtnc_carte_mobile($locataire, $adresse, $periode, $mois, $montant, $loyersPayes, $url_espace, $mois_courts, $script_upd_loyer, $script_upd_locataire);
        }else{
            $anciens[] = qtnc_carte_ancien($locataire, $adresse, $loyersPayes, $url_espace, $script_upd_loyer, $script_upd_locataire);
        }
    }

    // Ordinateur : baux terminés, repliés en bas (masqués sur mobile)
    if(count($anciens) > 0){
        $html .= "<section class=\"qt-anciens d-none d-md-block\">";
            $html .= "<h3 class=\"qt-anciens-titre\"><svg aria-hidden=\"true\" width=\"18\" height=\"18\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><rect x=\"3\" y=\"4\" width=\"18\" height=\"5\" rx=\"1\"></rect><path d=\"M5 9v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9M10 13h4\"></path></svg> Anciens locataires (" . count($anciens) . ")</h3>";
            $html .= implode("", $anciens);
        $html .= "</section>";
    }
}else{
    $html .= "<p class=\"lp-vide\">Aucune saisie effectuée.</p>";
}
    $html .= "</div>"; // fin .qt-principal

    // ===== Mobile : section "Ajouter un loyer perçu", après "Loyers perçus" =====
    $html .= "<aside class=\"la-section\">";
        $html .= "<div class=\"row tableTitle mt30 d-md-none\" style=\"margin-top: 20px;\"><div class=\"col-12\">Ajouter un loyer perçu</div></div>";
        $html .= "<p class=\"la-sous-titre d-md-none\">Pour un loyer hors échéance : paiement partiel, régularisation, rattrapage…</p>";
        if(count($locataires) > 0){
            $html .= qtnc_formulaire_ajout_mobile($locataires, $periodes, $script_upd_loyer);
        }else{
            $apparts = $wpdb->get_results("select * from " . $wpdb->prefix . "qtnc_appartements where id_proprio = $user->id and date_vente is NULL order by date_achat desc");
            $html .= "<p class=\"lp-vide\">" . (count($apparts) > 0 ? "Commencez par ajouter un locataire sur <a href=\"/wp-admin/admin.php?page=locataires\">cette page</a>." : "Commencez par ajouter un appartement sur <a href=\"/wp-admin/admin.php?page=apparts\">cette page</a>.") . "</p>";
        }
    $html .= "</aside>";
    $html .= "</div>"; // fin .qt-colonnes

    //fin div class wrap
    $html .= "</div>";
}
else{
    header("Location: " . wp_login_url(get_home_url() . "/quittances"));
}
    return $html;
}
add_shortcode( 'quittances', 'quittances_func' );

// Initiales d'un locataire, sans la civilité
function qtnc_initiales($nom){
    $nom_sans_civilite = preg_replace('/^(M\.|Mme|Mlle|Mr|Monsieur|Madame)\s+/iu', '', trim($nom));
    $mots = preg_split('/\s+/u', $nom_sans_civilite);
    return mb_strtoupper(mb_substr($mots[0], 0, 1) . (isset($mots[1]) ? mb_substr($mots[1], 0, 1) : ''));
}

// Montant au format français : 1 250 € ou 812,50 €
function qtnc_euros($montant){
    $montant = floatval($montant);
    return number_format($montant, (fmod($montant, 1) != 0) ? 2 : 0, ',', "\u{00A0}") . "\u{00A0}€";
}

// Formulaire "Ajouter un loyer perçu", mobile et ordinateur (styles la- dans quittances.css, comportement dans tdb_quittances.js).
// Action 1 de update_loyer.php, avec "envoi" pour envoyer la quittance par e-mail.
// Seuls les baux en cours sont proposés, comme pour les cartes.
function qtnc_formulaire_ajout_mobile($locataires, $periodes, $script_upd_loyer){
    global $wpdb;
    $debut = date('Y-m-01');
    $fin = date('Y-m-t');

    $h = "<form method=POST action=$script_upd_loyer accept-charset=\"UTF-8\" class=\"la-form\">";
    $h .= "<input type=\"hidden\" name=\"action\" value=\"1\">";
    $h .= "<div class=\"la-tete d-none d-md-flex\"><h3>Ajouter un loyer perçu</h3><p>Paiement partiel, régularisation, rattrapage…</p></div>";

    // Locataire
    $h .= "<fieldset class=\"la-groupe\"><legend class=\"la-legende\">Locataire</legend>";
    $premier = true;
    foreach($locataires as $locataire){
        if(!$periodes[$locataire->id]['actif']){continue;}
        $adresse = $wpdb->get_var($wpdb->prepare("select adresse from " . $wpdb->prefix . "qtnc_appartements where id = %d", $locataire->id_appartement));
        $du = $locataire->loyer + $locataire->charges;
        $h .= "<label class=\"la-locataire\">";
            $h .= "<input type=\"radio\" name=\"locataire\" value=\"$locataire->id\" required" . ($premier ? " checked" : "")
                . " data-loyer=\"" . esc_attr($locataire->loyer) . "\" data-charges=\"" . esc_attr($locataire->charges) . "\" data-email=\"" . esc_attr($locataire->email) . "\">";
            $h .= "<span class=\"la-avatar\" aria-hidden=\"true\">" . esc_html(qtnc_initiales($locataire->locataire)) . "</span>";
            $h .= "<span class=\"la-ident\">";
                $h .= "<span class=\"la-nom\">" . esc_html($locataire->locataire) . "</span>";
                $h .= "<span class=\"la-detail\">" . esc_html($adresse) . " · " . qtnc_euros($du) . " CC</span>";
            $h .= "</span>";
            $h .= "<span class=\"la-radio\" aria-hidden=\"true\"></span>";
        $h .= "</label>";
        $premier = false;
    }
    if($premier){
        $h .= "<p class=\"lp-vide\">Aucun bail en cours.</p>";
    }
    $h .= "</fieldset>";

    // Période
    $fleche = function($d){
        return "<svg aria-hidden=\"true\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2.2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"$d\"></path></svg>";
    };
    $h .= "<fieldset class=\"la-groupe\"><legend class=\"la-legende\">Période</legend>";
        $h .= "<div class=\"la-mois\">";
            $h .= "<button type=\"button\" class=\"la-mois-prec\" aria-label=\"Mois précédent\">" . $fleche('M15 6l-6 6 6 6') . "</button>";
            $h .= "<span class=\"la-mois-label\" aria-live=\"polite\">" . esc_html(ucfirst(qtnc_mois_annee_fr($debut))) . "</span>";
            $h .= "<button type=\"button\" class=\"la-mois-suiv\" aria-label=\"Mois suivant\">" . $fleche('M9 6l6 6-6 6') . "</button>";
        $h .= "</div>";
        $h .= "<div class=\"la-deux\">";
            $h .= "<label class=\"la-champ\">Du<input type=\"date\" name=\"date_from\" class=\"la-from\" value=\"$debut\" required></label>";
            $h .= "<label class=\"la-champ\">Au<input type=\"date\" name=\"date_to\" class=\"la-to\" value=\"$fin\" required></label>";
        $h .= "</div>";
    $h .= "</fieldset>";

    // Montant
    $h .= "<fieldset class=\"la-groupe\"><legend class=\"la-legende\">Montant</legend>";
        $h .= "<div class=\"la-deux\">";
            $h .= "<label class=\"la-champ\">Loyer nu<span class=\"la-euro\"><input type=\"text\" inputmode=\"decimal\" name=\"loyer_nu\" class=\"la-loyer\" placeholder=\"0\" required pattern=\"[0-9]+([.,][0-9]{1,2})?\"><span aria-hidden=\"true\">€</span></span></label>";
            $h .= "<label class=\"la-champ\">Charges<span class=\"la-euro\"><input type=\"text\" inputmode=\"decimal\" name=\"charges\" class=\"la-charges\" placeholder=\"0\" required pattern=\"[0-9]+([.,][0-9]{1,2})?\"><span aria-hidden=\"true\">€</span></span></label>";
        $h .= "</div>";
        $h .= "<div class=\"la-total\"><span>Total perçu</span><strong class=\"la-total-montant\">0\u{00A0}€</strong></div>";
        $h .= "<p class=\"la-ecart\" hidden></p>";
    $h .= "</fieldset>";

    // Envoi par e-mail
    $h .= "<label class=\"la-envoi\">";
        $h .= "<span class=\"la-envoi-texte\"><svg aria-hidden=\"true\" width=\"18\" height=\"18\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#56615B\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><rect x=\"3\" y=\"5\" width=\"18\" height=\"14\" rx=\"2\"></rect><path d=\"M3 7l9 6 9-6\"></path></svg> Envoyer la quittance par e-mail</span>";
        $h .= "<input type=\"checkbox\" name=\"envoi\" value=\"1\" class=\"la-envoi-case lp-switch\" checked>";
    $h .= "</label>";

    $h .= "<button type=\"submit\" class=\"la-valider\"><svg aria-hidden=\"true\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2.5\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M12 5v14M5 12h14\"></path></svg> <span class=\"la-valider-texte\">Enregistrer le loyer</span></button>";

    $h .= "</form>";
    return $h;
}

// Carte d'un bail en cours, mobile et ordinateur (styles dans quittances.css, préfixe lp- ; disposition ordinateur dans le bloc min-width).
function qtnc_carte_mobile($locataire, $adresse, $periode, $mois, $montant, $loyersPayes, $url_espace, $mois_courts, $script_upd_loyer, $script_upd_locataire){
    $mois_court = function($date) use ($mois_courts){
        return $mois_courts[intval(substr($date, 5, 2)) - 1] . " " . substr($date, 0, 4);
    };

    $initiales = qtnc_initiales($locataire->locataire);

    // Loyer du mois en cours déjà saisi ?
    $recu = $periode['from'] > date('Y-m-t');

    $h = "<article class=\"lp-card\">";

    // En-tête : initiales, nom, adresse
    $h .= "<div class=\"lp-head\">";
        $h .= "<div class=\"lp-avatar\" aria-hidden=\"true\">" . esc_html($initiales) . "</div>";
        $h .= "<div class=\"lp-ident\">";
            $h .= "<div class=\"lp-nom\">" . esc_html($locataire->locataire) . "</div>";
            $h .= "<div class=\"lp-adresse\"><i class=\"fa fa-map-marker\" aria-hidden=\"true\"></i> " . esc_html($adresse)
                . (!empty($locataire->date_to) ? " · fin de bail le " . date('d/m/Y', strtotime($locataire->date_to)) : "") . "</div>";
        $h .= "</div>";
    $h .= "</div>";

    // Loyer du mois et état
    $h .= "<div class=\"lp-due\">";
        $h .= "<div class=\"lp-due-texte\">";
            $h .= "<span class=\"lp-due-label\">Loyer de " . esc_html($recu ? qtnc_mois_annee_fr(date('Y-m-d')) : $mois) . "</span>";
            $h .= "<span class=\"lp-due-montant\">" . esc_html($montant) . " €</span>";
        $h .= "</div>";
        if($recu){
            $h .= "<span class=\"lp-pastille lp-pastille-recu\"><i class=\"fa fa-check\" aria-hidden=\"true\"></i> Reçu</span>";
        }else{
            $h .= "<span class=\"lp-pastille lp-pastille-attente\">À saisir</span>";
        }
    $h .= "</div>";

    // Saisie du prochain loyer (en avance, plus discret, si le mois en cours est déjà reçu)
    $h .= "<form method=POST action=$script_upd_loyer accept-charset=\"UTF-8\" class=\"lp-form-loyer\" onsubmit=\"return confirmerLoyerRecu(this);\""
        . " data-mois=\"" . esc_attr($mois) . "\" data-montant=\"" . esc_attr($montant) . "\" data-locataire=\"" . esc_attr($locataire->locataire) . "\" data-email=\"" . esc_attr($locataire->email) . "\">";
        $h .= "<input type=\"hidden\" name=\"action\" value=\"2\">";
        $h .= "<input type=\"hidden\" name=\"locataire\" value=\"$locataire->id\">";
        $h .= "<input type=\"hidden\" name=\"period_from\" value=\"" . $periode['from'] . "\">";
        if($recu){
            $h .= "<button type=\"submit\" class=\"lp-btn-loyer lp-btn-loyer-avance\"><i class=\"fa fa-check\" aria-hidden=\"true\"></i> Saisir le loyer de " . esc_html($mois_court($periode['from'])) . "</button>";
        }else{
            $h .= "<button type=\"submit\" class=\"lp-btn-loyer\"><i class=\"fa fa-check\" aria-hidden=\"true\"></i> Saisir la réception du loyer</button>";
        }
        $h .= "<label class=\"lp-switch-ligne\">";
            $h .= "<span><i class=\"fa fa-envelope-o\" aria-hidden=\"true\"></i> Envoyer la quittance par e-mail";
            if(empty($locataire->email)){$h .= "<small class=\"lp-sans-email\">aucun e-mail renseigné</small>";}
            $h .= "</span>";
            $h .= "<input type=\"checkbox\" name=\"envoi\" value=\"1\" class=\"envoi-quittance lp-switch\" data-locataire=\"$locataire->id\"";
            $h .= empty($locataire->email) ? " disabled" : " checked";
            $h .= ">";
        $h .= "</label>";
    $h .= "</form>";

    // Ordinateur : séparateur avant la ligne "envoi par e-mail / espace locataire"
    $h .= "<div class=\"lp-sep\" aria-hidden=\"true\"></div>";

    // Espace locataire et nouveau lien
    $h .= "<div class=\"lp-actions\">";
        $h .= "<a href=\"" . esc_url($url_espace) . "\" target=\"_blank\" rel=\"noopener\" class=\"lp-btn-sec\"><i class=\"fa fa-user\" aria-hidden=\"true\"></i> Espace locataire</a>";
        $h .= "<form method=POST action=$script_upd_locataire accept-charset=\"UTF-8\" onsubmit=\"return confirm('" . esc_js("Créer un nouveau lien pour $locataire->locataire ? L'ancien lien ne fonctionnera plus.") . "');\">";
            $h .= "<input type=\"hidden\" name=\"action\" value=\"3\">";
            $h .= "<input type=\"hidden\" name=\"uuid\" value=\"$locataire->uuid\">";
            $h .= "<input type=\"hidden\" name=\"id\" value=\"$locataire->id\">";
            $h .= "<button type=\"submit\" class=\"lp-btn-sec\"><i class=\"fa fa-refresh\" aria-hidden=\"true\"></i> Nouveau lien</button>";
        $h .= "</form>";
    $h .= "</div>";

    // Quittances repliées : les 4 dernières, puis les plus anciennes dans un second repli
    $ligne = function($loyer) use ($locataire, $script_upd_loyer){
        $url = "/wp-content/plugins/quittances/scripts/quitpdf.php?locataire=$locataire->uuid&loyer=$loyer->uuid";
        $l = "<li>";
            $l .= "<div class=\"lp-q-texte\">";
                $l .= "<span class=\"lp-q-mois\">" . esc_html(ucfirst(qtnc_mois_annee_fr($loyer->period_from))) . "</span>";
                $l .= "<span class=\"lp-q-periode\">" . date('d/m', strtotime($loyer->period_from)) . " – " . date('d/m/Y', strtotime($loyer->period_to)) . " · " . ($loyer->loyer_nu + $loyer->charges) . " €</span>";
            $l .= "</div>";
            $l .= "<div class=\"lp-q-boutons\">";
                $l .= "<a href=\"$url&way=1\" target=\"_blank\" class=\"lp-pdf\" aria-label=\"" . esc_attr("Ouvrir la quittance de " . qtnc_mois_annee_fr($loyer->period_from)) . "\"><svg aria-hidden=\"true\" width=\"16\" height=\"16\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M12 4v11M7 10l5 5 5-5M5 20h14\"></path></svg>PDF</a>";
                $l .= "<a href=\"$url&way=3\" class=\"lp-mail\" aria-label=\"" . esc_attr("Envoyer la quittance de " . qtnc_mois_annee_fr($loyer->period_from) . " par e-mail") . "\"><svg aria-hidden=\"true\" width=\"18\" height=\"18\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><rect x=\"3\" y=\"5\" width=\"18\" height=\"14\" rx=\"2\"></rect><path d=\"M3 7l9 6 9-6\"></path></svg></a>";
                $l .= "<form method=POST action=$script_upd_loyer accept-charset=\"UTF-8\" onsubmit=\"return confirm('" . esc_js("Supprimer la quittance du " . date('d/m/Y', strtotime($loyer->period_from)) . " au " . date('d/m/Y', strtotime($loyer->period_to)) . " ? Cette action est définitive.") . "');\">";
                    $l .= "<input type=\"hidden\" name=\"action\" value=\"-1\">";
                    $l .= "<input type=\"hidden\" name=\"uuid\" value=\"$loyer->uuid\">";
                    $l .= "<input type=\"hidden\" name=\"id\" value=\"$loyer->id\">";
                    $l .= "<button type=\"submit\" class=\"lp-suppr\" aria-label=\"Supprimer cette quittance\"><svg aria-hidden=\"true\" width=\"18\" height=\"18\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3\"></path></svg></button>";
                $l .= "</form>";
            $l .= "</div>";
        $l .= "</li>";
        return $l;
    };

    $nb = count($loyersPayes);
    $h .= "<details class=\"lp-quittances\">";
        $h .= "<summary>";
            $h .= "<i class=\"fa fa-file-text-o lp-q-icone\" aria-hidden=\"true\"></i>";
            $h .= "<span class=\"lp-q-titre\">Quittances</span>";
            $h .= "<span class=\"lp-compteur\">$nb</span>";
            $h .= "<span class=\"lp-derniere\">" . ($nb > 0 ? "dernière : " . esc_html($mois_court($loyersPayes[0]->period_from)) : "") . "</span>";
            $h .= "<i class=\"fa fa-chevron-down lp-chevron\" aria-hidden=\"true\"></i>";
        $h .= "</summary>";
        if($nb == 0){
            $h .= "<p class=\"lp-vide\">Aucune quittance pour ce locataire.</p>";
        }else{
            // Mobile : liste compacte
            $h .= "<div class=\"d-md-none\">";
            $h .= "<ul>";
            foreach(array_slice($loyersPayes, 0, 4) as $loyer){$h .= $ligne($loyer);}
            $h .= "</ul>";
            if($nb > 4){
                $h .= "<details class=\"lp-q-plus\">";
                    $h .= "<summary>Voir les " . ($nb - 4) . " plus anciennes</summary>";
                    $h .= "<ul>";
                    foreach(array_slice($loyersPayes, 4) as $loyer){$h .= $ligne($loyer);}
                    $h .= "</ul>";
                $h .= "</details>";
            }
            $h .= "</div>";
            // Ordinateur : tableau avec modification, ouverture, téléchargement, envoi et suppression
            $h .= "<div class=\"d-none d-md-block\">" . qtnc_table_quittances($locataire, $loyersPayes, $script_upd_loyer) . "</div>";
        }
    $h .= "</details>";

    $h .= "</article>";
    return $h;
}

// Icône SVG (trait) pour les boutons de l'affichage ordinateur
function qtnc_icone($chemin, $taille = 18){
    return "<svg aria-hidden=\"true\" width=\"$taille\" height=\"$taille\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\">$chemin</svg>";
}

// Ordinateur : tableau des quittances d'un locataire (styles qt-table dans quittances.css).
// Le crayon déplie, sous la ligne, le formulaire de modification (action 0).
function qtnc_table_quittances($locataire, $loyersPayes, $script_upd_loyer){
    $h = "<div class=\"qt-table-cadre\"><table class=\"qt-table\">";
    $h .= "<thead><tr><th scope=\"col\">Période</th><th scope=\"col\">Montant</th><th scope=\"col\" class=\"qt-col-actions\">Quittance</th></tr></thead>";
    $h .= "<tbody>";
    foreach($loyersPayes as $loyer){
        $url = "/wp-content/plugins/quittances/scripts/quitpdf.php?locataire=$locataire->uuid&loyer=$loyer->uuid";
        $mois = qtnc_mois_annee_fr($loyer->period_from);
        $du_au = date('d/m/Y', strtotime($loyer->period_from)) . " au " . date('d/m/Y', strtotime($loyer->period_to));
        $id_edition = "qt-edition-" . $loyer->id;

        $h .= "<tr>";
            $h .= "<th scope=\"row\"><span class=\"qt-cell-titre\">" . esc_html(ucfirst($mois)) . "</span><span class=\"qt-cell-detail\">" . date('d/m', strtotime($loyer->period_from)) . " – " . date('d/m/Y', strtotime($loyer->period_to)) . "</span></th>";
            $h .= "<td><span class=\"qt-cell-titre\">" . qtnc_euros($loyer->loyer_nu + $loyer->charges) . "</span><span class=\"qt-cell-detail\">" . qtnc_euros($loyer->loyer_nu) . " loyer + " . qtnc_euros($loyer->charges) . " charges</span></td>";
            $h .= "<td class=\"qt-col-actions\"><div class=\"qt-q-actions\">";
                $h .= "<button type=\"button\" class=\"qt-ico\" data-bascule aria-expanded=\"false\" aria-controls=\"$id_edition\" aria-label=\"" . esc_attr("Modifier la quittance de $mois") . "\" title=\"Modifier\">" . qtnc_icone('<path d="M4 20h4L19 9l-4-4L4 16z"></path><path d="M14 6l4 4"></path>') . "</button>";
                $h .= "<span class=\"qt-ico-sep\" aria-hidden=\"true\"></span>";
                $h .= "<a href=\"$url&way=1\" target=\"_blank\" class=\"qt-ico\" aria-label=\"" . esc_attr("Ouvrir la quittance de $mois") . "\" title=\"Ouvrir\">" . qtnc_icone('<path d="M14 4h6v6M20 4l-9 9"></path><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"></path>') . "</a>";
                $h .= "<a href=\"$url&way=2\" target=\"_blank\" class=\"qt-ico\" aria-label=\"" . esc_attr("Télécharger la quittance de $mois") . "\" title=\"Télécharger le PDF\">" . qtnc_icone('<path d="M12 4v11M7 10l5 5 5-5M5 20h14"></path>') . "</a>";
                $h .= "<a href=\"$url&way=3\" class=\"qt-ico\" aria-label=\"" . esc_attr("Envoyer la quittance de $mois par e-mail") . "\" title=\"Envoyer par e-mail\">" . qtnc_icone('<rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 7l9 6 9-6"></path>') . "</a>";
                $h .= "<form method=POST action=$script_upd_loyer accept-charset=\"UTF-8\" onsubmit=\"return confirm('" . esc_js("Supprimer la quittance du $du_au ? Cette action est définitive.") . "');\">";
                    $h .= "<input type=\"hidden\" name=\"action\" value=\"-1\">";
                    $h .= "<input type=\"hidden\" name=\"uuid\" value=\"$loyer->uuid\">";
                    $h .= "<input type=\"hidden\" name=\"id\" value=\"$loyer->id\">";
                    $h .= "<button type=\"submit\" class=\"qt-ico qt-ico-suppr\" aria-label=\"" . esc_attr("Supprimer la quittance de $mois") . "\" title=\"Supprimer\">" . qtnc_icone('<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"></path>') . "</button>";
                $h .= "</form>";
            $h .= "</div></td>";
        $h .= "</tr>";

        $h .= "<tr id=\"$id_edition\" class=\"qt-edition\" hidden><td colspan=\"3\">";
            $h .= "<form method=POST action=$script_upd_loyer accept-charset=\"UTF-8\" class=\"qt-edition-form\">";
                $h .= "<input type=\"hidden\" name=\"action\" value=\"0\">";
                $h .= "<input type=\"hidden\" name=\"uuid\" value=\"$loyer->uuid\">";
                $h .= "<input type=\"hidden\" name=\"id\" value=\"$loyer->id\">";
                $h .= "<label class=\"qt-champ\">Du<input type=\"date\" name=\"date_from\" value=\"$loyer->period_from\" required></label>";
                $h .= "<label class=\"qt-champ\">Au<input type=\"date\" name=\"date_to\" value=\"$loyer->period_to\" required></label>";
                $h .= "<label class=\"qt-champ qt-champ-court\">Loyer nu (€)<input type=\"number\" name=\"loyer_nu\" value=\"" . esc_attr($loyer->loyer_nu) . "\" required></label>";
                $h .= "<label class=\"qt-champ qt-champ-court\">Charges (€)<input type=\"number\" name=\"charges\" value=\"" . esc_attr($loyer->charges) . "\" required></label>";
                $h .= "<button type=\"submit\" class=\"qt-btn-valider\">Modifier</button>";
            $h .= "</form>";
        $h .= "</td></tr>";
    }
    $h .= "</tbody></table></div>";
    return $h;
}

// Ordinateur : carte d'un locataire dont le bail est terminé (section "Anciens locataires", masquée sur mobile)
function qtnc_carte_ancien($locataire, $adresse, $loyersPayes, $url_espace, $script_upd_loyer, $script_upd_locataire){
    $nb = count($loyersPayes);
    $id_liste = "qt-ancien-" . $locataire->id;

    $h = "<article class=\"qt-ancien\">";
    $h .= "<div class=\"qt-ancien-ligne\">";
        $h .= "<div class=\"qt-ancien-ident\">";
            $h .= "<div class=\"qt-ancien-nom\">" . esc_html($locataire->locataire) . "</div>";
            $h .= "<div class=\"qt-ancien-detail\">" . esc_html($adresse) . (!empty($locataire->date_to) ? " · bail terminé le " . date('d/m/Y', strtotime($locataire->date_to)) : "") . "</div>";
        $h .= "</div>";
        $h .= "<div class=\"qt-ancien-droite\">";
            if($nb > 0){
                $h .= "<button type=\"button\" class=\"qt-lien-quittances\" data-bascule aria-expanded=\"false\" aria-controls=\"$id_liste\">$nb quittance" . ($nb > 1 ? "s" : "") . " · " . esc_html(qtnc_mois_annee_fr($loyersPayes[0]->period_from)) . "</button>";
            }else{
                $h .= "<span class=\"qt-ancien-detail\">Aucune quittance</span>";
            }
            $h .= "<a href=\"" . esc_url($url_espace) . "\" target=\"_blank\" rel=\"noopener\" class=\"qt-ico-cadre\" aria-label=\"Espace locataire\" title=\"Espace locataire\">" . qtnc_icone('<circle cx="12" cy="8" r="4"></circle><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"></path>') . "</a>";
            $h .= "<form method=POST action=$script_upd_locataire accept-charset=\"UTF-8\" onsubmit=\"return confirm('" . esc_js("Créer un nouveau lien pour $locataire->locataire ? L'ancien lien ne fonctionnera plus.") . "');\">";
                $h .= "<input type=\"hidden\" name=\"action\" value=\"3\">";
                $h .= "<input type=\"hidden\" name=\"uuid\" value=\"$locataire->uuid\">";
                $h .= "<input type=\"hidden\" name=\"id\" value=\"$locataire->id\">";
                $h .= "<button type=\"submit\" class=\"qt-ico-cadre\" aria-label=\"Nouveau lien\" title=\"Nouveau lien (coupe l'accès par l'ancien lien)\">" . qtnc_icone('<path d="M20 11a8 8 0 0 0-14.9-3.5M4 4v4h4"></path><path d="M4 13a8 8 0 0 0 14.9 3.5M20 20v-4h-4"></path>') . "</button>";
            $h .= "</form>";
        $h .= "</div>";
    $h .= "</div>";
    if($nb > 0){
        $h .= "<div id=\"$id_liste\" hidden>" . qtnc_table_quittances($locataire, $loyersPayes, $script_upd_loyer) . "</div>";
    }
    $h .= "</article>";
    return $h;
}
