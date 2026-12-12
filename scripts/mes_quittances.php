<?php
require(dirname(__FILE__) . '/../../../../wp-load.php');

// Espace locataire : liste des quittances, accessible par lien secret (sans compte)
global $wpdb;

header("X-Robots-Tag: noindex, nofollow");
header("Referrer-Policy: no-referrer");

$token = (isset($_GET['acces']) && is_string($_GET['acces'])) ? $_GET['acces'] : "";
$locataire = null;
if(strlen($token) == 64){
    $locataire = $wpdb->get_row($wpdb->prepare(
        "SELECT t1.id, t1.uuid, t1.locataire, t2.adresse, t2.cp, t2.ville, t2.id_proprio FROM " . $wpdb->prefix . "qtnc_locataires as t1 LEFT JOIN " . $wpdb->prefix . "qtnc_appartements as t2 on t1.id_appartement = t2.id WHERE t1.token_acces = %s",
        $token
    ));
}

$mois_fr = array(1 => "janvier", "février", "mars", "avril", "mai", "juin", "juillet", "août", "septembre", "octobre", "novembre", "décembre");

// Demande de quittance : e-mail envoyé au propriétaire
$demande = isset($_GET['demande']) ? $_GET['demande'] : "";
if($locataire && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mois_demande']) && is_string($_POST['mois_demande'])){
    $retour = "erreur";
    if(preg_match('/^(\d{4})-(\d{2})$/', $_POST['mois_demande'], $m) && (int)$m[2] >= 1 && (int)$m[2] <= 12){
        $proprio = $wpdb->get_row($wpdb->prepare(
            "SELECT email, email_nom FROM " . $wpdb->prefix . "qtnc_proprietaires WHERE user_id = %d",
            $locataire->id_proprio
        ));
        if($proprio && !empty($proprio->email)){
            $mois_annee = $mois_fr[(int)$m[2]] . " " . $m[1];
            $corps = "Bonjour<br /><br />" . esc_html($locataire->locataire) . " demande à recevoir sa quittance de loyer de " . esc_html($mois_annee) . ". "
                . '<a href="https://factures.fabslab.eu/wp-login.php">Aller sur le site pour la générer.</a>';
            $headers = array(
                "Content-Type: text/html; charset=UTF-8",
                "From: " . $proprio->email_nom . " <" . $proprio->email . ">",
            );
            if(wp_mail($proprio->email, "Demande de quittance", $corps, $headers)){
                $retour = "ok";
            }
        }
    }
    $wpdb->close();
    header("Location: " . strtok($_SERVER['REQUEST_URI'], '?') . "?acces=" . urlencode($token) . "&demande=" . $retour, true, 303);
    exit;
}

$loyers = array();
if($locataire){
    $loyers = $wpdb->get_results($wpdb->prepare(
        "SELECT uuid, period_from, period_to, loyer_nu, charges FROM " . $wpdb->prefix . "qtnc_loyers WHERE id_locataire = %d ORDER BY period_from DESC",
        $locataire->id
    ));
}else{
    status_header(404);
}
$wpdb->close();

$url_pdf = plugins_url('quittances') . "/scripts/quitpdf.php";

// Montant au format français : "750 €" ou "750,50 €" (espaces insécables)
function el_euros($montant){
    $montant = floatval($montant);
    return number_format($montant, (fmod($montant, 1) != 0) ? 2 : 0, ',', "\u{00A0}") . "\u{00A0}€";
}

// Icône au trait (même style que les maquettes)
function el_icone($chemin, $taille = 18){
    return '<svg aria-hidden="true" width="' . $taille . '" height="' . $taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $chemin . '</svg>';
}
$ico_voir = '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"></path><circle cx="12" cy="12" r="3"></circle>';
$ico_pdf = '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"></path>';

