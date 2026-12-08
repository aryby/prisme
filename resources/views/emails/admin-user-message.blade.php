<p>Dear {{ $user->name }},</p>

<div>
    @if ($messageIsHtml)
        {!! $messageBody !!}
    @else
        {!! nl2br(e($messageBody)) !!}
    @endif
</div>

<p>{!! nl2br(e(\App\Models\PageContent::text('emails.admin-user-message.signature'))) !!}</p>
