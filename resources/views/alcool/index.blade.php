@extends('layout.main')

@section('title', 'Alcool éthylique')

@section('content')
@php
  $fmt = fn ($n, $dec = 2) => number_format((float) $n, $dec, ',', ' ');
@endphp
<div class="content-wrapper">
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h4 class="mb-1">Alcool éthylique</h4>
        <p class="mb-0 text-muted">Stock d’alcool par format</p>
      </div>
      @canWrite
      <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalSortieAlcool">
          <i class="bx bx-minus me-1"></i>Sortie
        </button>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalEntreeAlcool">
          <i class="bx bx-plus me-1"></i>Entrée
        </button>
      </div>
      @endcanWrite
    </div>

    @if (session('success'))
      <div class="alert alert-success alert-dismissible fade show">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    @endif

    @php
      $formatsAlerte = $stockParFormat->filter(fn ($format) => $format->isSousSeuilAlerte());
    @endphp
    @if ($formatsAlerte->isNotEmpty())
      <div class="alert alert-warning">
        <div class="d-flex align-items-start">
          <i class="bx bx-error-circle me-2 fs-4"></i>
          <div>
            Stock faible (≤ {{ \App\Models\AlcoolFormat::SEUIL_ALERTE_NOMBRE }} unités) :
            {{ $formatsAlerte->map(fn ($format) => $format->quantiteLabel().' : '.$format->stock)->implode(', ') }}.
            Pensez à réapprovisionner.
          </div>
        </div>
      </div>
    @endif

    <div class="row mb-4">
      @forelse ($stockParFormat as $formatStock)
        <div class="col-sm-6 col-md-4 col-xl-3 mb-3 mb-xl-0">
          <div class="card h-100">
            <div class="card-body">
              <small class="text-muted d-block mb-1">Format {{ $formatStock->quantiteLabel() }}</small>
              <h2 class="mb-0 fw-bold {{ $formatStock->isSousSeuilAlerte() ? 'text-warning' : 'text-primary' }}">
                {{ $formatStock->stock }}
              </h2>
            </div>
          </div>
        </div>
      @empty
        <div class="col-md-6 col-xl-4">
          <div class="card h-100">
            <div class="card-body">
              <small class="text-muted d-block mb-1">Stock actuel</small>
              <h2 class="mb-0 fw-bold text-primary">0</h2>
            </div>
          </div>
        </div>
      @endforelse
    </div>

    <form method="GET" action="{{ route('alcool.index') }}" class="card mb-4">
      <div class="card-body">
        <div class="row g-3 align-items-end">
          <div class="col-md-4">
            <label class="form-label">Type</label>
            <select name="type" class="form-select">
              <option value="">Tous</option>
              <option value="entree" @selected(request('type') === 'entree')>Entrées</option>
              <option value="sortie" @selected(request('type') === 'sortie')>Sorties</option>
            </select>
          </div>
          <div class="col-md-3">
            <button class="btn btn-outline-primary w-100" type="submit">Filtrer</button>
          </div>
        </div>
      </div>
    </form>

    <div class="card">
      <div class="table-responsive text-nowrap">
        <table class="table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Type</th>
              <th>Format</th>
              <th>Quantité</th>
              <th>Stock avant</th>
              <th>Stock après</th>
              <th>Utilisateur</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($mouvements as $mouvement)
              <tr>
                <td>{{ $mouvement->created_at?->format('d/m/Y H:i') }}</td>
                <td>
                  <span class="badge {{ $mouvement->isEntree() ? 'bg-label-success' : 'bg-label-danger' }}">
                    {{ $mouvement->isEntree() ? 'Entrée' : 'Sortie' }}
                  </span>
                </td>
                <td>{{ $mouvement->formatLabel() }}</td>
                <td class="{{ $mouvement->isEntree() ? 'text-success' : 'text-danger' }}">
                  {{ $mouvement->isEntree() ? '+' : '-' }}{{ $mouvement->nombreAffiche() }}
                </td>
                <td>{{ $mouvement->alcool_format_id ? (int) $mouvement->stock_avant_nombre : $mouvement->stockAvantNombre() }}</td>
                <td>{{ $mouvement->alcool_format_id ? (int) $mouvement->stock_apres_nombre : $mouvement->stockApresNombre() }}</td>
                <td>{{ $mouvement->user?->name ?? '—' }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="text-center py-4 text-muted">Aucun mouvement d’alcool</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-3">{{ $mouvements->links() }}</div>

    @canWrite
    <div class="modal fade" id="modalEntreeAlcool" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog" role="document">
        <form method="POST" action="{{ route('alcool.entrees.store') }}" class="modal-content">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title">Entrée d’alcool</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            @if ($formats->isEmpty())
              <div class="alert alert-warning mb-0">
                Aucun format enregistré.
                <a href="{{ route('alcool.formats.index') }}">Créer un format</a> avant d’ajouter une entrée.
              </div>
            @else
              <div class="mb-3">
                <label class="form-label">Quantité <span class="text-danger">*</span></label>
                <input
                  type="number"
                  name="quantite"
                  id="entreeAlcoolQuantite"
                  class="form-control @error('quantite') is-invalid @enderror"
                  min="1"
                  step="1"
                  value="{{ old('quantite', 1) }}"
                  required />
                @error('quantite')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
              </div>
              <div class="mb-3">
                <label class="form-label">Format <span class="text-danger">*</span></label>
                <select name="alcool_format_id" id="entreeAlcoolFormat" class="form-select @error('alcool_format_id') is-invalid @enderror" required>
                  <option value="">Sélectionner un format</option>
                  @foreach ($formats as $format)
                    <option
                      value="{{ $format->id }}"
                      data-ml="{{ $format->volumeMl() }}"
                      @selected((string) old('alcool_format_id') === (string) $format->id)>
                      {{ $format->quantiteLabel() }}
                    </option>
                  @endforeach
                </select>
                @error('alcool_format_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
              </div>
              <div class="alert alert-secondary py-2 mb-0" id="entreeAlcoolRecap">
                Volume total : <strong class="entree-alcool-ml">—</strong>
              </div>
            @endif
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
            <button type="submit" class="btn btn-primary" {{ $formats->isEmpty() ? 'disabled' : '' }}>Enregistrer</button>
          </div>
        </form>
      </div>
    </div>

    <div class="modal fade" id="modalSortieAlcool" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog" role="document">
        <form method="POST" action="{{ route('alcool.sorties.store') }}" class="modal-content">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title">Sortie d’alcool</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <p class="text-muted">Stock disponible : <strong>{{ $fmt($stock->stock_ml) }} ml</strong></p>
            <div class="mb-3">
              <label class="form-label">Quantité (ml)</label>
              <input type="number" name="quantite" class="form-control @error('quantite') is-invalid @enderror" min="0.01" step="0.01" value="{{ old('quantite') }}" required />
              @error('quantite')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="mb-0">
              <label class="form-label">Commentaire</label>
              <textarea name="commentaire" class="form-control" rows="2">{{ old('commentaire') }}</textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
            <button type="submit" class="btn btn-danger">Enregistrer la sortie</button>
          </div>
        </form>
      </div>
    </div>

    <script>
      document.addEventListener('DOMContentLoaded', function () {
        var qte = document.getElementById('entreeAlcoolQuantite');
        var format = document.getElementById('entreeAlcoolFormat');
        var recapMl = document.querySelector('.entree-alcool-ml');

        function formatFr(n, dec) {
          return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: dec, maximumFractionDigits: dec });
        }

        function syncEntreeRecap() {
          if (!qte || !format || !recapMl) return;
          var option = format.options[format.selectedIndex];
          var nombre = parseInt(qte.value, 10);
          var ml = option ? parseFloat(option.getAttribute('data-ml') || '0') : 0;
          if (!option || !option.value || !nombre || nombre < 1) {
            recapMl.textContent = '—';
            return;
          }
          recapMl.textContent = formatFr(ml * nombre, 0) + ' ml';
        }

        if (qte) qte.addEventListener('input', syncEntreeRecap);
        if (format) format.addEventListener('change', syncEntreeRecap);
        syncEntreeRecap();

        @if ($errors->any())
          var id = @json(session('alcool_modal') === 'sortie' ? 'modalSortieAlcool' : 'modalEntreeAlcool');
          var el = document.getElementById(id);
          if (el && window.bootstrap) new bootstrap.Modal(el).show();
        @endif
      });
    </script>
    @endcanWrite
  </div>
</div>
@endsection
