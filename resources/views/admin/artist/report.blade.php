@extends('admin.layout.main')
@section('title', 'Artist Report')
@section('style')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<style>
    .filter-section {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        border: 1px solid #e0e0e0;
    }
    .filter-section .form-group {
        margin-bottom: 10px;
    }
    .filter-section .form-group label {
        font-weight: 600;
        font-size: 13px;
    }
    /* ✅ Card Styling & Border Fix */
    .card {
        border: 1px solid #dee2e6 !important;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        overflow: hidden;
    }
    .card-title {
        padding: 15px 20px;
        border-bottom: 1px solid #dee2e6;
        background: #fff;
    }
    .card-body {
        padding: 20px;
        background: #fff;
    }
     .text-center {
        text-align: center !important;
    }
     .table-striped tbody tr:nth-of-type(odd) {
          background-color: #ffffff;
          }
          .table-striped tbody tr:nth-of-type(even) {
          background-color: #f8f9fa;
          }
          .table-striped tbody tr:hover {
          background-color: #e9ecef;
          }
          /* ✅ All text aligned to left consistently */
          .table th, .table td {
          text-align: left !important;
          vertical-align: middle;
          }
          /* ✅ Table Header Top Border Fix */
          .table thead tr th {
          border-top: 2px solid #dee2e6 !important;
          border-bottom: 2px solid #dee2e6 !important;
          background-color: #f8f9fa;
     }

</style>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="card">
           <div class="card-title d-flex justify-content-between align-items-center">
            <h4>Artist Report ({{ $artists->total() }})</h4>
            <div>
                <a href="{{ route('admin.artist.report.export', request()->query()) }}" class="btn btn-success">
                    <i class="fa fa-file-excel-o"></i> Export to Excel
                </a>
                 <a href="{{ route('admin.artist.report.export.pdf', request()->query()) }}" class="btn btn-primary mr-2">
                    <i class="fa fa-file-pdf-o"></i> Export to PDF
                </a>
            </div>
        </div>
            <div class="card-body">
               @if(session('error'))
               <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fa fa-exclamation-circle"></i> {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                         <span aria-hidden="true">&times;</span>
                    </button>
               </div>
               @endif
                <!-- ✅ FILTER SECTION -->
                <div class="filter-section">
                    <form action="{{ route('admin.artist.report') }}" method="GET">
                        <div class="row">
                            <!-- 1. Search -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Search</label>
                                    <input type="text" name="search" class="form-control"
                                           placeholder="Name, Email, Phone, City, State"
                                           value="{{ request('search') }}">
                                </div>
                            </div>

                            <!-- 2. Sales Rep -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Sales Rep</label>
                                    <select name="sales_rep" class="form-control">
                                        <option value="">All Sales Rep</option>
                                        @foreach($salesReps as $rep)
                                            <option value="{{ $rep->id }}" {{ request('sales_rep') == $rep->id ? 'selected' : '' }}>
                                                {{ $rep->name ?? $rep->email }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <!-- 3. Tier Level -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Tier Level</label>
                                   <select name="tier_level" class="form-control">
                                   <option value="">All Tiers</option>
                                   @foreach($tierLevels as $plan => $name)
                                        <option value="{{ $plan }}" {{ request('tier_level') !== null && request('tier_level') == $plan ? 'selected' : '' }}>
                                             {{ $name }}
                                        </option>
                                   @endforeach
                                   </select>
                                </div>
                            </div>

                            <!-- 4. Sign Up Date (From / To) -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Sign Up Date</label>
                                    <div class="d-flex">
                                        <input type="text" id="signup_date_start" name="signup_date_start" class="form-control flatpickr"
                                               placeholder="From" value="{{ request('signup_date_start') }}" style="width:50%;margin-right:5px;">
                                        <input type="text" id="signup_date_end" name="signup_date_end" class="form-control flatpickr"
                                               placeholder="To" value="{{ request('signup_date_end') }}" style="width:50%;">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-2">
                            <div class="col-md-12 d-flex">
                                <button type="submit" class="btn btn-primary mr-2">
                                    <i class="fa fa-search"></i> Filter
                                </button>
                                <a href="{{ route('admin.artist.report') }}" class="btn btn-secondary">
                                    <i class="fa fa-refresh"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- ✅ TABLE -->
               <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                         <thead>
                              <tr>
                                   <th>Artist Name</th>
                                   <th>Email</th>
                                   <th>Phone</th>
                                   <th>Sign Up Date</th>
                                   <th>Sales Rep</th>
                                   <th>Tier Level</th>
                                   <th>City</th>
                                   <th>State</th>
                                   <th>CC Charge</th>
                              </tr>
                         </thead>
                         <tbody>
                              @forelse($artists as $artist)
                              <tr>
                                   <td>{{ $artist->name }}</td>
                                   <td>{{ $artist->email }}</td>
                                   <td>
                                        @php
                                             $phone = $artist->phone;
                                             $formattedPhone = !empty($phone) ? sprintf("(%s) %s-%s", substr($phone, 0, 3), substr($phone, 3, 3), substr($phone, 6, 4)) : 'N/A';
                                        @endphp
                                        {{ $formattedPhone }}
                                   </td>
                                   <td>{{ $artist->created_at ? $artist->created_at->format('m/d/Y') : 'N/A' }}</td>
                                   <td>{{ $artist->createdBy ? ($artist->createdBy->name ?? $artist->createdBy->email) : 'Admin' }}</td>
                                   <td>
                                        @if($artist->subscription && $artist->subscription->is_plan_active == 1)
                                        {{ $artist->subscription->plan_name ?? $artist->subscription->subscription_plan }}
                                        @else
                                        0
                                        @endif
                                   </td>
                                   <td>{{ $artist->city ?? 'N/A' }}</td>
                                   <td>{{ $artist->state ?? 'N/A' }}</td>
                                   <td>
                                   {{ number_format($artist->artistData->cc_fees_percentage ?? 0, 2) }}
                                   </td>
                              </tr>
                                @empty
                                <tr>
                                    <td colspan="9" style="text-align: center !important;">No artists found.</td>
                                </tr>
                                @endforelse
                         </tbody>
                    </table>
               </div>

                <!-- ✅ PAGINATION -->
                <div class="mt-3">
                    {{ $artists->appends(request()->query())->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        // ✅ Independent Flatpickr setup
        flatpickr("#signup_date_start", {
            dateFormat: "m/d/Y",
            allowInput: true
        });

        flatpickr("#signup_date_end", {
            dateFormat: "m/d/Y",
            allowInput: true
        });
    });
</script>
@endsection