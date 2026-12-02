<div class="header">
    <div class="container-fluid">
        <div class="d-flex align-items-center justify-content-between">
            <div class="float-left d-flex align-items-center searchinputmainDiv">
                <div class="hamburger sidebar-toggle position-static">
                    <span class="line"></span>
                    <span class="line"></span>
                    <span class="line"></span>
                </div>
                {{-- <div class="searchinput">
                    <span class="inputiconspan">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path d="M21 21L15 15M3 10C3 10.9193 3.18106 11.8295 3.53284 12.6788C3.88463 13.5281 4.40024 14.2997 5.05025 14.9497C5.70026 15.5998 6.47194 16.1154 7.32122 16.4672C8.1705 16.8189 9.08075 17 10 17C10.9193 17 11.8295 16.8189 12.6788 16.4672C13.5281 16.1154 14.2997 15.5998 14.9497 14.9497C15.5998 14.2997 16.1154 13.5281 16.4672 12.6788C16.8189 11.8295 17 10.9193 17 10C17 9.08075 16.8189 8.1705 16.4672 7.32122C16.1154 6.47194 15.5998 5.70026 14.9497 5.05025C14.2997 4.40024 13.5281 3.88463 12.6788 3.53284C11.8295 3.18106 10.9193 3 10 3C9.08075 3 8.1705 3.18106 7.32122 3.53284C6.47194 3.88463 5.70026 4.40024 5.05025 5.05025C4.40024 5.70026 3.88463 6.47194 3.53284 7.32122C3.18106 8.1705 3 9.08075 3 10Z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg></span>
                    <input class="form-control" type="text" placeholder="Search">
                </div> --}}
            </div>
            <div class="float-right d-flex align-items-center ml-2">
                <div class="dropdown position-relative ntf-popup">
                    <button class="ntf-icon d-flex" type="button" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="23" viewBox="0 0 20 23" fill="none">
                                    <path d="M6.625 17.3333V18.5C6.625 19.4283 6.98058 20.3185 7.61351 20.9749C8.24645 21.6313 9.10489 22 10 22C10.8951 22 11.7536 21.6313 12.3865 20.9749C13.0194 20.3185 13.375 19.4283 13.375 18.5V17.3333M7.75 3.33333C7.75 2.71449 7.98705 2.121 8.40901 1.68342C8.83097 1.24583 9.40326 1 10 1C10.5967 1 11.169 1.24583 11.591 1.68342C12.0129 2.121 12.25 2.71449 12.25 3.33333C13.542 3.96687 14.6433 4.95305 15.4361 6.18618C16.2288 7.41932 16.683 8.85292 16.75 10.3333V13.8333C16.8347 14.5587 17.0824 15.2532 17.4732 15.8611C17.864 16.4691 18.3869 16.9733 19 17.3333H1C1.61306 16.9733 2.13604 16.4691 2.52684 15.8611C2.91764 15.2532 3.16534 14.5587 3.25 13.8333V10.3333C3.31701 8.85292 3.77121 7.41932 4.56394 6.18618C5.35667 4.95305 6.45804 3.96687 7.75 3.33333Z" stroke="#637381" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <div class="ntf-count" id="notificationCount">0</div>
                            </button>
                    {{-- <button class="ntf-icon d-flex" type="button" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <svg xmlns="http://www.w3.org/2000/svg" width="30" height="33" viewBox="0 0 30 33" fill="none">
                            <path d="M11.5 4.41667C11.5 3.51051 11.8687 2.64147 12.5251 2.00072C13.1815 1.35997 14.0717 1 15 1C15.9283 1 16.8185 1.35997 17.4749 2.00072C18.1313 2.64147 18.5 3.51051 18.5 4.41667C20.5097 5.34434 22.223 6.78839 23.4561 8.59405C24.6892 10.3997 25.3958 12.4989 25.5 14.6667V19.7917C25.6317 20.8537 26.017 21.8708 26.6249 22.761C27.2328 23.6511 28.0464 24.3895 29 24.9167H1C1.95364 24.3895 2.76717 23.6511 3.37508 22.761C3.98299 21.8708 4.3683 20.8537 4.5 19.7917V14.6667C4.60423 12.4989 5.31078 10.3997 6.54391 8.59405C7.77705 6.78839 9.49028 5.34434 11.5 4.41667Z" fill="#D9D9D9" fill-opacity="0.32" />
                            <path d="M9.75 24.9167V26.625C9.75 27.9842 10.3031 29.2878 11.2877 30.2489C12.2723 31.21 13.6076 31.75 15 31.75C16.3924 31.75 17.7277 31.21 18.7123 30.2489C19.6969 29.2878 20.25 27.9842 20.25 26.625V24.9167" fill="#D9D9D9" fill-opacity="0.32" />
                            <path d="M9.75 24.9167V26.625C9.75 27.9842 10.3031 29.2878 11.2877 30.2489C12.2723 31.21 13.6076 31.75 15 31.75C16.3924 31.75 17.7277 31.21 18.7123 30.2489C19.6969 29.2878 20.25 27.9842 20.25 26.625V24.9167M11.5 4.41667C11.5 3.51051 11.8687 2.64147 12.5251 2.00072C13.1815 1.35997 14.0717 1 15 1C15.9283 1 16.8185 1.35997 17.4749 2.00072C18.1313 2.64147 18.5 3.51051 18.5 4.41667C20.5097 5.34434 22.223 6.78839 23.4561 8.59405C24.6892 10.3997 25.3958 12.4989 25.5 14.6667V19.7917C25.6317 20.8537 26.017 21.8708 26.6249 22.761C27.2328 23.6511 28.0464 24.3895 29 24.9167H1C1.95364 24.3895 2.76717 23.6511 3.37508 22.761C3.98299 21.8708 4.3683 20.8537 4.5 19.7917V14.6667C4.60423 12.4989 5.31078 10.3997 6.54391 8.59405C7.77705 6.78839 9.49028 5.34434 11.5 4.41667Z" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div class="ntf-count"></div>
                    </button> --}}
                    <div class="dropdown-menu ntf-popup-model" aria-labelledby="dropdownMenuButton">
                        <div class="ntf-head d-flex align-items-center justify-content-between">
                            <div class="ntf-heading">Notification <span id="notificationCountText">(0)</span></div>
                            <div class="custom-control custom-switch ml-3">
                                <input type="checkbox" class="custom-control-input" id="showUnreadToggle">
                                <label class="custom-control-label ms-2" for="showUnreadToggle">Only show unread</label>
                            </div>
                        </div>
                        <div class="notifications-navbar">
                            <ul class="ntf-list" id="notificationList">
                                <!-- Notifications will be loaded here via AJAX -->
                            </ul>
                        </div>
                        <div class="popop-footer d-flex">
                            <button class="btn btn-secondary cancel w-100">Cancel</button>
                            <a href="{{ route('customer.notifications') }}" class="btn primary-btn w-100">View All</a>
                        </div>
                    </div>
                </div>
                <div class="dropdown dib ml-2 ml-lg-4 pl-1">

                    <div class="header-icon dropdown">

                        <div class="user-avatar" data-toggle="dropdown"
                            aria-expanded="false">
                            @if (!empty(Auth::guard('customers')->user()->profile_image) && File::exists(public_path('storage/ProfileImage/' . Auth::guard('customers')->user()->profile_image)))
                            <img class="profileimg" width="45" height="45"
                                src="{{ asset('storage/ProfileImage/' . Auth::guard('customers')->user()->profile_image) }}" alt="">
                            @else
                            <img ass="profileimg" width="45" height="45"
                                src="{{ asset('assets/images/dashboard/profile.png') }}" alt="">
                            @endif
                            <!-- <img class="profileimg" width="45" height="45" src="/assets/images/dashboard/profile.png" alt="Logo"> -->
                            <span>{{ Auth::guard('customers')->check() ? Auth::guard('customers')->user()->name :'' }}</span>
                            <i class="ti-angle-down f-s-10"></i>
                        </div>
                        <div class="dropdown-menu dropdown-content-body">
                            <div class="">
                                <ul>

                                    <li>
                                        <a href="{{ route('customer.logout')}}">
                                            <i class="ti-power-off"></i>
                                            <span>Logout</span>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>