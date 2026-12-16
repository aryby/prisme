@extends('layouts.app')

@section('title', \App\Models\PageContent::text('program.title'))
@section('description', \App\Models\PageContent::text('program.description'))

@section('content')
<div class="row-fluid">
    <div class="span12">
        <div class="titleborder">
            <div>Program</div>
        </div>
        @if ($programContentMode === 'pdf')
            @if (filled($programPdfPath))
                <div class="well">
                    <iframe
                        src="{{ route('program.pdf') }}"
                        title="SIPRISME program PDF"
                        width="100%"
                        height="900"
                        style="border: 0;"
                    ></iframe>
                    <p><a href="{{ route('program.pdf') }}" target="_blank" rel="noopener">Open the program PDF in a new tab</a></p>
                </div>
            @else
                <div class="well">
                    <p>The program PDF will be available soon.</p>
                </div>
            @endif
        @else
            <div class="well">
                {!! str(\App\Models\PageContent::text('program.page'))->sanitizeHtml() !!}
            </div>
        @endif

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