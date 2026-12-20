@if (session('success')) <div class="alert success" role="status">@include('partials.icon', ['n' => 'ok'])<div>{{ session('success') }}</div></div> @endif
@if (session('info')) <div class="alert info" role="status">@include('partials.icon', ['n' => 'info'])<div>{{ session('info') }}</div></div> @endif
@if ($errors->any())
    <div class="alert error" role="alert">
        @include('partials.icon', ['n' => 'error'])
        <div><strong>Belum bisa disimpan:</strong>
            <ul>@foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach</ul>
        </div>
    </div>
@endif
