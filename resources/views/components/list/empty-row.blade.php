@props(['colspan', 'message' => 'No records found.'])

<tr>
  <td colspan="{{ $colspan }}" class="text-center py-4 text-muted">
    <i class="fas fa-inbox fa-2x mb-2 d-block"></i>{{ $message }}
  </td>
</tr>
