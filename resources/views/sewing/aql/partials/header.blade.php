<div class="aql-top">
    <nav class="aql-tabs" aria-label="Menu AQL">
        <a href="{{ route('sewing-aql') }}" @if ($active == 'aql') class="is-active" aria-current="page" @endif>Input AQL</a>
        <a href="{{ route('master-aql') }}" @if ($active == 'master') class="is-active" aria-current="page" @endif>Master AQL</a>
    </nav>
    <label class="aql-user d-none">
        Nama user
        <input type="text" class="aql-field" id="aql-user" maxlength="255" autocomplete="name" placeholder="Wajib diisi" value="{{ Auth::user()->name ?: Auth::user()->username }}">
    </label>
</div>
