@props(['message' => __('common.no_records'), 'hint' => __('common.empty_hint')])
<tr>
    <td colspan="12">
        <div class="flex flex-col items-center gap-2 py-10 text-center">
            <span class="mb-2 rounded-xl bg-sidebar p-3 text-sage"><x-admin.icon name="search" /></span>
            <p class="font-medium text-ink">{{ $message }}</p>
            <p class="max-w-sm text-xs text-sage">{{ $hint }}</p>
        </div>
    </td>
</tr>
