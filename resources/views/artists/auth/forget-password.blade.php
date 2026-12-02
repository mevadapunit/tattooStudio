<!DOCTYPE html>
<html lang="en">
<style>
/* Custom spinner for Bootstrap 3 */
.spinner-custom {
    display: inline-block !important;
    width: 16px;
    height: 16px;
    vertical-align: middle;
    border: 2px solid #ffffff;
    border-right-color: transparent;
    border-radius: 50%;
    animation: spinner-rotate 0.75s linear infinite;
    margin-right: 8px;
}

.spinner-custom-sm {
    width: 14px;
    height: 14px;
    border-width: 2px;
}

@keyframes spinner-rotate {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

#submitBtn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.btn-text {
    display: inline;
}

.btn-loading {
    display: none;
}

.btn-loading.show {
    display: inline-block !important;
}

.btn-text.hide {
    display: none !important;
}
</style>
<head>
    <!-- Include the timezone script component -->

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>TattooMe | Artist Forgot Password</title>

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/images/favicon.ico') }}">
    {{-- <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/images/favicon-32x32.png') }}"> --}}

    {{-- <link rel="shortcut icon" href="http://placehold.it/64.png/000/fff"> --}}
    <link rel="apple-touch-icon" sizes="144x144" href="http://placehold.it/144.png/000/fff">
    <link rel="apple-touch-icon" sizes="114x114" href="http://placehold.it/114.png/000/fff">
    <link rel="apple-touch-icon" sizes="72x72" href="http://placehold.it/72.png/000/fff">
    <link rel="apple-touch-icon" sizes="57x57" href="http://placehold.it/57.png/000/fff">

    <!-- Styles -->
    <link href="{{ asset('admin-asset/css/lib/font-awesome.min.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-asset/css/lib/themify-icons.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-asset/css/lib/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-asset/css/lib/helper.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-asset/css/style.css') }}" rel="stylesheet">

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body class="bg-primary">

    <div class="unix-login">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="login-content">
                        <div class="login-form">
                            <h4>Forgot Password</h4>
                            @if (Session::has('msg'))
                                <p class="alert alert-danger">{{ Session::get('msg') }}</p>
                            @endif
                            <form method="POST" action="{{ route('artists.checkEmail') }}" id="forgotPasswordForm" onsubmit="return validateEmailOnSubmit()">
                                @csrf

                                <div class="form-group">
                                    <label>Email address</label>
                                    <input type="email" name="email" id="email" value="{{ old('email') }}" autofocus class="form-control" placeholder="Email">
                                    <span class="text-danger" id="emailError" role="alert"></span>
                                    @error('email')
                                        <span class="text-danger" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>

                                <button type="submit" class="btn btn-primary btn-flat m-b-30 m-t-30" id="submitBtn">
                                    <span class="btn-text">Submit</span>
                                    <span class="btn-loading">
                                        <span class="spinner-custom spinner-custom-sm" role="status" aria-hidden="true"></span> Submitting...
                                    </span>
                                </button>
                                <center><span style="color:blue;">Already have account?</span><a href="{{ route('artistLogin') }}"> Sign In</a></center>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    $(document).ready(function() {
        // Function to validate email on blur
        $('#email').on('blur', function() {
            var email = $(this).val();
            if (email) {
                $.ajax({
                    url: "{{ route('customer.email') }}",
                    method: "POST",
                    data: {
                        email: email,
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        if (!response.exists) {
                            $('#emailError').text('This email does not exist.');
                        } else {
                            $('#emailError').text('');
                        }
                    },
                    error: function(xhr) {
                        console.error("Error checking email:", xhr.responseText);
                        $('#emailError').text('An error occurred. Please try again.');
                    }
                });
            }
        });

        // Form submit with loader
        $('#forgotPasswordForm').on('submit', function(e) {
            e.preventDefault();

            const submitBtn = document.getElementById('submitBtn');
            const btnText = submitBtn.querySelector('.btn-text');
            const btnLoading = submitBtn.querySelector('.btn-loading');

            var email = $('#email').val();
            $('#emailError').text('');

            if (!email) {
                $('#emailError').text('Email is required.');
                return false;
            }

            // ✅ SHOW LOADER
            submitBtn.disabled = true;
            btnText.classList.add('hide');
            btnLoading.classList.add('show');

            // Check if email exists
            $.ajax({
                url: "{{ route('customer.email') }}",
                method: "POST",
                data: {
                    email: email,
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    if (!response.exists) {
                        // ✅ HIDE LOADER ON ERROR
                        submitBtn.disabled = false;
                        btnText.classList.remove('hide');
                        btnLoading.classList.remove('show');
                        $('#emailError').text('This email does not exist.');
                    } else {
                        // Email exists, submit the form
                        $('#forgotPasswordForm')[0].submit();
                    }
                },
                error: function(xhr) {
                    // ✅ HIDE LOADER ON ERROR
                    submitBtn.disabled = false;
                    btnText.classList.remove('hide');
                    btnLoading.classList.remove('show');
                    console.error("Error checking email:", xhr.responseText);
                    $('#emailError').text('An error occurred. Please try again.');
                }
            });
        });
    });
</script>
</body>
</html>
