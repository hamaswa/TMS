@extends('main')

@section('content')
<div class="container-fluid py-4" style="max-width:1280px">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4" style="gap:.75rem">
        <div>
            <h1 class="h3 mb-1">What shops searched</h1>
            <p class="text-muted mb-0">Searches with no answer show which help questions to add next.</p>
        </div>
        <div class="d-flex flex-wrap" style="gap:.5rem">
            <div class="btn-group" role="group" aria-label="Period">
                @foreach([7, 30, 90] as $option)
                    <a href="{{ route('administrator.help.searches', ['days' => $option]) }}" class="btn btn-sm {{ $days === $option ? 'btn-primary' : 'btn-outline-primary' }}">{{ $option }} days</a>
                @endforeach
            </div>
            <a href="{{ route('administrator.help.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i> Help questions</a>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-4 mb-2"><div class="card"><div class="card-body py-3"><div class="text-muted small">Searches</div><div class="h4 mb-0">{{ number_format($searchCount) }}</div></div></div></div>
        <div class="col-md-4 mb-2"><div class="card"><div class="card-body py-3"><div class="text-muted small">Found no answer</div><div class="h4 mb-0 {{ $missCount ? 'text-warning' : '' }}">{{ number_format($missCount) }}@if($searchCount)<small class="text-muted"> ({{ round($missCount / $searchCount * 100) }}%)</small>@endif</div></div></div></div>
        <div class="col-md-4 mb-2"><div class="card"><div class="card-body py-3"><div class="text-muted small">Votes on answers</div><div class="h4 mb-0">{{ number_format($voteCount) }}</div></div></div></div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-white"><h2 class="h5 mb-0"><i class="fas fa-question text-warning mr-2"></i>Searches with no answer</h2></div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light"><tr><th>Typed</th><th class="text-center">Times</th><th class="text-center">Shops</th><th>Last searched</th><th></th></tr></thead>
                <tbody>
                @forelse($unanswered as $row)
                    <tr>
                        <td><span dir="auto">{{ $row->search_text }}</span></td>
                        <td class="text-center">{{ $row->times }}</td>
                        <td class="text-center">{{ $row->shops }}</td>
                        <td class="text-nowrap small">{{ \Illuminate\Support\Carbon::parse($row->last_at)->diffForHumans() }}</td>
                        <td class="text-right"><a href="{{ route('administrator.help.create', ['question' => $row->search_text]) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus mr-1"></i> Add a question for this</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Every search found an answer in this period.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white"><h2 class="h5 mb-0"><i class="fas fa-fire text-danger mr-2"></i>Most opened questions</h2></div>
                <ul class="list-group list-group-flush">
                    @forelse($popular as $article)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <a href="{{ route('administrator.help.edit', $article) }}">{{ $article->question ?: $article->question_ur }}</a>
                            <span class="badge badge-primary badge-pill">{{ $article->opens_count }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">No question was opened in this period.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white"><h2 class="h5 mb-0"><i class="fas fa-thumbs-down text-danger mr-2"></i>Answers that did not help</h2></div>
                <ul class="list-group list-group-flush">
                    @forelse($unhelpful as $article)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <a href="{{ route('administrator.help.edit', $article) }}">{{ $article->question ?: $article->question_ur }}</a>
                            <span class="text-nowrap small"><span class="text-danger"><i class="fas fa-thumbs-down"></i> {{ $article->unhelpful_count }}</span> <span class="text-success ml-2"><i class="fas fa-thumbs-up"></i> {{ $article->helpful_count }}</span></span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">No answer has a thumbs down yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
