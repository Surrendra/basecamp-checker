@if (session('status'))
    <div role="status"
        class="mb-6 flex items-start gap-3 rounded-xl border border-success/20 bg-success/5 p-4 text-forest">
        <x-admin.icon name="check" />
        <p>{{ session('status') }}</p>
    </div>
@endif
@if ($errors->any())
    <div role="alert" tabindex="-1" class="mb-6 rounded-xl border border-danger/25 bg-danger/5 p-4">
        <p class="mb-2 font-semibold text-danger">{{ __('common.review_errors') }}</p>
        <ul class="list-inside list-disc space-y-1 text-sm">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
