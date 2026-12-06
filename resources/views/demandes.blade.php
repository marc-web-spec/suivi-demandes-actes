<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Suivi des demandes d'actes</title>
    <style>
        :root { --fond:#f6f7f9; --carte:#fff; --texte:#1c2330; --doux:#667085; --bord:#e3e6ec; --accent:#1d4ed8; }
        * { box-sizing: border-box; }
        body { margin:0; font:16px/1.5 system-ui,sans-serif; background:var(--fond); color:var(--texte); }
        main { max-width:860px; margin:0 auto; padding:24px 16px 48px; }
        h1 { font-size:1.4rem; margin:0 0 4px; }
        p.sous { color:var(--doux); margin:0 0 20px; }
        form { display:flex; gap:8px; flex-wrap:wrap; background:var(--carte); border:1px solid var(--bord); border-radius:10px; padding:12px; }
        input, select, button { font:inherit; padding:8px 10px; border:1px solid var(--bord); border-radius:8px; }
        input { flex:1 1 180px; }
        button { background:var(--accent); color:#fff; border-color:var(--accent); cursor:pointer; }
        .stats { display:flex; gap:8px; flex-wrap:wrap; margin:16px 0; }
        .pastille { background:var(--carte); border:1px solid var(--bord); border-radius:999px; padding:4px 12px; font-size:.9rem; }
        table { width:100%; border-collapse:collapse; background:var(--carte); border:1px solid var(--bord); border-radius:10px; overflow:hidden; }
        th, td { text-align:left; padding:10px 12px; border-bottom:1px solid var(--bord); font-size:.95rem; }
        th { background:#fafbfc; color:var(--doux); font-weight:600; }
        tr:last-child td { border-bottom:0; }
        .statut { font-weight:600; }
        .deposee{color:#475467} .en_cours{color:#b54708} .validee{color:#067647} .rejetee{color:#b42318}
        #message { margin:16px 0; color:var(--doux); }
        #message.erreur { color:#b42318; }
        .pages { display:flex; gap:8px; align-items:center; margin-top:12px; color:var(--doux); }
        .pages button { background:var(--carte); color:var(--texte); }
        .pages button:disabled { opacity:.4; cursor:default; }
        @media (max-width:560px){ th:nth-child(1), td:nth-child(1) { display:none; } }
    </style>
</head>
<body>
<main>
    <h1>Suivi des demandes d'actes</h1>
    <p class="sous">Saisissez un NPI pour afficher les demandes de l'usager, de la plus récente à la plus ancienne.</p>

    <form id="recherche">
        <input id="npi" name="npi" inputmode="numeric" maxlength="10" placeholder="NPI (10 chiffres)" required aria-label="NPI">
        <select id="statut" aria-label="Filtrer par statut">
            <option value="">Tous les statuts</option>
            <option value="deposee">Déposée</option>
            <option value="en_cours">En cours</option>
            <option value="validee">Validée</option>
            <option value="rejetee">Rejetée</option>
        </select>
        <button type="submit">Afficher</button>
    </form>

    <div id="message" role="status"></div>
    <div class="stats" id="stats"></div>
    <div id="resultat"></div>
</main>

<script>
const LIBELLES = { deposee:'Déposée', en_cours:'En cours', validee:'Validée', rejetee:'Rejetée' };
const TYPES = { acte_de_naissance:'Acte de naissance', casier_judiciaire:'Casier judiciaire', certificat_de_residence:'Certificat de résidence' };
const $ = (id) => document.getElementById(id);
const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

async function appel(url) {
    const rep = await fetch(url, { headers: { Accept: 'application/json' } });
    const json = await rep.json();
    if (!rep.ok) {
        const detail = json.errors ? Object.values(json.errors).flat().join(' ') : json.message;
        throw new Error(detail || 'Erreur inattendue.');
    }
    return json;
}

function message(texte, erreur = false) {
    $('message').textContent = texte;
    $('message').className = erreur ? 'erreur' : '';
}

async function charger(page = 1) {
    const npi = $('npi').value.trim();
    const statut = $('statut').value;
    message('Chargement…');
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

        if (!liste.data.length) { message('Aucune demande trouvée.'); return; }
        message(`${liste.meta.total} demande(s) au total.`);

        $('resultat').innerHTML = `<table><thead><tr><th>N°</th><th>Type d'acte</th><th>Copies</th><th>Statut</th><th>Déposée le</th></tr></thead><tbody>` +
            liste.data.map((d) => `<tr><td>${d.id}</td><td>${esc(TYPES[d.type_acte])}</td><td>${d.nombre_copies}</td>` +
                `<td><span class="statut ${d.statut}">${LIBELLES[d.statut]}</span>${d.motif_rejet ? `<br><small>${esc(d.motif_rejet)}</small>` : ''}</td>` +
                `<td>${new Date(d.created_at).toLocaleString('fr-FR')}</td></tr>`).join('') +
            `</tbody></table>` +
            `<div class="pages"><button id="prec" ${liste.meta.current_page <= 1 ? 'disabled' : ''}>Précédent</button>` +
            `<span>Page ${liste.meta.current_page} / ${liste.meta.last_page}</span>` +
            `<button id="suiv" ${liste.meta.current_page >= liste.meta.last_page ? 'disabled' : ''}>Suivant</button></div>`;

        $('prec').onclick = () => charger(liste.meta.current_page - 1);
        $('suiv').onclick = () => charger(liste.meta.current_page + 1);
    } catch (e) {
        message(e.message, true);
    }
}

$('recherche').addEventListener('submit', (ev) => { ev.preventDefault(); charger(1); });
</script>
</body>
</html>
