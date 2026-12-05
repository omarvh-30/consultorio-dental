@if ($erroresOrtodoncia->any())
    <ul class="alert alert-warning mb-3 ps-4" role="alert">
        @foreach ($erroresOrtodoncia->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
