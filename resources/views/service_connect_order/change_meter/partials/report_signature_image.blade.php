{{-- Signature image of a report signatory, from its full path on disk; a blank space of the same height when the person or the image file is missing, so it can be signed by hand. --}}
@if (filled($signatureFile ?? null) && is_file($signatureFile))
  <img src="{{ $signatureFile }}" alt="Signature" class="img-signature">
@else
  <div style="height: 60px;"></div>
@endif
