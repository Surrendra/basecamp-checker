<script type="application/json" id="admin-ui-config">{!! json_encode([
    'messages' => __('ajax'),
    'login' => route('login'),
    'confirm' => __('common.confirm'),
    'cancel' => __('common.cancel'),
    'confirmDescription' => __('common.confirm_description'),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>
<div x-data="adminNotifications" class="fixed right-4 top-4 z-[100] w-[calc(100%-2rem)] max-w-sm space-y-3">
    <div aria-live="polite" aria-atomic="false">
        <template x-for="toast in notices.filter(item => item.type !== 'error')" :key="toast.id">
            <div class="toast"
                :class="toast.type === 'success' ? 'border-success/40' : (toast.type === 'warning' ? 'border-warning/40' :
                    'border-info/40')">
                <p class="min-w-0 flex-1 break-words" x-text="toast.message"></p>
                <button type="button" class="icon-button" @click="dismiss(toast.id)"
                    aria-label="{{ __('ajax.dismiss') }}">
                    <x-admin.icon name="close" class="size-4" />
                </button>
            </div>
        </template>
    </div>
    <div aria-live="assertive" aria-atomic="false">
        <template x-for="toast in notices.filter(item => item.type === 'error')" :key="toast.id">
            <div class="toast border-danger/40">
                <p class="min-w-0 flex-1 break-words" x-text="toast.message"></p>
                <button type="button" class="icon-button" @click="dismiss(toast.id)"
                    aria-label="{{ __('ajax.dismiss') }}">
                    <x-admin.icon name="close" class="size-4" />
                </button>
            </div>
        </template>
    </div>
</div>
<div x-data="adminModal" @admin-open-modal.window="openForm($event.detail.url, $event.detail.trigger)"
    @admin-confirm.window="openConfirmation($event.detail)">
    <dialog x-ref="dialog" class="admin-dialog" @cancel.prevent="close()" @close="afterClose()"
        @click="$event.target === $refs.dialog && close()" aria-label="{{ __('common.application') }}">
        <header class="sticky top-0 z-10 flex justify-end border-b border-line bg-surface px-4 py-2">
            <button type="button" class="icon-button" @click="close()" :disabled="busy || submitting"
                aria-label="{{ __('ajax.close') }}"><x-admin.icon name="close" /></button>
        </header>
        <div x-cloak x-show="busy" class="p-10 text-center text-sage" role="status">{{ __('ajax.loading') }}</div>
        <p x-cloak x-show="error" class="p-6 text-danger" role="alert" x-text="error"></p>
        <div x-ref="content" class="p-4 sm:p-6"></div>
    </dialog>
</div>
