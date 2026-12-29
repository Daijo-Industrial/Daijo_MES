@if(session('status'))
    <p role="status" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
@endif
@if($errors->any())
    <ul role="alert" class="list-inside list-disc rounded-lg bg-red-50 p-3 text-sm text-red-800">
        @foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach
    </ul>
@endif
