<tr>
    <td><select class="form-select" name="items[{{ $i }}][fish_id]" data-fish required aria-label="Fish"><option value="">Select fish</option>@foreach ($fish as $f)<option value="{{ $f->id }}" @selected(($line['fish_id'] ?? '') == $f->id)>{{ $f->name }}</option>@endforeach</select></td>
    <td><select class="form-select" name="items[{{ $i }}][storage_location_id]" aria-label="Storage"><option value="">Not tracked</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(($line['storage_location_id'] ?? '') == $l->id)>{{ $l->name }}</option>@endforeach</select></td>
    @if ($meta['kind'] === 'purchase')
        <td><select class="form-select" name="items[{{ $i }}][grade]" aria-label="Grade" style="min-width:70px"><option value="">-</option>@foreach (['A', 'B', 'C'] as $g)<option @selected(($line['grade'] ?? '') === $g)>{{ $g }}</option>@endforeach</select></td>
    @endif
    <td><input class="form-control" type="number" step="0.01" min="0.01" name="items[{{ $i }}][weight_kg]" value="{{ $line['weight_kg'] ?? '' }}" data-f="weight" required aria-label="Weight in kg"></td>
    <td><input class="form-control" type="number" step="0.01" min="0" name="items[{{ $i }}][rate]" value="{{ $line['rate'] ?? '' }}" data-f="rate" required aria-label="Rate per kg"></td>
    <td class="num" data-out="amount">0.00</td>
    <td><button class="btn btn-sm btn-light text-danger" type="button" data-remove aria-label="Remove line"><i class="fa-solid fa-xmark"></i></button></td>
</tr>
