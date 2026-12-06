<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Suivi des demandes d'actes</title>
    <style>
        :root { --fond:#f6f7f9; --carte:#fff; --texte:#1c2330; --doux:#667085; --bord:#e3e6ec; --accent:#1d4ed8; --ok:#067647; --ko:#b42318; }
        * { box-sizing: border-box; }
        body { margin:0; font:16px/1.5 system-ui,sans-serif; background:var(--fond); color:var(--texte); }
        main { max-width:900px; margin:0 auto; padding:24px 16px 48px; }
        h1 { font-size:1.4rem; margin:0 0 4px; }
        h2 { font-size:1.05rem; margin:0 0 10px; }
        p.sous { color:var(--doux); margin:0 0 20px; }
        section { background:var(--carte); border:1px solid var(--bord); border-radius:10px; padding:16px; margin-bottom:16px; }
        form.ligne { display:flex; gap:8px; flex-wrap:wrap; align-items:flex-end; }
        label { display:flex; flex-direction:column; gap:2px; font-size:.85rem; color:var(--doux); flex:1 1 160px; }
        input, select, textarea, button { font:inherit; padding:8px 10px; border:1px solid var(--bord); border-radius:8px; color:var(--texte); background:#fff; }
        button { background:var(--accent); color:#fff; border-color:var(--accent); cursor:pointer; }
        button.secondaire { background:#fff; color:var(--texte); border-color:var(--bord); }
        button.danger { background:#fff; color:var(--ko); border-color:var(--ko); }
        button:disabled { opacity:.5; cursor:default; }
        .stats { display:flex; gap:8px; flex-wrap:wrap; margin:12px 0; }
        .pastille { background:var(--fond); border:1px solid var(--bord); border-radius:999px; padding:2px 12px; font-size:.9rem; }
        table { width:100%; border-collapse:collapse; }
        th, td { text-align:left; padding:10px 8px; border-bottom:1px solid var(--bord); font-size:.95rem; vertical-align:top; }
        th { color:var(--doux); font-weight:600; }
        tr:last-child td { border-bottom:0; }
        .statut { font-weight:600; }
        .deposee{color:#475467} .en_cours{color:#b54708} .validee{color:var(--ok)} .rejetee{color:var(--ko)}
        .actions { display:flex; gap:6px; flex-wrap:wrap; }
        .actions button { padding:4px 10px; font-size:.85rem; }
        .msg { margin:10px 0 0; min-height:1.4em; color:var(--doux); }
        .msg.erreur { color:var(--ko); }
        .msg.succes { color:var(--ok); }
        .pages { display:flex; gap:8px; align-items:center; margin-top:12px; color:var(--doux); }
        dialog { border:1px solid var(--bord); border-radius:10px; padding:16px; width:min(420px, 92vw); }
        dialog::backdrop { background:rgba(16,24,40,.4); }
        dialog textarea { width:100%; min-height:80px; }
        dialog .actions { justify-content:flex-end; margin-top:12px; }
        @media (max-width:640px){ th:nth-child(1), td:nth-child(1) { display:none; } }
    </style>
</head>
<body>
<main>
    <h1>Suivi des demandes d'actes</h1>
    <p class="sous">Déposez une demande, consultez celles d'un usager et faites avancer leur traitement.</p>

    <section aria-labelledby="t-depot">
        <h2 id="t-depot">1. Déposer une demande</h2>
        <form id="depot" class="ligne" novalidate>
            <label>NPI (10 chiffres)
                <input id="d-npi" inputmode="numeric" maxlength="10" placeholder="1234567890" required>
            </label>
            <label>Type d'acte
                <select id="d-type" required>
                    <option value="acte_de_naissance">Acte de naissance</option>
                    <option value="casier_judiciaire">Casier judiciaire</option>
                    <option value="certificat_de_residence">Certificat de résidence</option>
                </select>
            </label>
            <label>Nombre de copies
                <input id="d-copies" type="number" min="1" max="5" value="1" required>
            </label>
            <button type="submit">Déposer</button>
        </form>
        <p id="msg-depot" class="msg" role="status"></p>
    </section>

    <section aria-labelledby="t-liste">
        <h2 id="t-liste">2. Demandes d'un usager</h2>
        <form id="recherche" class="ligne" novalidate>
            <label>NPI
                <input id="npi" inputmode="numeric" maxlength="10" placeholder="1234567890" required>
            </label>
            <label>Statut
                <select id="statut">
                    <option value="">Tous les statuts</option>
                    <option value="deposee">Déposée</option>
                    <option value="en_cours">En cours</option>
                    <option value="validee">Validée</option>
                    <option value="rejetee">Rejetée</option>
                </select>
            </label>
            <button type="submit">Afficher</button>
        </form>
        <p id="msg-liste" class="msg" role="status"></p>
        <div class="stats" id="stats"></div>
        <div id="resultat"></div>
    </section>
</main>

<dialog id="dlg-rejet">
    <form method="dialog" id="form-rejet">
        <h2>Rejeter la demande <span id="rejet-id"></span></h2>
        <label style="flex:none">Motif du rejet (obligatoire)
            <textarea id="rejet-motif" maxlength="1000"></textarea>
        </label>
        <p id="msg-rejet" class="msg erreur" role="alert"></p>
        <div class="actions">
            <button type="button" class="secondaire" id="rejet-annuler">Annuler</button>
            <button type="submit" class="danger">Confirmer le rejet</button>
        </div>
    </form>
</dialog>

<script>
const LIBELLES = { deposee:'Déposée', en_cours:'En cours', validee:'Validée', rejetee:'Rejetée' };
const TYPES = { acte_de_naissance:'Acte de naissance', casier_judiciaire:'Casier judiciaire', certificat_de_residence:'Certificat de résidence' };
const $ = (id) => document.getElementById(id);
const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

async function appel(url, methode = 'GET', corps = null) {
    const rep = await fetch(url, {
        method: methode,
        headers: { Accept: 'application/json', ...(corps && { 'Content-Type': 'application/json' }) },
        body: corps ? JSON.stringify(corps) : undefined,
    });
    const json = await rep.json().catch(() => ({}));
    if (!rep.ok) {
        const detail = json.errors ? Object.values(json.errors).flat().join(' ') : json.message;
        throw new Error(detail || 'Erreur inattendue.');
    }
    return json;
}

function message(id, texte, type = '') {
    $(id).textContent = texte;
    $(id).className = 'msg ' + type;
}

function boutons(d) {
    if (d.statut === 'deposee') {
        return `<button data-id="${d.id}" data-statut="en_cours">Prendre en charge</button>`;
    }
    if (d.statut === 'en_cours') {
        return `<button data-id="${d.id}" data-statut="validee">Valider</button>` +
               `<button class="danger" data-id="${d.id}" data-rejeter>Rejeter</button>`;
    }
    return '<span style="color:var(--doux)">Traitement terminé</span>';
}

async function charger(page = 1) {
    const npi = $('npi').value.trim();
    const statut = $('statut').value;
    message('msg-liste', 'Chargement…');
    $('resultat').innerHTML = '';
    $('stats').innerHTML = '';

    try {
        const query = new URLSearchParams({ page, ...(statut && { statut }) });
        const [liste, stats] = await Promise.all([
            appel(`/api/usagers/${encodeURIComponent(npi)}/demandes?${query}`),
            appel(`/api/demandes/statistiques?npi=${encodeURIComponent(npi)}`),
        ]);

        $('stats').innerHTML = Object.entries(stats.par_statut)
            .map(([s, n]) => `<span class="pastille">${LIBELLES[s]} : <strong>${n}</strong></span>`).join('');

        if (!liste.data.length) { message('msg-liste', 'Aucune demande trouvée.'); return; }
        message('msg-liste', `${liste.meta.total} demande(s) correspondante(s).`);

        $('resultat').innerHTML = `<table><thead><tr><th>N°</th><th>Type d'acte</th><th>Copies</th><th>Statut</th><th>Déposée le</th><th>Action</th></tr></thead><tbody>` +
            liste.data.map((d) => `<tr><td>${d.id}</td><td>${esc(TYPES[d.type_acte])}</td><td>${d.nombre_copies}</td>` +
                `<td><span class="statut ${d.statut}">${LIBELLES[d.statut]}</span>${d.motif_rejet ? `<br><small>Motif : ${esc(d.motif_rejet)}</small>` : ''}</td>` +
                `<td>${new Date(d.created_at).toLocaleString('fr-FR')}</td>` +
                `<td><div class="actions">${boutons(d)}</div></td></tr>`).join('') +
            `</tbody></table>` +
            `<div class="pages"><button class="secondaire" id="prec" ${liste.meta.current_page <= 1 ? 'disabled' : ''}>Précédent</button>` +
            `<span>Page ${liste.meta.current_page} / ${liste.meta.last_page}</span>` +
            `<button class="secondaire" id="suiv" ${liste.meta.current_page >= liste.meta.last_page ? 'disabled' : ''}>Suivant</button></div>`;

        $('prec').onclick = () => charger(liste.meta.current_page - 1);
        $('suiv').onclick = () => charger(liste.meta.current_page + 1);
    } catch (e) {
        message('msg-liste', e.message, 'erreur');
    }
}

async function changerStatut(id, corps) {
    try {
        await appel(`/api/demandes/${id}/statut`, 'PATCH', corps);
        await charger(1);
        message('msg-liste', `Demande n°${id} : statut mis à jour.`, 'succes');
        return true;
    } catch (e) {
        message('msg-liste', e.message, 'erreur');
        return false;
    }
}

$('depot').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    message('msg-depot', 'Envoi…');
    try {
        const rep = await appel('/api/demandes', 'POST', {
            npi: $('d-npi').value.trim(),
            type_acte: $('d-type').value,
            nombre_copies: $('d-copies').value === '' ? null : Number($('d-copies').value),
        });
        message('msg-depot', `Demande n°${rep.demande.id} déposée (statut : ${LIBELLES[rep.demande.statut]}).`, 'succes');
        $('npi').value = rep.demande.npi;
        $('statut').value = '';
        await charger(1);
    } catch (e) {
        message('msg-depot', e.message, 'erreur');
    }
});

$('recherche').addEventListener('submit', (ev) => { ev.preventDefault(); charger(1); });

let demandeARejeter = null;
$('resultat').addEventListener('click', (ev) => {
    const b = ev.target.closest('button[data-id]');
    if (!b) return;
    if (b.hasAttribute('data-rejeter')) {
        demandeARejeter = b.dataset.id;
        $('rejet-id').textContent = 'n°' + demandeARejeter;
        $('rejet-motif').value = '';
        message('msg-rejet', '', 'erreur');
        $('dlg-rejet').showModal();
        $('rejet-motif').focus();
    } else {
        changerStatut(b.dataset.id, { statut: b.dataset.statut });
    }
});

$('rejet-annuler').addEventListener('click', () => $('dlg-rejet').close());
$('form-rejet').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const motif = $('rejet-motif').value.trim();
    if (!motif) { message('msg-rejet', 'Un rejet doit toujours être motivé.', 'erreur'); return; }
    await changerStatut(demandeARejeter, { statut: 'rejetee', motif_rejet: motif });
    $('dlg-rejet').close();
});
</script>
</body>
</html>
