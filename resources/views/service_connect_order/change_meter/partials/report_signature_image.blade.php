{{-- Signature image of a report signatory; a blank space of the same height when the person or the image file is missing, so it can be signed by hand. --}}
@php($signatureFile = filled($signaturePath ?? null) ? public_path($signaturePath) : null)
@if ($signatureFile && is_file($signatureFile))
  <img src="{{ $signatureFile }}" alt="Signature" class="img-signature">
@else
  <div style="height: 60px;"></div>
@endif
