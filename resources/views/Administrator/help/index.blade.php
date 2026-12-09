@extends('main')

@section('content')
<div class="container-fluid py-4" style="max-width:1280px">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4" style="gap:.75rem">
        <div>
            <h1 class="h3 mb-1">Help chat</h1>
            <p class="text-muted mb-0">The questions shops see in the help chat. Each shop only sees questions for screens it can open.</p>
        </div>
        <div class="d-flex flex-wrap" style="gap:.5rem">
            <a href="{{ route('administrator.help.searches') }}" class="btn btn-outline-primary">
                <i class="fas fa-search mr-1"></i> What shops searched
                @if($unansweredCount)<span class="badge badge-warning ml-1" title="Searches with no answer in the last 7 days">{{ $unansweredCount }}</span>@endif
            </a>
            <a href="{{ route('administrator.help.create', ['topic' => $topicId]) }}" class="btn btn-primary"><i class="fas fa-plus mr-1"></i> Add question</a>
        </div>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @foreach($errors->getBags() as $bagName => $bag)
        @if($bagName !== 'default' && $bag->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($bag->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @endforeach

    <div class="row">
        <div class="col-lg-4 mb-4">
            <form method="POST" action="{{ route('administrator.help.support.update') }}" class="card h-100">
                @csrf @method('PUT')
                <div class="card-header bg-white d-flex align-items-center"><i class="fab fa-whatsapp text-success mr-2"></i><h2 class="h5 mb-0">Support WhatsApp</h2></div>
                <div class="card-body">
                    <label for="support_whatsapp">WhatsApp number</label>
                    <input id="support_whatsapp" name="support_whatsapp" class="form-control" inputmode="tel" placeholder="0300-1234567"
                        value="{{ old('support_whatsapp', $whatsapp) }}">
                    <small class="form-text text-muted">Help offers this number when no answer matches or an answer did not help. Leave it empty to hide the WhatsApp button.</small>
                </div>
                <div class="card-footer bg-white text-right"><button class="btn btn-primary">Save</button></div>
            </form>
        </div>

        <div class="col-lg-8 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white d-flex align-items-center justify-content-between">
                    <h2 class="h5 mb-0"><i class="fas fa-th-large text-primary mr-2"></i>Topics</h2>
                    <small class="text-muted">Shown as buttons when help opens</small>
                </div>
                @foreach($topics as $topic)
                    <form id="topic-form-{{ $topic->id }}" method="POST" action="{{ route('administrator.help.topics.update', $topic) }}">@csrf @method('PUT')</form>
                    <form id="topic-delete-{{ $topic->id }}" method="POST" action="{{ route('administrator.help.topics.destroy', $topic) }}"
                        data-confirm="Delete the topic {{ $topic->name ?: $topic->name_ur }}?">@csrf @method('DELETE')</form>
                @endforeach
                <form id="topic-form-new" method="POST" action="{{ route('administrator.help.topics.store') }}">@csrf</form>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle help-topic-table">
                        <thead class="thead-light"><tr><th>English name</th><th>Urdu name</th><th>Icon</th><th>Shops</th><th style="width:70px">Order</th><th>On</th><th></th></tr></thead>
                        <tbody>
                        @foreach($topics as $topic)
                            @php($f = 'topic-form-'.$topic->id)
                            <tr>
                                <td><input form="{{ $f }}" name="name" class="form-control form-control-sm" maxlength="100" value="{{ $topic->name }}"></td>
                                <td><input form="{{ $f }}" name="name_ur" class="form-control form-control-sm" dir="rtl" maxlength="100" value="{{ $topic->name_ur }}"></td>
                                <td><div class="input-group input-group-sm"><div class="input-group-prepend"><span class="input-group-text"><i class="fas {{ $topic->icon ?: 'fa-circle' }}"></i></span></div><input form="{{ $f }}" name="icon" class="form-control" maxlength="40" value="{{ $topic->icon }}" placeholder="fa-truck"></div></td>
                                <td><select form="{{ $f }}" name="module" class="form-control form-control-sm">@foreach($modules as $value => $label)<option value="{{ $value }}" @selected((string) $topic->module === $value)>{{ $label }}</option>@endforeach</select></td>
                                <td><input form="{{ $f }}" name="sort_order" type="number" min="0" class="form-control form-control-sm" value="{{ $topic->sort_order }}"></td>
                                <td class="text-center"><input form="{{ $f }}" type="checkbox" name="is_active" value="1" @checked($topic->is_active) title="Show this topic"></td>
                                <td class="text-nowrap">
                                    <button form="{{ $f }}" class="btn btn-sm btn-outline-primary" title="Save topic"><i class="fas fa-save"></i></button>
                                    <a href="{{ route('administrator.help.index', ['topic' => $topic->id]) }}" class="btn btn-sm btn-light" title="Show its questions">{{ $topic->articles_count }}</a>
                                    @unless($topic->articles_count)<button form="topic-delete-{{ $topic->id }}" class="btn btn-sm btn-outline-danger" title="Delete topic"><i class="fas fa-trash"></i></button>@endunless
                                </td>
                            </tr>
                        @endforeach
                            <tr class="table-active">
                                <td><input form="topic-form-new" name="name" class="form-control form-control-sm" maxlength="100" placeholder="New topic" value="{{ old('name') }}"></td>
                                <td><input form="topic-form-new" name="name_ur" class="form-control form-control-sm" dir="rtl" maxlength="100" placeholder="Urdu name" value="{{ old('name_ur') }}"></td>
                                <td><input form="topic-form-new" name="icon" class="form-control form-control-sm" maxlength="40" placeholder="fa-truck" value="{{ old('icon') }}"></td>
                                <td><select form="topic-form-new" name="module" class="form-control form-control-sm">@foreach($modules as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></td>
                                <td></td><td></td>
                                <td><button form="topic-form-new" class="btn btn-sm btn-success"><i class="fas fa-plus"></i> Add</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white">
            <form method="GET" action="{{ route('administrator.help.index') }}" class="form-inline flex-wrap" style="gap:.5rem">
                <h2 class="h5 mb-0 mr-auto"><i class="fas fa-question-circle text-primary mr-2"></i>Questions <span class="text-muted">({{ $articles->count() }})</span></h2>
                <select name="topic" class="form-control form-control-sm" onchange="this.form.submit()">
                    <option value="">All topics</option>
                    @foreach($topics as $topic)<option value="{{ $topic->id }}" @selected($topicId === $topic->id)>{{ $topic->name ?: $topic->name_ur }}</option>@endforeach
                </select>
                <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search questions">
                <button class="btn btn-sm btn-outline-secondary">Search</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light"><tr><th>Question</th><th>Topic</th><th>Who sees it</th><th>Page</th><th class="text-center" title="Opened in the last 30 days">Opens</th><th class="text-center">Votes</th><th></th></tr></thead>
                <tbody>
                @forelse($articles as $article)
                    <tr class="{{ $article->is_active ? '' : 'text-muted' }}">
                        <td>
                            <div class="font-weight-bold">{{ $article->question ?: '—' }}</div>
                            @if($article->question_ur)<div dir="rtl" class="text-right small">{{ $article->question_ur }}</div>@endif
                            @unless($article->is_active)<span class="badge badge-secondary">Hidden</span>@endunless
                        </td>
                        <td class="text-nowrap">{{ $article->topic?->name ?: $article->topic?->name_ur }}</td>
                        <td class="small">
                            {{ $modules[(string) $article->module] ?? 'Every shop' }}
                            @if($article->owner_only)<br><span class="badge badge-info">Owner only</span>@endif
                            @if($article->permission)<br><span class="text-muted">{{ collect(explode('|', $article->permission))->map(fn ($p) => \App\Models\BusinessRole::ENGLISH_PERMISSIONS[$p] ?? $p)->implode(' or ') }}</span>@endif
                        </td>
                        <td class="small"><code>{{ $article->route_name ?: '—' }}</code></td>
                        <td class="text-center">{{ $article->opens_count }}</td>
                        <td class="text-center text-nowrap"><span class="text-success" title="Helpful"><i class="fas fa-thumbs-up"></i> {{ $article->helpful_count }}</span> <span class="text-danger ml-2" title="Not helpful"><i class="fas fa-thumbs-down"></i> {{ $article->unhelpful_count }}</span></td>
                        <td class="text-right"><a href="{{ route('administrator.help.edit', $article) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i> Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No questions yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
