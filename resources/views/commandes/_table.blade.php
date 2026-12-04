<div class="table-responsive">
  <table class="table table-sm mb-0 commande-liste-table">
    <thead>
      <tr>
        <th>Date commande</th>
        <th>Référence</th>
        <th>Articles</th>
        <th>Catégories</th>
        <th>Commune</th>
        <th>Montant</th>
        <th>Coût livraison</th>
        <th>Client</th>
        <th>Téléphone</th>
        <th>Statut</th>
        <th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($commandes as $commande)
        <tr>
          <td>{{ $commande->date_commande?->format('d/m/Y') ?? $commande->created_at?->format('d/m/Y') }}</td>
          <td class="fw-medium">
            <button
              type="button"
              class="btn btn-link p-0 text-heading fw-medium text-decoration-none"
              data-bs-toggle="collapse"
              data-bs-target="#lignesCommande{{ $section ?? 'all' }}_{{ $commande->id }}"
              aria-expanded="false">
              {{ $commande->reference }}
            </button>
          </td>
          <td>
            <span class="badge bg-label-secondary">{{ $commande->lignes_count ?? $commande->lignes->count() }}</span>
            <span class="text-muted ms-1">{{ $commande->resumeParfums() }}</span>
          </td>
          <td>
            @if ($commande->isMixte())
              <span class="badge bg-label-secondary">Mixte</span>
            @endif
            @if ($commande->hasLignesCocktail())
              <span class="badge bg-label-warning">Cocktail</span>
            @endif
            @if ($commande->hasLignesAlcool())
              <span class="badge bg-label-success">Alcool</span>
            @endif
            @foreach ($commande->categoriesPresentes() as $cat)
              @continue($cat === 'cocktail' || $cat === 'alcool')
              <span class="badge {{ $cat === 'en_gros' ? 'bg-label-info' : 'bg-label-primary' }}">
                {{ $cat === 'en_gros' ? 'En gros' : 'Détail' }}
              </span>
            @endforeach
          </td>
          <td>{{ $commande->commune?->nom ?? '—' }}</td>
          <td class="fw-semibold text-primary text-nowrap">{{ $fmt($commande->montantArticles()) }} FCFA</td>
          <td class="fw-semibold text-nowrap">{{ $fmt($commande->frais_livraison) }} FCFA</td>
          <td>{{ $commande->client_nom ?: '—' }}</td>
          <td>{{ $commande->client_telephone }}</td>
          <td>
            <form method="POST" action="{{ route('commandes.statut', $commande) }}" class="m-0">
              @csrf
              @method('PATCH')
              <input type="hidden" name="section" value="{{ $section ?? 'en_gros' }}" />
              <select
                name="statut"
                class="form-select form-select-sm border-0 {{ $commande->statutBadgeClass() }}"
                onchange="this.form.submit()"
                title="Changer le statut">
                <option value="en_attente" @selected($commande->statut === 'en_attente')>En attente</option>
                <option value="confirmee" @selected($commande->statut === 'confirmee')>Confirmée</option>
                <option value="livree" @selected($commande->statut === 'livree')>Livrée</option>
                <option value="annulee" @selected($commande->statut === 'annulee')>Annulée</option>
              </select>
            </form>
          </td>
          <td class="text-end text-nowrap">
            @if ($commande->estEnvoyeeVersOvl())
              <span class="badge bg-label-success me-1" title="Envoyée vers OVL{{ $commande->ovl_commande_id ? ' #'.$commande->ovl_commande_id : '' }}">
                <i class="bx bx-check"></i> OVL
              </span>
            @else
              <form method="POST" action="{{ route('commandes.envoyer-ovl', $commande) }}" class="d-inline">
                @csrf
                <input type="hidden" name="section" value="{{ $section ?? 'en_gros' }}" />
                <button
                  type="submit"
                  class="btn btn-sm btn-outline-success"
                  title="Envoyer vers OVL pour livraison"
                  onclick="return confirm('Envoyer cette commande vers OVL pour livraison ?');">
                  <i class="bx bx-send"></i>
                </button>
              </form>
            @endif
            <button
              type="button"
              class="btn btn-sm btn-outline-primary"
              title="Modifier"
              data-bs-toggle="modal"
              data-bs-target="#modalEditCommande{{ $commande->id }}">
              <i class="bx bx-edit"></i>
            </button>
          </td>
        </tr>
        <tr class="collapse" id="lignesCommande{{ $section ?? 'all' }}_{{ $commande->id }}">
          <td colspan="11" class="bg-label-secondary bg-opacity-10 py-2">
            <table class="table table-sm w-auto mb-2 commande-lignes-table">
              <thead>
                <tr>
                  <th>Parfum</th>
                  <th>Contenance</th>
                  <th>Catégorie</th>
                  <th>Qté</th>
                  <th>Volume</th>
                  <th>Prix unitaire</th>
                  <th>Montant</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($commande->lignes as $ligne)
                  <tr>
                    <td>
                      @if ($ligne->isAlcool())
                        Alcool éthylique
                      @else
                        {{ $ligne->produit?->nom ?? '—' }}
                      @endif
                      @if ($ligne->isCocktail())
                        @if ($ligne->cocktail?->nom)
                          <div class="small fw-medium">{{ $ligne->cocktail->nom }}</div>
                        @endif
                        <div class="small text-muted">{{ rtrim(rtrim(number_format((float) $ligne->quantite_ml, 2, ',', ' '), '0'), ',') }} ml dans le mélange</div>
                      @endif
                    </td>
                    <td>
                      @if ($ligne->isAlcool())
                        {{ $ligne->alcoolFormat?->quantiteLabel() ?? '—' }}
                      @else
                        {{ $ligne->flacon ? $ligne->flacon->contenance_ml.' ml' : '—' }}
                      @endif
                    </td>
                    <td>
                      <span class="badge {{ $ligne->isAlcool() ? 'bg-label-success' : ($ligne->isCocktail() ? 'bg-label-warning' : ($ligne->isEnGros() ? 'bg-label-info' : 'bg-label-primary')) }}">
                        {{ $ligne->categorieLabel() }}
                      </span>
                    </td>
                    <td>{{ $ligne->quantite }}</td>
                    <td>
                      @if ($ligne->isAlcool())
                        —
                      @else
                        {{ rtrim(rtrim(number_format($ligne->volumeMl(), 2, ',', ' '), '0'), ',') }} ml
                      @endif
                    </td>
                    <td class="text-nowrap">{{ $fmt($ligne->prix_unitaire) }} FCFA</td>
                    <td class="fw-semibold text-nowrap">{{ $fmt($ligne->montant()) }} FCFA</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
            <div class="commande-lignes-totaux">
              <div class="d-flex justify-content-between gap-3 mb-1">
                <span class="text-muted">Sous-total parfums</span>
                <span class="fw-semibold">{{ $fmt($commande->montantArticles()) }} FCFA</span>
              </div>
              <div class="d-flex justify-content-between gap-3 mb-1">
                <span class="text-muted">Coût livraison ({{ $commande->commune?->nom ?? '—' }})</span>
                <span class="fw-semibold">{{ $fmt($commande->frais_livraison) }} FCFA</span>
              </div>
              <div class="d-flex justify-content-between gap-3 pt-1 border-top">
                <span class="fw-semibold">Total</span>
                <span class="fw-bold text-primary">{{ $fmt($commande->montant()) }} FCFA</span>
              </div>
            </div>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="11" class="text-center py-5 text-muted">
            {{ $emptyMessage }}
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>
</div>
@once
<style>
  .commande-liste-table > :not(caption) > * > * {
    padding: .45rem .6rem;
  }
  .commande-lignes-table > :not(caption) > * > * {
    padding: .3rem .55rem;
    white-space: nowrap;
  }
  .commande-lignes-totaux {
    max-width: 260px;
  }
</style>
@endonce
