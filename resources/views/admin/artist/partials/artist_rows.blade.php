@if(count($artists)>0)
@foreach ($artists as $index => $artist)
<tr>
    <td>
        {{ $loop->iteration }}
        <br>
        @if($artist->account_hold == 1)
            <span class="badge bg-danger">Account is Hold</span>
        @endif
    </td>
    <td>
        <!-- Row 1: 3 buttons upar -->
        <div style="display: flex; flex-wrap: wrap; gap: 4px; margin-bottom: 4px;">
            <a href="{{ route('artists.show', encrypt($artist->id)) }}" title="View Artist Details">
                <i class="ti-eye btn btn-sm btn-success"></i>
            </a>
            <a href="{{ route('artists.edit', encrypt($artist->id)) }}" title="Edit Artist Details">
                <i class="ti-pencil btn btn-sm btn-primary"></i>
            </a>
            <a href="{{ route('admin.impersonateartist', $artist->id) }}" title="Login as Artist">
                <i class="ti-power-off btn btn-sm btn-info"></i>
            </a>
        </div>

        <!-- Row 2: 3 buttons neeche -->
        <div style="display: flex; flex-wrap: wrap; gap: 4px;">
            <button type="button" class="btn btn-sm btn-secondary change-password-btn"
                    data-artist-id="{{ $artist->id }}"
                    data-artist-name="{{ $artist->name }}"
                    title="Change Password">
                <i class="ti-key"></i>
            </button>
            <form action="{{ route('artist.hold', $artist->id) }}" method="POST" style="display:inline; margin: 0;">
                @csrf
                @method('POST')
                <button type="submit" class="btn btn-sm btn-info"
                        title="{{ $artist->account_hold == 1 ? 'Unhold Account' : 'Hold Account' }}">
                    <i class="ti-lock"></i>
                </button>
            </form>
            <form method="POST" action="{{ route('artists.destroy', encrypt($artist->id)) }}" class="action-icon" style="display:inline; margin: 0;">
                @csrf
                <input name="_method" type="hidden" value="DELETE">
                <button type="submit" class="btn btn-sm btn-danger delete-icon show_confirm"
                        data-confirm-delete="true" data-toggle="tooltip" title="Delete Artist">
                    <i class="ti-trash"></i>
                </button>
            </form>
        </div>
    </td>
    <td>{{ $artist->name ?? 'N/A'}}</td>
    <td>{{ $artist->username ?? 'N/A'}}</td>
    <td>{{ $artist->email ?? 'N/A'}}</td>
    <td>
        @if (!empty($artist->profile_image) && File::exists(public_path('storage/ProfileImage/' . $artist->profile_image)))
            <img style="height: 82px; width: 82px;" src="{{ asset('storage/ProfileImage/'.$artist->profile_image) }}" alt="">
        @else
            <img style="height: 82px; width: 82px;" src="{{ asset('noimg.png') }}" alt="">
        @endif
    </td>
</tr>
@endforeach
@else
<tr>
    <td colspan="6" style="text-align: center;">
        <b>No record is found at this moment!</b>
    </td>
</tr>
@endif