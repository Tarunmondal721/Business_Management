@if (session('success'))<div class="alert alert-success no-print" role="status">{{ session('success') }}</div>@endif
@if (session('error'))<div class="alert alert-danger no-print" role="alert">{{ session('error') }}</div>@endif
@if ($errors->any())
    <div class="alert alert-danger no-print" role="alert">
        <ul class="mb-0 ps-3">@foreach (array_unique($errors->all()) as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
