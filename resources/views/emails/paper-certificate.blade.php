<p>Dear {{ $author->name }},</p>

<div>{!! $emailMessage !!}</div>

@if ($openTrackingUrl)
    <img src="{{ $openTrackingUrl }}" width="1" height="1" alt="" style="display:block;width:1px;height:1px;border:0">
@endif
