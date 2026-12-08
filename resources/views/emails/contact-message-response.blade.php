<p>Hello {{ $contactMessage->name }},</p>

<p>Thank you for contacting the SIPRISME 2026 organizing committee.</p>

<p><strong>Your message:</strong> {{ $contactMessage->subject }}</p>
<p>{{ $contactMessage->message }}</p>

<p><strong>Our response:</strong></p>
<div>{!! $contactMessage->response !!}</div>

<p>Best regards,<br>
SIPRISME 2026 Organizing Committee</p>

@if ($openTrackingUrl)
    <img src="{{ $openTrackingUrl }}" width="1" height="1" alt="" style="display:block;width:1px;height:1px;border:0">
@endif
