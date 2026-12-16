{{-- Rows of an MRF item list. When $isEditable, the quantity can be changed inline and rows removed. --}}
@php($totalAmount = 0)
@forelse ($requisitionItems as $requisitionItem)
  @php($totalAmount += (float) $requisitionItem->unit_cost * (int) $requisitionItem->quantity)
  <tr>
    <td class="text-nowrap">{{ $requisitionItem->nea_code ?: $requisitionItem->item?->code }}</td>
    <td>{{ $requisitionItem->item?->description ?? 'N/A' }}</td>
    <td class="d-none d-md-table-cell">{{ $requisitionItem->item?->unit_name }}</td>
    <td class="text-end text-nowrap">{{ number_format((float) $requisitionItem->unit_cost, 2) }}</td>
    <td class="text-end">
      @if ($isEditable)
        <a href="#" class="item-quantity" data-name="quantity" data-type="number" data-pk="{{ $requisitionItem->id }}" data-title="Enter quantity">{{ $requisitionItem->quantity }}</a>
      @else
        {{ $requisitionItem->quantity }}
      @endif
    </td>
    @isset($showUsedQuantity)
      <td class="text-end">{{ $requisitionItem->liquidation_quantity ?? '—' }}</td>
    @endisset
    <td class="text-end text-nowrap">{{ number_format((float) $requisitionItem->unit_cost * (int) $requisitionItem->quantity, 2) }}</td>
    @if ($isEditable)
      <td class="text-center">
        <button type="button" class="btn btn-sm btn-danger remove-item" data-row-id="{{ $requisitionItem->id }}" title="Remove item"><i class="fa fa-times"></i></button>
      </td>
    @endif
  </tr>
@empty
  <tr>
    <td colspan="8" class="text-center text-muted">No items added yet.</td>
  </tr>
@endforelse
@if ($requisitionItems->isNotEmpty())
  <tr class="fw-bold">
    <td colspan="{{ isset($showUsedQuantity) ? 6 : 5 }}" class="text-end d-none d-md-table-cell">Total Cost</td>
    <td colspan="{{ isset($showUsedQuantity) ? 5 : 4 }}" class="text-end d-md-none">Total Cost</td>
    <td class="text-end text-nowrap">₱ {{ number_format($totalAmount, 2) }}</td>
    @if ($isEditable)
      <td></td>
    @endif
  </tr>
@endif
