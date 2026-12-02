@forelse ($customers as $index => $customer)
<tr>
    <td>{{ $index + 1 }}</td>
    <td style="display: flex; gap: 3px; flex-wrap: wrap; align-items: center; height: 82px;">
        @if (Auth::guard('admins')->check())
            <a href="{{ route('admin.editCustomer', $customer->id) }}">
                <i class="ti-pencil btn btn-sm btn-primary" title="Edit Customer"></i>
            </a>
            <form method="POST" action="{{ route('admin.destroyCustomer', $customer->id) }}" style="display: inline;">
                @csrf
                <input name="_method" type="hidden" value="DELETE">
                <button type="submit" class="btn btn-sm btn-danger delete-icon show_confirm" title="Delete Customer" data-toggle="tooltip">
                    <i class="ti-trash"></i>
                </button>
            </form>
        @endif
        @if (Auth::guard('artists')->check() || Auth::guard('sales')->check())
            <a href="{{ route('artists.view-user-details', $customer->id) }}" class="btn btn-sm btn-success">
                View Profile
            </a>
        @endif
    </td>
    <td>
        {{ $customer->name ?? 'N/A' }}
        @if($customer->walkin == 1)
            <p style="margin: 5px 0 0 -10px; padding: 3px; background-color: green; text-align: center; color: white; line-height: 1; width: 65px; border-radius: 10px;">
                Walk-in
            </p>
        @endif
    </td>
    <td>
        <span style="color: black;">
            {{ preg_replace('/(\d{3})(\d{3})(\d{4})/', '($1) $2-$3', $customer->phone ?? 'N/A' ) }}
        </span>
    </td>
    <td>{{ $customer->email ?? 'N/A' }}</td>
    <td>
        @if (!empty($customer->profile_image) && File::exists(public_path('storage/ProfileImage/' . $customer->profile_image)))
            <img style="height: 82px; width: 82px;" src="{{ asset('storage/ProfileImage/'.$customer->profile_image) }}" alt="">
        @else
            <img style="height: 82px; width: 82px;" src="{{ asset('noimg.png') }}" alt="">
        @endif
    </td>
    @if (Auth::guard('artists')->check())
        <td>{{ isset($customer->state) ? $customer->state : 'Not Provided!' }}</td>
        <td>{{ isset($customer->zipcode) ? $customer->zipcode : 'Not Provided!' }}</td>
    @else
        <td>{{ isset($customer->creator_name) ? $customer->creator_name : 'Added By You' }}</td>
    @endif
</tr>
@empty
<tr>
    <td colspan="{{ Auth::guard('artists')->check() ? 8 : 6 }}" class="text-center" style="padding: 40px 0;">
        <h5 style="color: #6c757d;">No customer found.</h5>
    </td>
</tr>
@endforelse