// Quittances regroupées par année, avec les libellés d'affichage
$annees = array();
foreach($loyers as $loyer){
    $debut = strtotime($loyer->period_from);
    $fin = strtotime($loyer->period_to);
    $mois = $mois_fr[(int)date('n', $debut)];
    $lien = $url_pdf . "?locataire=" . urlencode($locataire->uuid) . "&loyer=" . urlencode($loyer->uuid) . "&acces=" . urlencode($token);
    $annees[date('Y', $debut)][] = array(
        'titre' => ucfirst($mois) . " " . date('Y', $debut),
        'de_mois' => (in_array($mois[0], array('a', 'o')) ? "d'" : "de ") . $mois . " " . date('Y', $debut),
        'periode' => "Du " . date('d/m/Y', $debut) . " au " . date('d/m/Y', $fin),
        'periode_courte' => (date('Y', $debut) == date('Y', $fin) ? date('d/m', $debut) : date('d/m/Y', $debut)) . " – " . date('d/m/Y', $fin),
        'montant' => el_euros($loyer->loyer_nu + $loyer->charges),
        'voir' => $lien . "&way=1",
        'pdf' => $lien . "&way=2",
    );
}
$derniere = count($loyers) ? reset($annees)[0] : null;
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Mes quittances de loyer</title>
<style>
    *, *::before, *::after { box-sizing: border-box; }
    body { margin: 0; background: #F3F5F4; color: #18201B; font-family: Manrope, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
    a { color: #24603B; }
    main { max-width: 1120px; margin: 0 auto; padding: 20px 16px 24px; display: flex; flex-direction: column; gap: 20px; }
    h1 { margin: 0; font-size: 26px; line-height: 34px; font-weight: 800; letter-spacing: -0.015em; }
    h2 { margin: 0; }
    p { margin: 0; }
    .entete { display: flex; flex-direction: column; gap: 8px; }
    .entete-nom { font-size: 16px; line-height: 22px; font-weight: 700; }
    .entete-adresse { display: flex; gap: 4px; align-items: center; font-size: 14px; line-height: 20px; color: #56615B; }
    .entete-adresse svg { flex: none; }
    .carte { background: #FFFFFF; border: 1px solid #E1E7E3; border-radius: 16px; padding: 20px; }
    .muted { color: #56615B; }

    /* Boutons */
    .btn { height: 44px; padding: 0 16px; border: 1px solid #D5DDD8; border-radius: 12px; background: #FFFFFF; color: #18201B; font: inherit; font-size: 15px; font-weight: 700; text-decoration: none; display: inline-flex; gap: 8px; align-items: center; justify-content: center; cursor: pointer; white-space: nowrap; }
    .btn:hover { background: #F6F8F7; color: #18201B; }
    .btn-plein { border-color: #2F7A4B; background: #2F7A4B; color: #FFFFFF; }
    .btn-plein:hover { background: #24603B; border-color: #24603B; color: #FFFFFF; }
    .btn:focus-visible, .ico:focus-visible { outline: 3px solid #9BC8AA; outline-offset: 2px; }

    /* Demander une quittance */
    .demande { display: flex; flex-direction: column; gap: 12px; }
    .demande h2 { font-size: 17px; line-height: 24px; font-weight: 800; }
    .demande p { font-size: 14px; line-height: 20px; }
    .demande-texte { display: flex; flex-direction: column; gap: 2px; }

    /* Dernière quittance */
    .derniere { display: flex; flex-direction: column; gap: 16px; }
    .derniere-info { display: flex; gap: 14px; align-items: center; }
    .pastille { width: 48px; height: 48px; flex: none; border-radius: 12px; background: #E3F0E7; color: #24603B; display: flex; align-items: center; justify-content: center; }
    .derniere-textes { display: flex; flex-direction: column; gap: 2px; }
    .derniere-label { font-size: 13px; line-height: 18px; font-weight: 700; }
    .derniere-mois { font-size: 24px; line-height: 32px; font-weight: 800; }
    .derniere-detail { font-size: 14px; line-height: 20px; }
    .derniere-actions { display: flex; gap: 8px; }
    .derniere-actions .btn { height: 48px; flex: 1; }

    /* Messages */
    .message { padding: 12px 16px; border-radius: 12px; font-size: 14px; line-height: 20px; font-weight: 600; }
    .message.ok { background: #E3F0E7; color: #1F5A35; }
    .message.erreur { background: #FDECEA; color: #8A1C12; }

    /* Liste par année */
    .annee { display: flex; flex-direction: column; gap: 10px; }
    .annee h2 { display: flex; justify-content: space-between; align-items: baseline; font-size: 17px; line-height: 24px; font-weight: 800; }
    .annee h2 span { font-size: 13px; font-weight: 600; color: #56615B; }

    /* Mobile : liste */
    .liste { list-style: none; margin: 0; padding: 0; background: #FFFFFF; border: 1px solid #E1E7E3; border-radius: 16px; overflow: hidden; }
    .liste li { display: flex; align-items: center; gap: 10px; padding: 10px 14px; min-height: 64px; }
    .liste li + li { border-top: 1px solid #EEF2EF; }
    .liste-textes { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .liste-mois { font-size: 15px; line-height: 20px; font-weight: 700; }
    .liste-periode { font-size: 13px; line-height: 18px; }
    .liste-montant { font-size: 15px; font-weight: 700; margin-right: 4px; white-space: nowrap; }
    .ico { width: 44px; height: 44px; flex: none; border-radius: 10px; border: 1px solid #D5DDD8; background: #FFFFFF; color: #3C4741; display: flex; align-items: center; justify-content: center; }
    .ico-pdf { border-color: #E3F0E7; background: #E3F0E7; color: #24603B; }
    .ico:hover { background: #F6F8F7; color: #18201B; }
    .ico-pdf:hover { background: #D3E8DA; color: #1F5A35; }

    /* Ordinateur : tableau */
    .tableau { display: none; width: 100%; border-collapse: separate; border-spacing: 0; background: #FFFFFF; border: 1px solid #E1E7E3; border-radius: 16px; overflow: hidden; font-size: 15px; }
    .tableau thead th { text-align: left; padding: 12px 16px; background: #F6F8F7; font-size: 12px; font-weight: 700; color: #56615B; text-transform: uppercase; letter-spacing: 0.04em; border-bottom: 1px solid #E1E7E3; }
    .tableau tbody th, .tableau tbody td { border-bottom: 1px solid #EEF2EF; }
    .tableau tbody tr:last-child th, .tableau tbody tr:last-child td { border-bottom: 0; }
    .tableau tbody th { text-align: left; padding: 10px 16px; font-weight: 400; }
    .tableau-periode { display: flex; flex-direction: column; }
    .tableau-periode span:first-child { font-weight: 700; }
    .tableau-periode span + span { font-size: 13px; color: #56615B; }
    .tableau .montant { padding: 10px 16px; font-weight: 700; white-space: nowrap; }
    .tableau .col-actions { text-align: right; }
    .tableau .actions { padding: 8px 12px; }
    .tableau .actions div { display: flex; gap: 8px; justify-content: flex-end; }
    .tableau .actions .btn { height: 40px; padding: 0 12px; border-radius: 10px; font-size: 14px; gap: 6px; }
    .tableau .actions .btn-doux { border-color: #E3F0E7; background: #E3F0E7; color: #1F5A35; }
    .tableau .actions .btn-doux:hover { background: #D3E8DA; }

    /* Fenêtre de demande */
    dialog { border: 0; border-radius: 16px; padding: 24px; max-width: 380px; width: calc(100% - 32px); color: #18201B; box-shadow: 0 10px 30px rgba(0,0,0,.2); }
    dialog::backdrop { background: rgba(24,32,27,.45); }
    dialog h2 { font-size: 17px; line-height: 24px; font-weight: 800; margin: 0 0 16px; }
    dialog select { width: 100%; height: 48px; padding: 0 12px; font: inherit; font-size: 16px; color: #18201B; background: #FFFFFF; border: 1px solid #D5DDD8; border-radius: 12px; margin-bottom: 20px; }
    dialog .boutons { display: flex; justify-content: flex-end; gap: 8px; }

    .vide { font-size: 15px; }
    .court { display: none; }

    @media (max-width: 767.98px) {
        .derniere-actions .long { display: none; }
        .derniere-actions .court { display: inline; }
    }
    @media (min-width: 768px) {
        main { padding: 40px 32px; gap: 24px; }
        h1 { font-size: 32px; line-height: 40px; }
        .demande { flex-direction: row; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px 24px; padding: 16px 20px; }
        .demande-texte { flex: 1 1 320px; min-width: 0; }
        .demande .btn { flex: none; }
        .derniere { flex-direction: row; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px 24px; }
        .derniere-actions { flex: none; }
        .derniere-actions .btn { flex: none; }
        .derniere-actions .btn-plein { padding: 0 20px; }
        .annee h2 { justify-content: flex-start; gap: 12px; font-size: 18px; }
        .liste { display: none; }
        .tableau { display: table; }
    }
</style>
</head>
<body>
<main>
<?php if(!$locataire){ ?>
    <div class="carte">
        <h1>Lien invalide</h1>
        <p class="muted" style="margin-top:8px">Ce lien n'est pas ou plus valide. Utilisez le lien présent dans le dernier e-mail de quittance reçu, ou contactez votre propriétaire.</p>
    </div>
<?php }else{
    $adresse = trim($locataire->adresse . ", " . $locataire->cp . " " . $locataire->ville, " ,");
?>
    <header class="entete">
        <h1>Quittances de loyer</h1>
        <div>
            <div class="entete-nom"><?php echo esc_html($locataire->locataire); ?></div>
            <?php if($adresse !== ""){ ?>
            <div class="entete-adresse"><?php echo el_icone('<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"></path><circle cx="12" cy="10" r="2.5"></circle>', 16); ?><span><?php echo esc_html($adresse); ?></span></div>
            <?php } ?>
        </div>
    </header>

    <?php if($demande === "ok"){ ?>
        <p class="message ok" role="status">Votre demande a bien été envoyée au propriétaire.</p>
    <?php }elseif($demande === "erreur"){ ?>
        <p class="message erreur" role="alert">L'envoi de la demande a échoué. Merci de réessayer ou de contacter votre propriétaire.</p>
    <?php } ?>

    <section class="carte demande">
        <div class="demande-texte">
            <h2>Une quittance manque ?</h2>
            <p class="muted">Demandez-la, vous la recevrez ici et par e-mail.</p>
        </div>
        <button type="button" class="btn" onclick="document.getElementById('dialogDemande').showModal()"><?php echo el_icone('<path d="M12 5v14M5 12h14"></path>'); ?>Demander une quittance</button>
    </section>

    <dialog id="dialogDemande" aria-labelledby="titreDemande">
        <form method="post" action="?acces=<?php echo esc_attr(urlencode($token)); ?>">
            <h2 id="titreDemande">Demander une quittance au propriétaire</h2>
            <select name="mois_demande" aria-label="Mois de la quittance">
            <?php
            // Du mois prochain jusqu'à 24 mois en arrière, présélectionné sur le mois en cours
            $courant = new DateTime('first day of this month');
            $d = (clone $courant)->modify('+1 month');
            for($i = 0; $i < 26; $i++){
                $valeur = $d->format('Y-m');
                $libelle = ucfirst($mois_fr[(int)$d->format('n')]) . " " . $d->format('Y');
                $selected = ($valeur === $courant->format('Y-m')) ? ' selected' : '';
                echo '<option value="' . esc_attr($valeur) . '"' . $selected . '>' . esc_html($libelle) . '</option>';
                $d->modify('-1 month');
            }
            ?>
            </select>
            <div class="boutons">
                <button type="button" class="btn" onclick="this.closest('dialog').close()">Annuler</button>
                <button type="submit" class="btn btn-plein">Envoyer la demande</button>
            </div>
        </form>
    </dialog>

    <?php if(!$derniere){ ?>
        <p class="carte vide muted">Aucune quittance disponible pour le moment.</p>
    <?php }else{ ?>
    <section class="carte derniere">
        <div class="derniere-info">
            <span class="pastille" aria-hidden="true"><?php echo el_icone('<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"></path><path d="M14 3v5h5M9 13h6M9 17h6"></path>', 20); ?></span>
            <div class="derniere-textes">
                <span class="derniere-label muted">Dernière quittance</span>
                <span class="derniere-mois"><?php echo esc_html($derniere['titre']); ?></span>
                <span class="derniere-detail muted"><?php echo esc_html($derniere['montant'] . " · " . lcfirst($derniere['periode'])); ?></span>
            </div>
        </div>
        <div class="derniere-actions">
            <a class="btn" href="<?php echo esc_url($derniere['voir']); ?>" target="_blank" rel="noopener"><?php echo el_icone($ico_voir); ?>Voir</a>
            <a class="btn btn-plein" href="<?php echo esc_url($derniere['pdf']); ?>"><?php echo el_icone($ico_pdf, 20); ?><span class="long">Télécharger le PDF</span><span class="court">PDF</span></a>
        </div>
    </section>

    <?php foreach($annees as $annee => $quittances){
        $nb = count($quittances);
    ?>
    <section class="annee" aria-labelledby="annee-<?php echo esc_attr($annee); ?>">
        <h2 id="annee-<?php echo esc_attr($annee); ?>"><?php echo esc_html($annee); ?> <span><?php echo $nb . ($nb > 1 ? " quittances" : " quittance"); ?></span></h2>

        <ul class="liste">
        <?php foreach($quittances as $q){ ?>
            <li>
                <div class="liste-textes">
                    <span class="liste-mois"><?php echo esc_html($q['titre']); ?></span>
                    <span class="liste-periode muted"><?php echo esc_html($q['periode_courte']); ?></span>
                </div>
                <span class="liste-montant"><?php echo esc_html($q['montant']); ?></span>
                <a class="ico" href="<?php echo esc_url($q['voir']); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr("Voir la quittance " . $q['de_mois']); ?>"><?php echo el_icone($ico_voir); ?></a>
                <a class="ico ico-pdf" href="<?php echo esc_url($q['pdf']); ?>" aria-label="<?php echo esc_attr("Télécharger la quittance " . $q['de_mois']); ?>"><?php echo el_icone($ico_pdf); ?></a>
            </li>
        <?php } ?>
        </ul>

        <table class="tableau">
            <thead><tr>
                <th scope="col" style="width:46%">Période</th>
                <th scope="col" style="width:20%">Montant</th>
                <th scope="col" class="col-actions" style="width:34%">Quittance</th>
            </tr></thead>
            <tbody>
            <?php foreach($quittances as $q){ ?>
                <tr>
                    <th scope="row"><div class="tableau-periode"><span><?php echo esc_html($q['titre']); ?></span><span><?php echo esc_html($q['periode']); ?></span></div></th>
                    <td class="montant"><?php echo esc_html($q['montant']); ?></td>
                    <td class="actions"><div>
                        <a class="btn" href="<?php echo esc_url($q['voir']); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr("Voir la quittance " . $q['de_mois']); ?>"><?php echo el_icone($ico_voir); ?>Voir</a>
                        <a class="btn btn-doux" href="<?php echo esc_url($q['pdf']); ?>" aria-label="<?php echo esc_attr("Télécharger la quittance " . $q['de_mois']); ?>"><?php echo el_icone($ico_pdf); ?>PDF</a>
                    </div></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </section>
    <?php } ?>
    <?php } ?>
<?php } ?>
</main>
</body>
</html>
