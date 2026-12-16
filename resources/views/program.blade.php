@extends('layouts.app')

@section('title', \App\Models\PageContent::text('program.title'))
@section('description', \App\Models\PageContent::text('program.description'))

@section('content')
<div class="row-fluid">
    <div class="span12">
        <div class="titleborder">
            <div>Program</div>
        </div>
        <div class="well">
            {!! str(\App\Models\PageContent::text('program.page'))->sanitizeHtml() !!}
        </div>

        @if ($programDocuments->isNotEmpty())
            <div class="titleborder">
                <div>Downloads</div>
            </div>
            <div class="well">
                <ul class="program-downloads">
                    @foreach ($programDocuments as $document)
                        <li>
                            <a href="{{ route('program.documents.download', $document) }}" download>
                                {{ $document->title }}
                                @if ($document->extension)
                                    <span class="label">({{ $document->extension }})</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>
@endsection