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
        <p class="mb-0 text-muted">Suivi du stock d’alcool en millilitres</p>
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

    @if ($stock->isSousSeuilAlerte())
      <div class="alert alert-warning d-flex align-items-center">
        <i class="bx bx-error-circle me-2 fs-4"></i>
        <div>
          Stock faible : <strong>{{ $fmt($stock->stock_ml) }} ml</strong>
          (seuil {{ $fmt($stock->seuil_alerte_ml, 0) }} ml). Pensez à réapprovisionner.
        </div>
      </div>
    @endif

    <div class="row mb-4">
      <div class="col-md-6 col-xl-4">
        <div class="card h-100">
          <div class="card-body">
            <small class="text-muted d-block mb-1">Stock actuel</small>
            <h2 class="mb-0 fw-bold {{ $stock->isSousSeuilAlerte() ? 'text-warning' : 'text-primary' }}">
              {{ $fmt($stock->stock_ml) }}
              <small class="fs-6 text-muted">ml</small>
            </h2>
          </div>
        </div>
      </div>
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
              <th>Quantité</th>
              <th>Stock avant</th>
              <th>Stock après</th>
              <th>Utilisateur</th>
              <th>Commentaire</th>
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
                <td class="{{ $mouvement->isEntree() ? 'text-success' : 'text-danger' }}">
                  {{ $mouvement->isEntree() ? '+' : '-' }}{{ $fmt($mouvement->quantite_ml) }} ml
                </td>
                <td>{{ $fmt($mouvement->stock_avant) }} ml</td>
                <td>{{ $fmt($mouvement->stock_apres) }} ml</td>
                <td>{{ $mouvement->user?->name ?? '—' }}</td>
                <td>{{ $mouvement->commentaire ?: '—' }}</td>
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
            <button type="submit" class="btn btn-primary">Enregistrer</button>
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

    @if ($errors->any())
      <script>
        document.addEventListener('DOMContentLoaded', function () {
          var id = @json(session('alcool_modal') === 'sortie' ? 'modalSortieAlcool' : 'modalEntreeAlcool');
          var el = document.getElementById(id);
          if (el && window.bootstrap) new bootstrap.Modal(el).show();
        });
      </script>
    @endif
    @endcanWrite
  </div>
</div>
@endsection
