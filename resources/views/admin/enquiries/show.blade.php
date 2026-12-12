<x-admin-layout :title="$enquiry->type_label.' from '.$enquiry->name">
    <a href="{{ route('admin.enquiries.index') }}" class="adm-link text-sm inline-flex items-center gap-1"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180" /> All enquiries</a>
    <div class="grid md:grid-cols-2 gap-4 mt-4">
        <div class="adm-card p-4 text-sm">
            <div><strong>{{ $enquiry->name }}</strong></div>
            <div dir="ltr"><a class="adm-link" href="tel:{{ $enquiry->phone }}">{{ $enquiry->phone }}</a></div>
            @if ($enquiry->email)<div><a class="adm-link" href="mailto:{{ $enquiry->email }}">{{ $enquiry->email }}</a></div>@endif
            @if ($enquiry->company)<div>Company: {{ $enquiry->company }}</div>@endif
            @if ($enquiry->product)<div class="mt-2">About: {{ $enquiry->product->name }}</div>@endif
            <div class="text-gray-500 mt-2">{{ $enquiry->created_at->timezone(config('sportfit.display_timezone'))->format('d M Y H:i') }} · {{ strtoupper($enquiry->locale) }}</div>
            @if ($enquiry->message)<p class="mt-3 whitespace-pre-line">{{ $enquiry->message }}</p>@endif
        </div>
        <form method="POST" action="{{ route('admin.enquiries.update', $enquiry) }}" class="adm-card p-4 text-sm space-y-2">
            @csrf @method('PUT')
            <label class="adm-label">Status</label>
            <select name="status" class="w-full adm-input">
                @foreach (\App\Models\Enquiry::STATUSES as $s)<option value="{{ $s }}" @selected($enquiry->status === $s)>{{ ucfirst($s) }}</option>@endforeach
            </select>
            <label class="adm-label">Notes</label>
            <textarea name="notes" rows="4" class="w-full adm-input">{{ old('notes', $enquiry->notes) }}</textarea>
            <button class="adm-btn adm-btn-primary">Save</button>
            @if ($enquiry->handler)<p class="text-xs text-gray-500">Last handled by {{ $enquiry->handler->name }}</p>@endif
        </form>
    </div>
</x-admin-layout>
