<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <!-- Include the timezone script component -->

    <!-- <meta charset="utf-8"> -->
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- theme meta -->
    <meta name="theme-name" content="focus" />
    <title>@yield('title')</title>

    <!-- ================= Favicon ================== -->
    <!-- Standard -->
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/images/favicon.ico') }}">
    {{-- <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/images/favicon-32x32.png') }}"> --}}

    <link rel="icon" type="image/x-icon" href="{{ asset('assets/images/favicon.ico') }}">
    {{-- <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/images/favicon-32x32.png') }}"> --}}

    {{-- <link rel="shortcut icon" href="http://placehold.it/64.png/000/fff"> --}}
    <!-- Retina iPad Touch Icon-->
    <link rel="apple-touch-icon" sizes="144x144" href="http://placehold.it/144.png/000/fff">
    <!-- Retina iPhone Touch Icon-->
    <link rel="apple-touch-icon" sizes="114x114" href="http://placehold.it/114.png/000/fff">
    <!-- Standard iPad Touch Icon-->
    <link rel="apple-touch-icon" sizes="72x72" href="http://placehold.it/72.png/000/fff">
    <!-- Standard iPhone Touch Icon-->
    <link rel="apple-touch-icon" sizes="57x57" href="http://placehold.it/57.png/000/fff">
    <!-- Styles -->

    <link href="{{ asset('customer-asset/css/lib/font-awesome.min.css') }}" rel="stylesheet">
    <link href="{{ asset('customer-asset/css/lib/themify-icons.css') }}" rel="stylesheet">

    <link href="{{ asset('customer-asset/css/lib/menubar/sidebar.css') }}" rel="stylesheet">
    <link href="{{ asset('customer-asset/css/lib/bootstrap.min.css') }}" rel="stylesheet">

    <!-- Select2 CSS -->
    <link href="{{ asset('customer-asset/css/lib/select2/select2.min.css') }}" rel="stylesheet">
    <!-- <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" /> -->

    <!-- <link href="{{ asset('customer-asset/css/style.css') }}" rel="stylesheet"> -->
    <link href="{{ asset('customer-asset/css/style.css') }}?v={{ time() }}" rel="stylesheet">
    <!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> -->

    @yield('custom-css')
    <style>

    </style>
</head>

<body>
    {{-- ===== sidebar ===== --}}
    @include('customers.layouts.left-sidebar')

    {{-- ===== HEADER ===== --}}
    @include('customers.layouts.top-navbar')


    <div class="content-wrap">
        <div class="main dashboard-layout" style="grid-template-columns: none;">
            @yield('content')
        </div>
    </div>
    {{-- ===== Footer ===== --}}
    @include('customers.layouts.footer')
    <!-- jquery vendor -->
    <script src="{{ asset('customer-asset/js/lib/jquery.min.js') }}"></script>
    <script src="{{ asset('customer-asset/js/lib/jquery.nanoscroller.min.js') }}"></script>
    <!-- nano scroller -->
    <script src="{{ asset('customer-asset/js/lib/menubar/sidebar.js') }}"></script>
    <script src="{{ asset('customer-asset/js/lib/preloader/pace.min.js') }}"></script>
    <!-- sidebar -->

    <script src="{{ asset('customer-asset/js/lib/bootstrap.min.js') }}"></script>
    <script src="{{ asset('customer-asset/js/scripts.js') }}"></script>
    <!-- bootstrap -->
    <script src="{{ asset('customer-asset/js/lib/data-table/datatables.min.js') }}"></script>
    <script src="{{ asset('customer-asset/js/lib/data-table/datatables-init.js') }}"></script>
    <script src="{{ asset('customer-asset/js/lib//table-filter/filter-table.min.js') }}"></script>
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <!-- scripit init-->
    {{-- <script src="{{ asset('customer-asset/js/dashboard2.js') }}"></script> --}}
    <!-- Select2 JS -->
    <!-- <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script> -->
    <script src="{{ asset('customer-asset/js/lib/select2/select2.full.min.js') }}"></script>

    @yield('custom-js')
    <script>
        $('.show_confirm').click(function(event) {

            var form = $(this).closest("form");

            var name = $(this).data("name");

            //  alert(form);

            event.preventDefault();

            swal({

                    title: `Are you sure you want to delete this data?`,

                    text: "If you delete this, it will be gone forever.",

                    icon: "warning",

                    buttons: true,
                    dangerMode: true,

                })

                .then((willDelete) => {

                    if (willDelete) {

                        form.submit();

                    } else {

                        swal("Your data file is safe!");

                    }

                });

        });
    </script>

<script>


$(document).ready(function() {
    // Load notifications on page load
    loadNotifications();

    // Prevent dropdown from closing when clicking inside it
    $('.ntf-popup .dropdown-menu').on('click', function(e) {
        e.stopPropagation();
    });

    // Toggle unread notifications
    $('#showUnreadToggle').off('change').on('change', function() {
        loadNotifications();
    });

    // Load notifications via AJAX
    function loadNotifications() {
        let adminId = {{ Auth::guard('admins')->check() ? Auth::guard('admins')->user()->id : 'null' }};
        let userId = {{ Auth::guard('customers')->check() ? Auth::guard('customers')->user()->id : 'null' }};
        let artistId = {{ Auth::guard('artists')->check() ? Auth::guard('artists')->user()->id : 'null' }};
        let salesId = {{ Auth::guard('sales')->check() ? Auth::guard('sales')->user()->id : 'null' }};
        let showUnreadOnly = $('#showUnreadToggle').is(':checked');

        $.ajax({
            url: "{{ route('admin.notifications.get') }}",
            method: 'GET',
            data: { adminId:adminId, userId: userId, artistId: artistId, salesId: salesId, showUnreadOnly: showUnreadOnly },
            success: function(response) {
                let notifications = Object.values(response);
                let notificationList = $('#notificationList');
                notificationList.empty();
                if (notifications.length === 0) {
                    notificationList.append('<li class="no-notifications" style="display: block !important; width: 100% !important; text-align: center !important;">No notifications found</li>');
                } else {
                    notifications.forEach(function(notification) {
                        // Format Date to 05/02/2026
                        let dateObj = new Date(notification.created_at);
                        let day = String(dateObj.getDate()).padStart(2, '0');
                        let month = String(dateObj.getMonth() + 1).padStart(2, '0');
                        let year = dateObj.getFullYear();
                        //let formattedDate = `${day}/${month}/${year}`;
                        let formattedDate = `${month}/${day}/${year}`;
                        // Calculate "Time Ago"
                        let timeAgo = formatTimeAgo(notification.created_at);

                        let activeClass = notification.eRead == 0 ? 'active' : '';
                        let notificationItem = `
                            <li class="notification-item ${activeClass}" data-id="${notification.id}">
                                <div class="ntf-profile d-flex">
                                    <div>
                                        <h3 class="inner-title fw-normal mb-1">${notification.title}</h3>
                                        <p>${notification.message}</p>
                                    </div>
                                </div>
                                <div class="ntf-time d-flex align-items-center">
                                    <p>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                            <path d="M13.334 2.5V5.83333M6.66732 2.5V5.83333M3.33398 9.16667H16.6673M3.33398 5.83333C3.33398 5.39131 3.50958 4.96738 3.82214 4.65482C4.1347 4.34226 4.55862 4.16667 5.00065 4.16667H15.0007C15.4427 4.16667 15.8666 4.34226 16.1792 4.65482C16.4917 4.96738 16.6673 5.39131 16.6673 5.83333V15.8333C16.6673 16.2754 16.4917 16.6993 16.1792 17.0118C15.8666 17.3244 15.4427 17.5 15.0007 17.5H5.00065C4.55862 17.5 4.1347 17.3244 3.82214 17.0118C3.50958 16.6993 3.33398 16.2754 3.33398 15.8333V5.83333Z" stroke="#878787" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                            <path d="M9.16602 12H9.99935V14.5" stroke="#03a9f4" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                        </svg>
                                        <span>${formattedDate}</span>
                                    </p>
                                    <p>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                            <path d="M2.5 10C2.5 10.9849 2.69399 11.9602 3.0709 12.8701C3.44781 13.7801 4.00026 14.6069 4.6967 15.3033C5.39314 15.9997 6.21993 16.5522 7.12987 16.9291C8.03982 17.306 9.01509 17.5 10 17.5C10.9849 17.5 11.9602 17.306 12.8701 16.9291C13.7801 16.5522 14.6069 15.9997 15.3033 15.3033C15.9997 14.6069 16.5522 13.7801 16.9291 12.8701C17.306 11.9602 17.5 10.9849 17.5 10C17.5 8.01088 16.7098 6.10322 15.3033 4.6967C13.8968 3.29018 11.9891 2.5 10 2.5C8.01088 2.5 6.10322 3.29018 4.6967 4.6967C3.29018 6.10322 2.5 8.01088 2.5 10Z" stroke="#878787" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                            <path d="M10 5.83337V10L12.5 12.5" stroke="#03a9f4" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                        </svg>
                                        <span>${timeAgo}</span>
                                    </p>
                                </div>
                            </li>
                        `;
                        notificationList.append(notificationItem);
                    });
                }
                // Update UI Counters
                let unreadCount = notifications.filter(n => n.eRead == 0).length;
                $('#notificationCount').text(unreadCount);
                $('#notificationCountText').text(`(${notifications.length})`);
            }
        });
    }

    // Mark as Read on click
    // 4. Mark as Read on click - Using delegation on the parent container
    // We target #notificationList specifically to ensure the click reaches the LI
    $('#notificationList').on('click', 'li', function(e) {
        e.preventDefault();
        let $li = $(this);
        let notificationId = $li.data('id');

        if (!notificationId) return;

        $.ajax({
            url: "{{ route('admin.notifications.markAsRead', ['id' => '__ID__']) }}".replace('__ID__', notificationId),
            method: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            success: function(response) {
                if (response.success) {
                    //alert('Notification marked as read!');
                    // Instead of full reload, just remove active class or reload
                    loadNotifications();
                }
            },
            error: function() {
                alert('Error updating notification.');
            }
        });
    });

    // Cancel Button
    $('.cancel').on('click', function(e) {
        e.preventDefault();
        $('.ntf-popup').removeClass('show');
        $('.ntf-popup .dropdown-menu').removeClass('show');
    });

    // Helper function to calculate time ago
    function formatTimeAgo(dateString) {
        const now = new Date();
        const past = new Date(dateString);
        const diffInSeconds = Math.floor((now - past) / 1000);

        if (diffInSeconds < 60) return 'Just now';
        if (diffInSeconds < 3600) return Math.floor(diffInSeconds / 60) + ' min ago';
        if (diffInSeconds < 86400) return Math.floor(diffInSeconds / 3600) + ' hours ago';
        return Math.floor(diffInSeconds / 86400) + ' days ago';
    }
});

</script>

</body>

</html>