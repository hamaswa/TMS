@extends('main')

@section('content')
@php
    $editing = $article->exists;
    $chosenPermissions = old('permissions', $article->permission ? explode('|', $article->permission) : []);
    $routeParams = old('route_params', $article->route_params ? http_build_query($article->route_params) : '');
    $pageRoutes = old('page_routes', implode("\n", $article->page_routes ?? []));
@endphp
<div class="container-fluid py-4" style="max-width:1100px">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4" style="gap:.75rem">
        <div>
            <h1 class="h3 mb-1">{{ $editing ? 'Edit help question' : 'Add help question' }}</h1>
            <p class="text-muted mb-0">Write it in English, Urdu or both. Shops see their chosen language and fall back to the other.</p>
        </div>
        <a href="{{ route('administrator.help.index', ['topic' => $article->help_topic_id]) }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i> All questions</a>
    </div>

    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <form method="POST" action="{{ $editing ? route('administrator.help.update', $article) : route('administrator.help.store') }}" class="card mb-3">
        @csrf @if($editing) @method('PUT') @endif
        <div class="card-body">
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="help_topic_id">Topic</label>
                    <select id="help_topic_id" name="help_topic_id" class="form-control" required>
                        <option value="">Choose a topic</option>
                        @foreach($topics as $topic)<option value="{{ $topic->id }}" @selected((int) old('help_topic_id', $article->help_topic_id) === $topic->id)>{{ $topic->name ?: $topic->name_ur }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label for="sort_order">Order in topic</label>
                    <input id="sort_order" type="number" name="sort_order" min="0" class="form-control" value="{{ old('sort_order', $article->sort_order) }}">
                </div>
                <div class="form-group col-md-3 d-flex align-items-end">
                    <div class="custom-control custom-switch mb-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" @checked(old('is_active', $article->is_active))>
                        <label class="custom-control-label" for="is_active">Show to shops</label>
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="question">Question in English</label>
                    <input id="question" name="question" class="form-control" maxlength="200" placeholder="How do I add a new supplier?" value="{{ old('question', $article->question) }}">
                </div>
                <div class="form-group col-md-6">
                    <label for="question_ur">Question in Urdu</label>
                    <input id="question_ur" name="question_ur" class="form-control text-right" dir="rtl" lang="ur" maxlength="200" value="{{ old('question_ur', $article->question_ur) }}">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="answer">Steps in English</label>
                    <textarea id="answer" name="answer" class="form-control" rows="8" placeholder="One step per line&#10;Open &quot;Suppliers&quot; in the menu.&#10;Press &quot;New supplier&quot;.">{{ old('answer', $article->answer) }}</textarea>
                    <small class="form-text text-muted">One step per line. Numbers are added for you.</small>
                </div>
                <div class="form-group col-md-6">
                    <label for="answer_ur">Steps in Urdu</label>
                    <textarea id="answer_ur" name="answer_ur" class="form-control text-right" dir="rtl" lang="ur" rows="8">{{ old('answer_ur', $article->answer_ur) }}</textarea>
                    <small class="form-text text-muted">Use the same screen names shops see in Urdu.</small>
                </div>
            </div>

            <div class="form-group">
                <label for="keywords">Search words</label>
                <input id="keywords" name="keywords" class="form-control" maxlength="500" placeholder="supplier add naya supplier vendor" value="{{ old('keywords', $article->keywords) }}">
                <small class="form-text text-muted">Extra words people type for this question, including Roman Urdu. The question text is searched too.</small>
            </div>

            <hr>
            <h2 class="h6 font-weight-bold">"Take me there" button and page</h2>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="route_name">Opens this page</label>
                    <select id="route_name" name="route_name" class="form-control">
                        <option value="">No button</option>
                        @foreach($pages as $page)<option value="{{ $page }}" @selected(old('route_name', $article->route_name) === $page)>{{ $page }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group col-md-6">
                    <label for="route_params">Link options <span class="text-muted">(optional)</span></label>
                    <input id="route_params" name="route_params" class="form-control" maxlength="200" placeholder="create=1" value="{{ $routeParams }}">
                    <small class="form-text text-muted">Added to the link, e.g. <code>create=1</code> opens the add popup on the suppliers page.</small>
                </div>
            </div>
            <div class="form-group">
                <label for="page_routes">Offer first on these pages <span class="text-muted">(optional)</span></label>
                <textarea id="page_routes" name="page_routes" class="form-control" rows="2" placeholder="admin.suppliers.*">{{ $pageRoutes }}</textarea>
                <small class="form-text text-muted">Page names, one per line; <code>*</code> matches the rest, e.g. <code>admin.suppliers.*</code>. Help lists this question under "Help for this page" there.</small>
            </div>

            <hr>
            <h2 class="h6 font-weight-bold">Who sees it</h2>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="module">Shops</label>
                    <select id="module" name="module" class="form-control">
                        @foreach($modules as $value => $label)<option value="{{ $value }}" @selected((string) old('module', $article->module) === $value)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group col-md-6 d-flex align-items-end">
                    <div class="custom-control custom-checkbox mb-2">
                        <input type="checkbox" class="custom-control-input" id="owner_only" name="owner_only" value="1" @checked(old('owner_only', $article->owner_only))>
                        <label class="custom-control-label" for="owner_only">Shop owner only (employees never see it)</label>
                    </div>
                </div>
            </div>
            <div class="form-group mb-0">
                <label>Employees need any of these permissions <span class="text-muted">(none ticked = everyone)</span></label>
                <div class="row">
                    @foreach($permissions as $value => $label)
                        <div class="col-md-4">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="perm-{{ $loop->index }}" name="permissions[]" value="{{ $value }}" @checked(in_array($value, $chosenPermissions, true))>
                                <label class="custom-control-label small" for="perm-{{ $loop->index }}">{{ $label }}</label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-between">
            @if($editing)
                <button form="delete-question" class="btn btn-outline-danger"><i class="fas fa-trash mr-1"></i> Delete</button>
            @else
                <span></span>
            @endif
            <button class="btn btn-primary"><i class="fas fa-save mr-1"></i> {{ $editing ? 'Save question' : 'Add question' }}</button>
        </div>
    </form>
    @if($editing)
        <form id="delete-question" method="POST" action="{{ route('administrator.help.destroy', $article) }}"
            data-confirm="Delete this question? Its votes are deleted too. To keep it but stop showing it, turn off &quot;Show to shops&quot; instead.">@csrf @method('DELETE')</form>
    @endif
</div>
@endsection
