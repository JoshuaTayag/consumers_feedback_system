@forelse ($structureItems as $structureItem)
  <tr>
    <td class="text-nowrap">{{ $structureItem->item?->code }}</td>
    <td>{{ $structureItem->item?->description }}</td>
    <td class="text-end">{{ $structureItem->item?->price }}</td>
    <td>
      <a href="#" class="item-quantity" data-name="quantity" data-type="number" data-pk="{{ $structureItem->id }}" data-title="Enter quantity">{{ $structureItem->quantity }}</a>
    </td>
    <td>
      <a href="#" class="item-unit-cost" data-name="unit_cost" data-type="number" data-pk="{{ $structureItem->id }}" data-title="Enter unit cost">{{ $structureItem->unit_cost }}</a>
    </td>
    <td class="text-center">
      <button type="button" class="btn btn-sm btn-danger remove-item" data-row-id="{{ $structureItem->id }}" title="Remove item"><i class="fa fa-times"></i></button>
    </td>
  </tr>
@empty
  <tr>
    <td colspan="6" class="text-center text-muted">No items added yet.</td>
  </tr>
@endforelse
