{{-- Errors of forms that do not show them next to the field --}}
@if($errors->any())
    <div class="mb-6 bg-red-50 border border-red-200 text-red-800 rounded-lg p-4" role="alert">
        <ul class="list-disc list-inside">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
