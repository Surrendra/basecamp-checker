@props(['action', 'label' => __('common.deactivate'), 'method' => 'DELETE'])
<div x-data="confirmation" class="inline-block">
    <button type="button" class="secondary" @click="open()">{{ $label }}</button>
    <dialog x-ref="dialog" aria-label="{{ __('common.confirm_action', ['action' => $label]) }}" @close="restoreFocus()"
        @cancel.prevent="close()" @click="$event.target === $refs.dialog && close()"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-line bg-surface p-0
               text-ink shadow-xl backdrop:bg-ink/35">
        <section class="p-6" aria-label="{{ __('common.confirmation') }}">
            <span class="mb-5 inline-flex rounded-xl bg-danger/10 p-3 text-danger">
                <x-admin.icon name="info" />
            </span>
            <h2 class="text-lg font-semibold">{{ __('common.confirm_action', ['action' => $label]) }}</h2>
            <p class="mt-3 text-sm leading-relaxed text-sage">
                {{ __('common.confirm_description') }}
            </p>
            <form method="POST" action="{{ $action }}" @submit="busy = true" class="mt-6 flex flex-wrap gap-3">
                @csrf
                @method($method)
                <button type="button" class="secondary" @click="close()" :disabled="busy"
                    autofocus>{{ __('common.cancel') }}</button>
                <button class="danger" :disabled="busy"
                    x-text="busy ? @js(__('common.saving')) : @js(__('common.confirm'))">{{ __('common.confirm') }}</button>
            </form>
        </section>
    </dialog>
</div>
