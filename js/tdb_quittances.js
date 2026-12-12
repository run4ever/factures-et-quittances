function masquer_photo() {
  jQuery("#form_profile_picture").show();
  jQuery("#old-photo").hide();
}

// Utilisée par le tableau de bord (dashboard.php)
function showEditionRow(id, sens) {
  if (sens) {
    jQuery("#edition_" + id).show();
    jQuery("#croix_" + id).show();
    jQuery("#crayon_" + id).hide();
  } else {
    jQuery("#edition_" + id).hide();
    jQuery("#croix_" + id).hide();
    jQuery("#crayon_" + id).show();
  }
}

function showInfos(sens) {
  // Ordinateur : le bloc s'ouvre et se ferme avec le bouton "Infos propriétaire"
  jQuery("#bloc_proprio").toggleClass("qt-proprio-ouvert", sens);
  jQuery("#btn_infos_proprio").attr("aria-expanded", sens ? "true" : "false");
  if (sens) {
    jQuery("#phrase_pour_afficher").hide();
    jQuery("#masquer_infos").show();
    jQuery("#infos_proprio").show();
    jQuery("#editer_infos").show();
  } else {
    jQuery("#phrase_pour_afficher").show();
    jQuery("#masquer_infos").hide();
    jQuery("#infos_proprio").hide();
    jQuery("#editer_infos").hide();
    jQuery(".editable").attr("disabled", true);
    jQuery("#edit_proprio_annuler").hide();
    jQuery("#edit_save").hide();
    jQuery("#edit_proprio").show();
  }
}

(function ($) {
  jQuery(document).ready(function () {
    jQuery("#edit_photo_annuler").click(function () {
      jQuery("#form_profile_picture").hide();
      jQuery("#old-photo").show();
    });

    jQuery("#select_locataire").change(function () {
      console.log(jQuery(this).val());
      let id = jQuery(this).val();
      jQuery("#loyer_nu").val(jQuery("#loyer_" + id).val());
      jQuery("#charges").val(jQuery("#charges_" + id).val());
    });

    jQuery("#date_from").change(function () {
      jQuery("#date_to").val(jQuery("#date_from").val());
    });

    jQuery("#edit_proprio").click(function () {
      jQuery(".editable").attr("disabled", false);
      jQuery("#edit_proprio").hide();
      jQuery("#edit_proprio_annuler").show();
      jQuery("#edit_save").show();
    });

    jQuery("#edit_proprio_annuler").click(function () {
      jQuery(".editable").attr("disabled", true);
      jQuery("#edit_proprio").show();
      jQuery("#edit_proprio_annuler").hide();
      jQuery("#edit_save").hide();
    });
  });
})($);

// Bouton "Loyer reçu" : confirmation adaptée selon que la quittance est envoyée ou non
function basculerInfosProprio() {
  showInfos(!jQuery("#bloc_proprio").hasClass("qt-proprio-ouvert"));
}

function confirmerLoyerRecu(form) {
  // form.elements : la case "envoi" est lue même si elle n'est pas dans le balisage du formulaire
  let envoi = form.elements.namedItem("envoi");
  let avecEnvoi = !!(envoi && envoi.checked && !envoi.disabled);
  let message = "Enregistrer le loyer de " + form.dataset.mois + " (" + form.dataset.montant + " €) pour " + form.dataset.locataire;
  message += avecEnvoi ? " et envoyer la quittance à " + form.dataset.email + " ?" : ", sans envoyer de quittance ?";
  if (!confirm(message)) {
    return false;
  }
  form.querySelector("button[type=submit]").disabled = true;
  return true;
}

// Mémorise, par locataire, le choix "avec envoi de mail" dans ce navigateur
jQuery(document).ready(function () {
  jQuery(".envoi-quittance").each(function () {
    let cle = "qtnc_envoi_" + this.dataset.locataire;
    try {
      let memo = localStorage.getItem(cle);
      if (memo !== null && !this.disabled) {
        this.checked = memo === "1";
      }
    } catch (e) {}
    jQuery(this).change(function () {
      try {
        localStorage.setItem(cle, this.checked ? "1" : "0");
      } catch (e) {}
    });
  });
});

