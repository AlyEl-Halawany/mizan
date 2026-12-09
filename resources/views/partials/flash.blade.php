@if (session('status'))
    <div class="flash">{{ session('status') }}</div>
@endif

@if ($errors->any())
    <div class="flash error">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

@if (session('import_errors'))
    <div class="flash error">
        <div class="strong">Nothing was imported. Fix the file and upload it again.</div>
        <ul style="margin:8px 0 0 16px; padding:0;">
            @foreach (session('import_errors') as $line)
                <li>{{ $line }}</li>
            @endforeach
        </ul>
    </div>
@endif
