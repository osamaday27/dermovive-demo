@props(['colspan' => 1, 'message' => null])
<tr>
    <td colspan="{{ $colspan }}" class="text-center text-muted py-10">
        <div class="flex flex-col items-center gap-2">
            <x-icon name="archive" class="w-8 h-8 text-slate-300"/>
            <span>{{ $message ?? __('No records found.') }}</span>
        </div>
    </td>
</tr>