// Formulaire "Ajouter un loyer perçu", mobile et ordinateur (balisage dans qtnc_formulaire_ajout_mobile)
jQuery(document).ready(function () {
  document.querySelectorAll(".la-form").forEach(function (form) {
    const MOIS = ["Janvier", "Février", "Mars", "Avril", "Mai", "Juin", "Juillet", "Août", "Septembre", "Octobre", "Novembre", "Décembre"];
    const from = form.querySelector(".la-from");
    const to = form.querySelector(".la-to");
    const loyer = form.querySelector(".la-loyer");
    const charges = form.querySelector(".la-charges");
    const envoi = form.querySelector(".la-envoi-case");

    function pad(n) {
      return (n < 10 ? "0" : "") + n;
    }
    function num(v) {
      const n = parseFloat(String(v).replace(",", ".").replace(/\s/g, ""));
      return isNaN(n) ? 0 : n;
    }
    function eur(n) {
      const parts = (Math.round(n * 100) / 100).toFixed(n % 1 ? 2 : 0).split(".");
      return parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, " ") + (parts[1] ? "," + parts[1] : "") + " €";
    }
    function locataire() {
      return form.querySelector("input[name=locataire]:checked");
    }

    // Mois affiché = mois de la date de début ; les flèches recalent les deux dates sur un mois entier
    function majMois() {
      const d = from.value ? new Date(from.value + "T00:00:00") : new Date();
      form.querySelector(".la-mois-label").textContent = MOIS[d.getMonth()] + " " + d.getFullYear();
    }
    function decaler(sens) {
      const base = from.value ? new Date(from.value + "T00:00:00") : new Date();
      const d = new Date(base.getFullYear(), base.getMonth() + sens, 1);
      const dernier = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate();
      from.value = d.getFullYear() + "-" + pad(d.getMonth() + 1) + "-01";
      to.value = d.getFullYear() + "-" + pad(d.getMonth() + 1) + "-" + pad(dernier);
      majMois();
    }
    form.querySelector(".la-mois-prec").addEventListener("click", function () {
      decaler(-1);
    });
    form.querySelector(".la-mois-suiv").addEventListener("click", function () {
      decaler(1);
    });
    from.addEventListener("change", majMois);

    // Total, écart avec le loyer habituel et libellé du bouton
    function majTotal() {
      const total = num(loyer.value) + num(charges.value);
      const saisi = loyer.value !== "" || charges.value !== "";
      const l = locataire();
      const du = l ? num(l.dataset.loyer) + num(l.dataset.charges) : 0;
      const ecart = du - total;
      const p = form.querySelector(".la-ecart");
      form.querySelector(".la-total-montant").textContent = eur(total);
      p.hidden = !(l && saisi && Math.abs(ecart) >= 0.01);
      p.textContent = ecart > 0 ? "Paiement partiel : il manque " + eur(ecart) + " sur " + eur(du) + " charges comprises." : "Montant supérieur de " + eur(-ecart) + " au loyer habituel (" + eur(du) + ").";
      form.querySelector(".la-valider-texte").textContent = saisi ? "Enregistrer " + eur(total) : "Enregistrer le loyer";
    }
    loyer.addEventListener("input", majTotal);
    charges.addEventListener("input", majTotal);

    // Choix du locataire : pré-remplit les montants habituels ; pas d'envoi possible sans e-mail
    function choisir() {
      const l = locataire();
      if (!l) return;
      loyer.value = l.dataset.loyer;
      charges.value = l.dataset.charges;
      envoi.disabled = !l.dataset.email;
      if (envoi.disabled) envoi.checked = false;
      majTotal();
    }
    form.querySelectorAll("input[name=locataire]").forEach(function (r) {
      r.addEventListener("change", choisir);
    });
    choisir();

    form.addEventListener("submit", function () {
      form.querySelector(".la-valider").disabled = true;
    });
  });
});

// Ordinateur : boutons qui déplient une zone (modification d'une quittance, quittances d'un ancien locataire)
document.addEventListener("click", function (e) {
  const bouton = e.target.closest("[data-bascule]");
  if (!bouton) return;
  const cible = document.getElementById(bouton.getAttribute("aria-controls"));
  if (!cible) return;
  const ouvert = bouton.getAttribute("aria-expanded") === "true";
  bouton.setAttribute("aria-expanded", ouvert ? "false" : "true");
  cible.hidden = ouvert;
});
