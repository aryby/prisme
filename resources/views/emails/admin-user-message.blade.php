<p>Dear {{ $user->name }},</p>

<div>{!! nl2br(e($messageBody)) !!}</div>

<p>{!! nl2br(e(\App\Models\PageContent::text('emails.admin-user-message.signature'))) !!}</p>
