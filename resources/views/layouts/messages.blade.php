@if (session('success') || session('status'))
    <p class="message" role="status">{{ session('success') ?? session('status') }}</p>
@endif
@if (session('error') || $errors->any())
    <div class="message error" role="alert">
        @if (session('error'))<p>{{ session('error') }}</p>@endif
        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif
