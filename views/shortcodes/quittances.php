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
   wp_enqueue_script('tdb_quittances', plugins_url($pluginName) . '/js/tdb_quittances.js?1024', '','',true );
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
    $html .= "<h2>Gestion locative</h2>";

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
    $html .= "<div id=\"phrase_pour_afficher\" onclick=\"showInfos(true)\" class=\"row mb10 clicable\">";
        $html .= "<div class=\"col-12 col-md-12\" style=\"text-align:center;\">";
            $html .= "Cliquer pour afficher";
        $html .= "</div>";
    $html .= "</div>";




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

    // ===== Ordinateur : section "Ajouter un loyer perçu" (sur mobile, elle est affichée après "Loyers perçus") =====
    $html .= "<div class=\"d-none d-md-block\">";
    $html .= "<div class=\"row tableTitle mt30\" style=\"margin-top: 20px;\">";
    $html .= "<div class=\"col-11\">";
          $html .= "Ajouter un loyer perçu";
    $html .= "</div>";
    $html .= "<div class=\"col-1\">";
    $html .= "</div>";
$html .= "</div>";


if(count($locataires) > 0){
    foreach ($locataires as $locataire) {
        $html .= "<div class=\"row\" style=\"display:none;\">";
        $html .= "<div class=\"col-3\">";
            $html .= "<input id=\"loyer_$locataire->id\" type=\"hidden\" value=\"$locataire->loyer\">";
        $html .= "</div>";
        $html .= "<div class=\"col-3\">";
            $html .= "<input id=\"charges_$locataire->id\" type=\"hidden\" value=\"$locataire->charges\">";
        $html .= "</div>";
        $html .= "</div>";
    }

    $thisMonthFirstDay = date("Y-m") . "-01";
    $newtMonthFirstDay = date('Y-m-d', strtotime($thisMonthFirstDay. ' + 1 months'));
    $thisMonthLastDay = date('Y-m-d', strtotime($newtMonthFirstDay. ' - 1 days'));

    $html .= "<div id=\"ajout\" style=\"padding-top:10px;\">";

        $html .= "<form method=POST action=$script_upd_loyer accept-charset=\"UTF-8\">";

        $html .= "<input name=\"action\" type=\"hidden\" value=\"1\">";

        $html .= "<div class=\"row mb10\">";
                $html .= "<div class=\"col-12 col-md-2\">";
                    $html .= "<label for=\"locataire\" class=\"myFormLabels\">Locataire</label>";
                    $html .= "<select name=\"locataire\" id=\"select_locataire\" class=\"form-select\" style=\"min-height: 33px;\" required>";
                    $html .= "<option value=\"\">Choisir un locataire...</option>";
                            foreach ($locataires as $locataire) {
                                $html .= "<option value=\"$locataire->id\">$locataire->locataire";
                                if(!empty($locataire->date_to) && $locataire->date_to < date('Y-m-d')){$html .= " (bail terminé)";}
                                $html .= "</option>";
                            }
                    $html .= "</select>";
                $html .= "</div>";

                $html .= "<div class=\"col-12 col-md-2\">";
                $html .= "<label for=\"date_from\" class=\"myFormLabels\">Période du...</label>
                    <input name=\"date_from\" id=\"date_from\" class=\"form-control editable-contrat\" type=\"date\" value=\"$thisMonthFirstDay\">
                    <span name=\"startDateSelected\" id=\"startDateSelected\"></span>";
                $html .= "</div>";
            
                $html .= "<div class=\"col-12 col-md-2\">";
                $html .= "<label for=\"date_to\" class=\"myFormLabels\">Au...</label>";
                $html .= "<input name=\"date_to\" id=\"date_to\" class=\"form-control editable-contrat\" type=\"date\" value=\"$thisMonthLastDay\">
                    <span name=\"endDateSelected\" id=\"endDateSelected\"></span>";
                $html .= "</div>";

                $html .= "<div class=\"col-12 col-md-2\">";
                    $html .= "<label for=\"loyer_nu\" class=\"myFormLabels\">Montant du loyer nu</label>";
                    $html .= "<input id=\"loyer_nu\" type=\"number\" class=\"form-control\" name=\"loyer_nu\" required>";
                $html .= "</div>";

                $html .= "<div class=\"col-12 col-md-2\">";
                    $html .= "<label for=\"charges\" class=\"myFormLabels\">Charges</label>";
                    $html .= "<input id=\"charges\" type=\"number\" class=\"form-control\" name=\"charges\" required>";
                $html .= "</div>";

                $html .= "<div class=\"col-12 col-md-2\" style=\"text-align:right;\">";
                    $html .= "<button type=\"submit\" class=\"btn btn-success\" style=\"margin-top: 25px; width:100%;\">Ajouter</button>";
                $html .= "</div>";

        $html .= "</div>";
        $html .= "</form>";

    $html .= "</div>";
}else{
    $html .= "<div class=\"row mb10\">";
        $html .= "<div class=\"col-12\">";
    $apparts = $wpdb->get_results("select * from " . $wpdb->prefix . "qtnc_appartements where id_proprio = $user->id and date_vente is NULL order by date_achat desc");
    if(count($apparts)>0){
            $html .= "Commencez par ajouter un locataire sur <a href=\"/wp-admin/admin.php?page=locataires\">cette page</a>";
    }else{    
            $html .= "Commencez par ajouter un appartement sur <a href=\"/wp-admin/admin.php?page=apparts\">cette page</a>";
    }
        $html .= "</div>";
    $html .= "</div>";
}
    $html .= "</div>";


    $html .= "<div class=\"row tableTitle mt30\" style=\"margin-top: 20px;\">";
    $html .= "<div class=\"col-11\">";
          $html .= "Loyers perçus";
    $html .= "</div>";
    $html .= "<div class=\"col-1\">";
    $html .= "</div>";
