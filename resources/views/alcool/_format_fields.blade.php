@php
  $quantiteVal = old('quantite', $format?->quantite ?? '');
  $uniteVal = old('unite', $format?->unite ?? 'litre');
  $prixVal = old('prix', $format?->prix ?? '');
  $statutVal = old('statut', $format?->statut ?? 'actif');
@endphp
<div class="mb-3">
  <label class="form-label">Volume <span class="text-danger">*</span></label>
  <input
    type="number"
    name="quantite"
    class="form-control @error('quantite') is-invalid @enderror"
    min="0.01"
    step="0.01"
    value="{{ $quantiteVal }}"
    placeholder="Ex: 1 ou 500"
    required />
  @error('quantite')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
  <label class="form-label">Unité <span class="text-danger">*</span></label>
  <select name="unite" class="form-select @error('unite') is-invalid @enderror" required>
    <option value="ml" @selected($uniteVal === 'ml')>Millilitre (ml)</option>
    <option value="litre" @selected($uniteVal === 'litre')>Litre</option>
  </select>
  @error('unite')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
  <label class="form-label">Prix (FCFA) <span class="text-danger">*</span></label>
  <input
    type="number"
    name="prix"
    class="form-control @error('prix') is-invalid @enderror"
    min="0"
    step="1"
    value="{{ $prixVal }}"
    placeholder="Ex: 15000"
    required />
  @error('prix')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
<div class="mb-0">
  <label class="form-label">Statut</label>
  <select name="statut" class="form-select" required>
    <option value="actif" @selected($statutVal === 'actif')>Actif</option>
    <option value="inactif" @selected($statutVal === 'inactif')>Inactif</option>
  </select>
</div>
