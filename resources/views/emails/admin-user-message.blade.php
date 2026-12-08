<p>Dear {{ $user->name }},</p>

<div>
    @if ($messageIsHtml)
        {!! $messageBody !!}
    @else
        {!! nl2br(e($messageBody)) !!}
    @endif
</div>

<p>{!! nl2br(e(\App\Models\PageContent::text('emails.admin-user-message.signature'))) !!}</p>

@if ($openTrackingUrl)
    <img src="{{ $openTrackingUrl }}" width="1" height="1" alt="" style="display:block;width:1px;height:1px;border:0">
@endif
