{{-- resources/views/artists/travel/travel_ajax_listing.blade.php --}}
@if (count($travels) > 0)
@foreach ($travels as $index => $travel)
<tr>
    <td>{{ ($travels->currentPage() - 1) * $travels->perPage() + $loop->iteration }}</td>
    <td>
        <a href="{{ route('travel.edit', encrypt($travel->id)) }}" class="btn btn-sm btn-info">
            <i class="ti-pencil"></i>
        </a>
        <button class="btn btn-sm btn-danger" onclick="deleteTravel({{ $travel->id }}, this)">
            <i class="ti-trash"></i>
        </button>
    </td>
    <td>{{ $travel->artist->name ?? 'N/A' }}</td>
    <td>{{ $travel->destination_name ?? 'N/A'}}</td>
    <td>{{ $travel->city ?? 'N/A' }}</td>
    <td>{{ $travel->start_date ? \Carbon\Carbon::parse($travel->start_date)->format('m-d-Y') : 'N/A' }}</td>
    <td>{{ $travel->end_date ? \Carbon\Carbon::parse($travel->end_date)->format('m-d-Y') : 'N/A' }}</td>
</tr>
@endforeach
@else
<tr>
    <td colspan="7" style="text-align: center;">
        <b>No record is found at this moment!</b>
    </td>
</tr>
@endif