$html .= "</div>";

    // Mobile : résumé du mois en cours (baux en cours seulement)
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
    if($nb_baux > 0){
        $html .= "<p class=\"lp-resume d-md-none\">" . esc_html(ucfirst(qtnc_mois_annee_fr(date('Y-m-d')))) . " : $nb_recus loyer" . ($nb_recus > 1 ? "s" : "") . " reçu" . ($nb_recus > 1 ? "s" : "") . " sur $nb_baux · " . number_format($total_attendu, 0, ',', ' ') . " € attendus</p>";
    }


if(count($locataires) > 0){

    $mois_courts = array('jan.','fév.','mars','avr.','mai','juin','juil.','août','sep.','oct.','nov.','déc.');
    foreach($locataires as $locataire){

        $adresse = $wpdb->get_var("select adresse from " . $wpdb->prefix . "qtnc_appartements where id = ".$locataire->id_appartement);
        $periode = $periodes[$locataire->id];
        $mois = qtnc_mois_annee_fr($periode['from']);
        $montant = $locataire->loyer + $locataire->charges;
        $loyersPayes = $wpdb->get_results("select * from " . $wpdb->prefix . "qtnc_loyers where id_locataire = " . $locataire->id . " order by period_from desc");
        $url_espace = qtnc_url_espace_locataire(qtnc_token_locataire($locataire->id));

        // ===== Mobile : une carte par bail en cours (les baux terminés ne sont pas affichés) =====
        if($periode['actif']){
            $html .= qtnc_carte_mobile($locataire, $adresse, $periode, $mois, $montant, $loyersPayes, $url_espace, $mois_courts, $script_upd_loyer, $script_upd_locataire);
        }

        // ===== Ordinateur : affichage inchangé =====
        $html .= "<div class=\"bloc-locataire d-none d-md-block\">";
        $html .= "<br /><strong>$locataire->locataire, $adresse</strong>";
        if(!empty($locataire->date_to)){
            $html .= " <span style=\"font-size:14px; color:#666;\">(fin de bail le " . date('d/m/Y', strtotime($locataire->date_to)) . ")</span>";
        }

        // Bouton "Saisir réception loyer" : enregistre le prochain loyer, avec ou sans envoi de la quittance
        if($periode['actif']){
            $html .= "<form method=POST action=$script_upd_loyer accept-charset=\"UTF-8\" style=\"display:inline; margin-left:15px;\" onsubmit=\"return confirmerLoyerRecu(this);\""
                . " data-mois=\"" . esc_attr($mois) . "\" data-montant=\"" . esc_attr($montant) . "\" data-locataire=\"" . esc_attr($locataire->locataire) . "\" data-email=\"" . esc_attr($locataire->email) . "\">";
                $html .= "<input type=\"hidden\" name=\"action\" value=\"2\">";
                $html .= "<input type=\"hidden\" name=\"locataire\" value=\"$locataire->id\">";
                $html .= "<input type=\"hidden\" name=\"period_from\" value=\"" . $periode['from'] . "\">";
                $html .= "<button type=\"submit\" class=\"btn btn-sm btn-success\"><i class=\"fa fa-check\" aria-hidden=\"true\"></i> Saisir réception loyer " . esc_html($mois_courts[intval(substr($periode['from'], 5, 2)) - 1] . " " . substr($periode['from'], 0, 4)) . " ($montant €)</button>";
                $html .= "<label style=\"margin-left:8px; font-size:14px;\"";
                if(empty($locataire->email)){$html .= " title=\"Aucun e-mail renseigné pour ce locataire\"";}
                $html .= "><input type=\"checkbox\" name=\"envoi\" value=\"1\" class=\"envoi-quittance\" data-locataire=\"$locataire->id\"";
                $html .= empty($locataire->email) ? " disabled" : " checked";
                $html .= "> avec envoi de mail</label>";
            $html .= "</form>";
        }

        // Espace locataire : lien secret et renouvellement du lien
        $html .= "<span class=\"espace-locataire\">";
            $html .= "<a href=\"" . esc_url($url_espace) . "\" target=\"_blank\" rel=\"noopener\" title=\"Le lien envoyé au locataire en bas de chaque quittance\"><i class=\"fa fa-user\" aria-hidden=\"true\"></i> Espace locataire</a>";
            $html .= "<form method=POST action=$script_upd_locataire accept-charset=\"UTF-8\" style=\"display:inline; margin-left:10px;\" onsubmit=\"return confirm('" . esc_js("Créer un nouveau lien pour $locataire->locataire ? L'ancien lien ne fonctionnera plus.") . "');\">";
                $html .= "<input type=\"hidden\" name=\"action\" value=\"3\">";
                $html .= "<input type=\"hidden\" name=\"uuid\" value=\"$locataire->uuid\">";
                $html .= "<input type=\"hidden\" name=\"id\" value=\"$locataire->id\">";
                $html .= "<button type=\"submit\" class=\"btn btn-link btn-sm p-0\" style=\"font-size:14px;\" title=\"Coupe l'accès par l'ancien lien\"><i class=\"fa fa-refresh\" aria-hidden=\"true\"></i> Nouveau lien</button>";
            $html .= "</form>";
        $html .= "</span>";

        $html .= "<details class=\"mt-2\">";
        $html .= "<summary class=\"clicable\" style=\"font-size:14px;\">Quittances (" . count($loyersPayes) . ")";
        if(count($loyersPayes) > 0){
            $html .= " - dernière : " . qtnc_mois_annee_fr($loyersPayes[0]->period_from);
        }
        $html .= "</summary>";

        if(count($loyersPayes)>0){
        foreach($loyersPayes as $loyer){
            $url = "/wp-content/plugins/quittances/scripts/quitpdf.php?locataire=$locataire->uuid&loyer=$loyer->uuid";
            $html .= "<div class=\"row mt-2\">";
                $html .= "<div class=\"col-12 col-md-3\">";
                    $html .= "<img id=\"crayon_$loyer->id\" onclick=\"showEditionRow($loyer->id, true)\" src=\"" . plugins_url($pluginName) . "/images/crayon.png\" class=\"clicable\" width=\"20\">";
                    $html .= "<img id=\"croix_$loyer->id\" onclick=\"showEditionRow($loyer->id, false)\" src=\"" . plugins_url($pluginName) . "/images/cancel.png\" class=\"clicable\" style=\"display:none;\" width=\"20\">";
                    $html .= "<span style=\"margin-left:5px;\">Du " . date('d/m/Y', strtotime($loyer->period_from)) . " au " . date('d/m/Y', strtotime($loyer->period_to)) ."</span>";
                $html .= "</div>";

                $total = $loyer->loyer_nu + $loyer->charges;
                $html .= "<div class=\"col-12 col-md-3\">";
                    $html .= $total . " € <span style=\"font-size:12px;\">(loyer de " . $loyer->loyer_nu . " € + " . $loyer->charges . " € de charges)</span>";
                $html .= "</div>";
                
                $html .= "<div class=\"col-12 col-md-2\">";
                    $html .= "quittance : <a href=\"$url&way=1\" target=\"_blank\"><i class=\"fa fa-external-link\" aria-hidden=\"true\"></i></a> - <a href=\"$url&way=2\" target=\"_blank\"><i class=\"fa fa-download\" aria-hidden=\"true\"></i></a> - <a href=\"$url&way=3\"><i class=\"fa fa-envelope\" aria-hidden=\"true\"></i></a>";
                    $html .= " - <form method=POST action=$script_upd_loyer accept-charset=\"UTF-8\" style=\"display:inline;\" onsubmit=\"return confirm('" . esc_js("Supprimer la quittance du " . date('d/m/Y', strtotime($loyer->period_from)) . " au " . date('d/m/Y', strtotime($loyer->period_to)) . " ? Cette action est définitive.") . "');\">";
                        $html .= "<input type=\"hidden\" name=\"action\" value=\"-1\">";
                        $html .= "<input type=\"hidden\" name=\"uuid\" value=\"$loyer->uuid\">";
                        $html .= "<input type=\"hidden\" name=\"id\" value=\"$loyer->id\">";
                        $html .= "<button type=\"submit\" class=\"btn btn-link p-0 align-baseline text-danger\" title=\"Supprimer cette quittance\"><i class=\"fa fa-trash\" aria-hidden=\"true\"></i></button>";
                    $html .= "</form>";
                $html .= "</div>";
            $html .= "</div>";

            $html .= "<div id=\"edition_$loyer->id\" class=\"row mt-2\" style=\"display:none;\">";
                $html .= "<div class=\"col-8\">";
                    $html .= "<form method=POST action=$script_upd_loyer accept-charset=\"UTF-8\">";
                        $html .= "<input type=\"hidden\" name=\"action\" value=\"0\">";
                        $html .= "<input type=\"hidden\" name=\"uuid\" value=\"$loyer->uuid\">";
                        $html .= "<input type=\"hidden\" name=\"id\" value=\"$loyer->id\">";
                            $html .= "<div class=\"row mt-2\">";
                                $html .= "<div class=\"col-12 col-md-3\">";
                                $html .= "<label for=\"date_from\" class=\"myFormLabels\">Période du...</label>
                                    <input name=\"date_from\" id=\"date_from\" class=\"form-control\" type=\"date\" value=\"$loyer->period_from\">
                                    <span name=\"startDateSelected\" id=\"startDateSelected\"></span>";
                                $html .= "</div>";
                            
                                $html .= "<div class=\"col-12 col-md-3\">";
                                $html .= "<label for=\"date_to\" class=\"myFormLabels\">Au...</label>";
                                $html .= "<input name=\"date_to\" id=\"date_to\" class=\"form-control\" type=\"date\" value=\"$loyer->period_to\">
                                    <span name=\"endDateSelected\" id=\"endDateSelected\"></span>";
                                $html .= "</div>";

                                $html .= "<div class=\"col-12 col-md-2\">";
                                    $html .= "<label for=\"loyer_nu\" class=\"myFormLabels\">Loyer</label>";
                                    $html .= "<input id=\"loyer_nu\" type=\"number\" class=\"form-control\" name=\"loyer_nu\" value=\"$loyer->loyer_nu\" required>";
                                $html .= "</div>";

                                $html .= "<div class=\"col-12 col-md-2\">";
                                    $html .= "<label for=\"charges\" class=\"myFormLabels\">Charges</label>";
                                    $html .= "<input id=\"charges\" type=\"number\" class=\"form-control\" name=\"charges\" value=\"$loyer->charges\" required>";
                                $html .= "</div>";

                                $html .= "<div class=\"col-12 col-md-2\" style=\"text-align:right;\">";
                                    $html .= "<button type=\"submit\" class=\"btn btn-success\" style=\"margin-top: 25px; width:100%;\">Modifier</button>";
                                $html .= "</div>";
                            $html .= "</div>";
                    $html .= "</form>";
                $html .= "</div>";
                $html .= "<div class=\"col-1\">";
                    $html .= "<form method=POST action=$script_upd_loyer accept-charset=\"UTF-8\">";
                        $html .= "<input type=\"hidden\" name=\"action\" value=\"-1\">";
                        $html .= "<input type=\"hidden\" name=\"uuid\" value=\"$loyer->uuid\">";
                        $html .= "<input type=\"hidden\" name=\"id\" value=\"$loyer->id\">";
                        $html .= "<div class=\"row mt-2\">";
                            $html .= "<div class=\"col-12\">";
                                $html .= "<button type=\"submit\" class=\"btn btn-danger\" style=\"margin-top: 25px; width:100%;\">Supprimer</button>";
                            $html .= "</div>";
                        $html .= "</div>";
                    $html .= "</form>";
                $html .= "</div>";
            $html .= "</div>";
        }}else{
            $html .= "<div class=\"row mb10\">";
                $html .= "<div class=\"col-12\">";
                    $html .= "Aucune saisie effectuée pour ce locataire.";
                $html .= "</div>";
            $html .= "</div>";
        }
        $html .= "</details>";
        $html .= "</div>";
    }}else{
        $html .= "<div class=\"row mb10\">";
            $html .= "<div class=\"col-12\">";
                $html .= "Aucune saisie effectuée.";
            $html .= "</div>";
        $html .= "</div>";
    }




    // ===== Mobile : section "Ajouter un loyer perçu", après "Loyers perçus" =====
    $html .= "<section class=\"la-section d-md-none\">";
        $html .= "<div class=\"row tableTitle mt30\" style=\"margin-top: 20px;\"><div class=\"col-12\">Ajouter un loyer perçu</div></div>";
        $html .= "<p class=\"la-sous-titre\">Pour un loyer hors échéance : paiement partiel, régularisation, rattrapage…</p>";
        if(count($locataires) > 0){
            $html .= qtnc_formulaire_ajout_mobile($locataires, $periodes, $script_upd_loyer);
        }else{
            $html .= "<p class=\"lp-vide\">Commencez par ajouter un locataire ou un appartement.</p>";
        }
    $html .= "</section>";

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

