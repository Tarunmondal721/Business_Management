<tr>
    <td><select class="form-select" name="{{ $group }}[{{ $i }}][fish_id]" required aria-label="Fish"><option value="">Select fish</option>@foreach ($fish as $f)<option value="{{ $f->id }}" @selected(($line['fish_id'] ?? '') == $f->id)>{{ $f->name }}</option>@endforeach</select></td>
    <td><input class="form-control" type="number" min="1" step="1" name="{{ $group }}[{{ $i }}][quantity]" value="{{ $line['quantity'] ?? '' }}" data-f="qty" required aria-label="Bags"></td>
    <td><input class="form-control" type="number" min="0.01" step="0.01" name="{{ $group }}[{{ $i }}][weight]" value="{{ $line['weight'] ?? '' }}" data-f="weight" required aria-label="Weight per bag"></td>
    <td class="num" data-out="weight">0.00</td>
    @if ($group === 'bill')
        <td><input class="form-control" type="number" min="0" step="0.01" name="bill[{{ $i }}][price]" value="{{ $line['price'] ?? '' }}" data-f="rate" required aria-label="Price per kg"></td>
        <td class="num" data-out="amount">0.00</td>
    @endif
    <td><button class="btn btn-sm btn-light text-danger" type="button" data-remove aria-label="Remove line"><i class="fa-solid fa-xmark"></i></button></td>
</tr>
