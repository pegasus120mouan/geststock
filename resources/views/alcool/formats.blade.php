@extends('layout.main')

@section('title', 'Formats d’alcool')

@section('content')
@php
  $fmt = fn ($n) => number_format((float) $n, 0, ',', ' ');
@endphp
<div class="content-wrapper">
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h4 class="mb-1">Formats</h4>
        <p class="mb-0 text-muted">Volumes d’alcool (ml ou litre) avec le prix associé</p>
      </div>
      @canWrite
      <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNouveauFormat">
        <i class="bx bx-plus me-1"></i>Nouveau format
      </button>
      @endcanWrite
    </div>

    @if (session('success'))
      <div class="alert alert-success alert-dismissible fade show">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    @endif

    <form method="GET" action="{{ route('alcool.formats.index') }}" class="card mb-4">
      <div class="card-body">
        <div class="row g-3 align-items-end">
          <div class="col-md-5">
            <label class="form-label">Recherche</label>
            <input type="text" name="q" class="form-control" placeholder="Volume ou unité…" value="{{ request('q') }}" />
          </div>
          <div class="col-md-4">
            <label class="form-label">Unité</label>
            <select name="unite" class="form-select">
              <option value="">Toutes</option>
              <option value="ml" @selected(request('unite') === 'ml')>Millilitre (ml)</option>
              <option value="litre" @selected(request('unite') === 'litre')>Litre</option>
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
              <th>Format</th>
              <th>Unité</th>
              <th>Équivalent</th>
              <th>Prix</th>
              <th>Statut</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($formats as $format)
              <tr>
                <td class="fw-medium">{{ $format->quantiteLabel() }}</td>
                <td>{{ $format->uniteLabel() }}</td>
                <td class="text-muted">{{ number_format($format->volumeMl(), 0, ',', ' ') }} ml</td>
                <td class="fw-semibold text-primary">{{ $fmt($format->prix) }} FCFA</td>
                <td>
                  <span class="badge {{ $format->isActif() ? 'bg-label-success' : 'bg-label-secondary' }}">
                    {{ ucfirst($format->statut) }}
                  </span>
                </td>
                <td class="text-end">
                  @canWrite
                  <button type="button" class="btn btn-sm btn-outline-primary" title="Modifier" data-bs-toggle="modal" data-bs-target="#modalEditFormat{{ $format->id }}">
                    <i class="bx bx-edit"></i>
                  </button>
                  <button type="button" class="btn btn-sm btn-outline-danger" title="Supprimer" data-bs-toggle="modal" data-bs-target="#modalDeleteFormat{{ $format->id }}">
                    <i class="bx bx-trash"></i>
                  </button>
                  @endcanWrite
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="text-center py-4 text-muted">Aucun format enregistré.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if ($formats->hasPages())
        <div class="card-footer">{{ $formats->links() }}</div>
      @endif
    </div>

    @canWrite
    <div class="modal fade" id="modalNouveauFormat" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog" role="document">
        <form method="POST" action="{{ route('alcool.formats.store') }}" class="modal-content">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title">Nouveau format</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            @include('alcool._format_fields', ['format' => null])
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
          </div>
        </form>
      </div>
    </div>

    @foreach ($formats as $format)
      <div class="modal fade" id="modalEditFormat{{ $format->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <form method="POST" action="{{ route('alcool.formats.update', $format) }}" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
              <h5 class="modal-title">Modifier {{ $format->quantiteLabel() }}</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              @include('alcool._format_fields', ['format' => $format])
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
              <button type="submit" class="btn btn-primary">Mettre à jour</button>
            </div>
          </form>
        </div>
      </div>

      <div class="modal fade" id="modalDeleteFormat{{ $format->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header bg-danger">
              <h5 class="modal-title text-white">Confirmer la suppression</h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center py-4">
              <p class="mb-2">Supprimer le format <strong>{{ $format->quantiteLabel() }}</strong> ({{ $fmt($format->prix) }} FCFA) ?</p>
              <p class="text-danger mb-0">Cette action est irréversible.</p>
            </div>
            <div class="modal-footer justify-content-center">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
              <form method="POST" action="{{ route('alcool.formats.destroy', $format) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">Supprimer</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    @endforeach

    @if ($errors->any() || request()->boolean('create'))
      <script>
        document.addEventListener('DOMContentLoaded', function () {
          var el = document.getElementById('modalNouveauFormat');
          if (el && window.bootstrap) new bootstrap.Modal(el).show();
        });
      </script>
    @endif
    @endcanWrite
  </div>
</div>
@endsection