// Mobile : formulaire "Ajouter un loyer perçu" (styles la- dans quittances.css, comportement dans tdb_quittances.js).
// Envoie les mêmes champs que le formulaire ordinateur (action 1), plus "envoi" pour la quittance par e-mail.
// Seuls les baux en cours sont proposés, comme pour les cartes.
function qtnc_formulaire_ajout_mobile($locataires, $periodes, $script_upd_loyer){
    global $wpdb;
    $debut = date('Y-m-01');
    $fin = date('Y-m-t');

    $h = "<form method=POST action=$script_upd_loyer accept-charset=\"UTF-8\" class=\"la-form\">";
    $h .= "<input type=\"hidden\" name=\"action\" value=\"1\">";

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

// Carte mobile d'un bail en cours (styles dans quittances.css, préfixe lp-).
// Les formulaires envoient les mêmes champs que l'affichage ordinateur.
function qtnc_carte_mobile($locataire, $adresse, $periode, $mois, $montant, $loyersPayes, $url_espace, $mois_courts, $script_upd_loyer, $script_upd_locataire){
    $mois_court = function($date) use ($mois_courts){
        return $mois_courts[intval(substr($date, 5, 2)) - 1] . " " . substr($date, 0, 4);
    };

    $initiales = qtnc_initiales($locataire->locataire);

    // Loyer du mois en cours déjà saisi ?
    $recu = $periode['from'] > date('Y-m-t');

    $h = "<article class=\"lp-card d-md-none\">";

    // En-tête : initiales, nom, adresse
    $h .= "<div class=\"lp-head\">";
        $h .= "<div class=\"lp-avatar\" aria-hidden=\"true\">" . esc_html($initiales) . "</div>";
        $h .= "<div class=\"lp-ident\">";
            $h .= "<div class=\"lp-nom\">" . esc_html($locataire->locataire) . "</div>";
            $h .= "<div class=\"lp-adresse\"><i class=\"fa fa-map-marker\" aria-hidden=\"true\"></i> " . esc_html($adresse) . "</div>";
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
            $h .= "<i class=\"fa fa-file-text-o\" aria-hidden=\"true\"></i>";
            $h .= "<span class=\"lp-q-titre\">Quittances</span>";
            $h .= "<span class=\"lp-compteur\">$nb</span>";
            $h .= "<span class=\"lp-derniere\">" . ($nb > 0 ? "dernière : " . esc_html($mois_court($loyersPayes[0]->period_from)) : "") . "</span>";
            $h .= "<i class=\"fa fa-chevron-down lp-chevron\" aria-hidden=\"true\"></i>";
        $h .= "</summary>";
        if($nb == 0){
            $h .= "<p class=\"lp-vide\">Aucune quittance pour ce locataire.</p>";
        }else{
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
        }
    $h .= "</details>";

    $h .= "</article>";
    return $h;
}
