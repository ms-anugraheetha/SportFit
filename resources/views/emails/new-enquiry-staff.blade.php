<div style="font-family: Arial, sans-serif; font-size: 15px; color: #111;">
    <h2>{{ $enquiry->type === 'general' ? 'New enquiry' : $enquiry->type_label }}</h2>
    <p><strong>Name:</strong> {{ $enquiry->name }}<br>
        <strong>Phone:</strong> {{ $enquiry->phone }}<br>
        @if ($enquiry->company)<strong>Company:</strong> {{ $enquiry->company }}<br>@endif
        @if ($enquiry->email)<strong>Email:</strong> {{ $enquiry->email }}<br>@endif
        @if ($enquiry->product)<strong>Product:</strong> {{ $enquiry->product->name }}<br>@endif
    </p>
    @if ($enquiry->message)<p style="white-space: pre-line;">{{ $enquiry->message }}</p>@endif
    <p><a href="{{ route('admin.enquiries.show', $enquiry) }}">Open in the admin panel</a></p>
</div>
