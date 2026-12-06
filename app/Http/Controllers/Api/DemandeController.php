<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatutDemande;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangerStatutRequest;
use App\Http\Requests\ListerDemandesRequest;
use App\Http\Requests\StoreDemandeRequest;
use App\Http\Resources\DemandeResource;
use App\Models\Demande;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DemandeController extends Controller
{
    private const PAR_PAGE = 20;

    /** Déposer une demande : elle reçoit un identifiant et le statut « deposee ». */
    public function store(StoreDemandeRequest $request): JsonResponse
    {
        $demande = Demande::create($request->validated() + ['statut' => StatutDemande::Deposee]);

        return response()->json([
            'message' => 'Demande enregistrée avec succès.',
            'demande' => new DemandeResource($demande),
        ], 201);
    }

    public function show(Demande $demande): DemandeResource
    {
        return new DemandeResource($demande);
    }

    /** Demandes d'un usager, de la plus récente à la plus ancienne, filtre facultatif par statut. */
    public function indexParUsager(ListerDemandesRequest $request, string $npi)
    {
        $demandes = Demande::query()
            ->where('npi', $npi)
            ->when($request->validated('statut'), fn ($q, $statut) => $q->where('statut', $statut))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PAR_PAGE)
            ->withQueryString();

        return DemandeResource::collection($demandes);
    }

    /** Faire avancer le traitement : deposee -> en_cours -> validee | rejetee. */
    public function changerStatut(ChangerStatutRequest $request, Demande $demande): JsonResponse
    {
        $cible = StatutDemande::from($request->validated('statut'));

        return DB::transaction(function () use ($request, $demande, $cible) {
            // Verrou pour éviter deux changements simultanés sur la même demande.
            $demande = Demande::whereKey($demande->id)->lockForUpdate()->firstOrFail();

            if (! $demande->statut->peutPasserA($cible)) {
                return response()->json([
                    'message' => $this->messageTransitionInterdite($demande->statut, $cible),
                ], 409);
            }

            $demande->update([
                'statut' => $cible,
                'motif_rejet' => $cible === StatutDemande::Rejetee ? $request->validated('motif_rejet') : null,
            ]);

            return response()->json([
                'message' => 'Statut mis à jour.',
                'demande' => new DemandeResource($demande),
            ]);
        });
    }

    /** Nombre de demandes par statut (tous les statuts sont présents, même à 0). */
    public function statistiques(Request $request): JsonResponse
    {
        $request->validate(['npi' => ['nullable', 'string', 'digits:10']], [
            'npi.digits' => 'Le NPI doit comporter exactement 10 chiffres.',
        ]);

        $comptes = Demande::query()
            ->when($request->query('npi'), fn ($q, $npi) => $q->where('npi', $npi))
            ->select('statut', DB::raw('count(*) as total'))
            ->groupBy('statut')
            ->pluck('total', 'statut');

        $parStatut = [];
        foreach (StatutDemande::cases() as $statut) {
            $parStatut[$statut->value] = (int) ($comptes[$statut->value] ?? 0);
        }

        return response()->json([
            'total' => array_sum($parStatut),
            'par_statut' => $parStatut,
        ]);
    }

    private function messageTransitionInterdite(StatutDemande $actuel, StatutDemande $cible): string
    {
        if ($actuel->estFinal()) {
            return "La demande est déjà {$this->libelle($actuel)} : son statut ne peut plus changer.";
        }

        $autorises = implode(' ou ', array_map(fn ($s) => $s->value, $actuel->transitionsPossibles()));

        return "Passage de « {$actuel->value} » à « {$cible->value} » interdit. Depuis « {$actuel->value} », seul le statut suivant est possible : {$autorises}.";
    }

    private function libelle(StatutDemande $statut): string
    {
        return match ($statut) {
            StatutDemande::Validee => 'validée',
            StatutDemande::Rejetee => 'rejetée',
            default => $statut->value,
        };
    }
}
