@if(session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif
@if(session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif
@if(session('warning'))
    <div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-error" role="alert">{{ session('error') }}</div>
@endif
