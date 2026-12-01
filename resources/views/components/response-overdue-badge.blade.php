@props(['ticket'])
@if ($ticket->is_response_overdue)
    <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold bg-red-500 text-black">Response Overdue</span>
@endif
