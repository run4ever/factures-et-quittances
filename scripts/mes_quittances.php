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
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Mes quittances de loyer</title>
<style>
    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f6f6f4; color: #222; margin: 0; padding: 16px; }
    main { max-width: 720px; margin: 0 auto; background: #fff; border-radius: 8px; padding: 24px; }
    h1 { font-size: 1.4rem; margin: 0 0 4px; }
    .adresse { color: #666; margin: 0 0 24px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: left; padding: 10px 6px; border-bottom: 1px solid #eee; }
    th { font-size: .85rem; color: #666; font-weight: 600; }
    td.montant { white-space: nowrap; }
    td.actions { text-align: right; white-space: nowrap; }
    a.bouton { display: inline-block; padding: 6px 10px; border-radius: 6px; text-decoration: none; font-size: .9rem; background: #198754; color: #fff; margin-left: 4px; }
    a.bouton.secondaire { background: #e9ecef; color: #222; }
    .vide { color: #666; }
    .entete { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
    button.bouton { border: 0; cursor: pointer; padding: 8px 12px; border-radius: 6px; font-size: .9rem; background: #198754; color: #fff; white-space: nowrap; font-family: inherit; }
    button.bouton.secondaire { background: #e9ecef; color: #222; }
    button.bouton.bleu { background: #0d6efd; }
    .message { padding: 10px 12px; border-radius: 6px; margin: 0 0 16px; }
    .message.ok { background: #d1e7dd; color: #0f5132; }
    .message.erreur { background: #f8d7da; color: #842029; }
    dialog { border: 0; border-radius: 8px; padding: 24px; max-width: 360px; width: calc(100% - 32px); box-shadow: 0 10px 30px rgba(0,0,0,.2); }
    dialog::backdrop { background: rgba(0,0,0,.4); }
    dialog h2 { font-size: 1.1rem; margin: 0 0 16px; }
    dialog select { width: 100%; padding: 8px; font-size: 1rem; border: 1px solid #ccc; border-radius: 6px; margin-bottom: 20px; }
    dialog .boutons { display: flex; justify-content: flex-end; gap: 8px; }
    @media (max-width: 520px) { .entete { flex-direction: column; } .entete > button.bouton { align-self: center; margin-bottom: 28px; } td.actions a.bouton { display: block; margin: 4px 0 0; text-align: center; } }
</style>
</head>
<body>
<main>
<?php if(!$locataire){ ?>
    <h1>Lien invalide</h1>
    <p>Ce lien n'est pas ou plus valide. Utilisez le lien présent dans le dernier e-mail de quittance reçu, ou contactez votre propriétaire.</p>
<?php }else{ ?>
    <div class="entete">
        <div>
            <h1>Quittances de loyer de <?php echo esc_html($locataire->locataire); ?></h1>
            <p class="adresse"><?php echo esc_html(trim($locataire->adresse . ", " . $locataire->cp . " " . $locataire->ville, " ,")); ?></p>
        </div>
        <button type="button" class="bouton bleu" onclick="document.getElementById('dialogDemande').showModal()">Demander une quittance</button>
    </div>

    <dialog id="dialogDemande">
        <form method="post" action="?acces=<?php echo esc_attr(urlencode($token)); ?>">
            <h2>Demander une quittance au propriétaire :</h2>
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
                <button type="button" class="bouton secondaire" onclick="this.closest('dialog').close()">Annuler</button>
                <button type="submit" class="bouton">Confirmer</button>
            </div>
        </form>
    </dialog>
    <?php if($demande === "ok"){ ?>
        <p class="message ok">Votre demande a bien été envoyée au propriétaire.</p>
    <?php }elseif($demande === "erreur"){ ?>
        <p class="message erreur">L'envoi de la demande a échoué. Merci de réessayer ou de contacter votre propriétaire.</p>
    <?php } ?>
    <?php if(count($loyers) == 0){ ?>
        <p class="vide">Aucune quittance disponible pour le moment.</p>
    <?php }else{ ?>
    <table>
        <thead><tr><th>Période</th><th>Montant</th><th></th></tr></thead>
        <tbody>
        <?php foreach($loyers as $loyer){
            $lien = $url_pdf . "?locataire=" . urlencode($locataire->uuid) . "&loyer=" . urlencode($loyer->uuid) . "&acces=" . urlencode($token);
            $periode = "Du " . date('d/m/Y', strtotime($loyer->period_from)) . " au " . date('d/m/Y', strtotime($loyer->period_to));
            $total = $loyer->loyer_nu + $loyer->charges;
        ?>
            <tr>
                <td><?php echo esc_html($periode); ?></td>
                <td class="montant"><?php echo esc_html($total); ?> €</td>
                <td class="actions">
                    <a class="bouton secondaire" href="<?php echo esc_url($lien . "&way=1"); ?>" target="_blank" rel="noopener">Voir</a>
                    <a class="bouton" href="<?php echo esc_url($lien . "&way=2"); ?>">Télécharger</a>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    <?php } ?>
<?php } ?>
</main>
</body>
</html>
