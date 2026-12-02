<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Artist | Reset Password</title>

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/images/favicon.ico') }}">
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

    <style>
        .password-container {
            position: relative;
        }
        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #777;
        }
        .toggle-password:hover {
            color: #333;
        }
        .artist-login-link {
            text-align: center;
            margin-top: 15px;
        }
        .artist-login-link a {
            color: #007bff;
            text-decoration: none;
        }
        .artist-login-link a:hover {
            text-decoration: underline;
        }

        /* Loader Styles */
        .spinner-custom {
            display: inline-block;
            width: 16px;
            height: 16px;
            vertical-align: middle;
            border: 2px solid #ffffff;
            border-right-color: transparent;
            border-radius: 50%;
            animation: spinner-rotate 0.75s linear infinite;
            margin-right: 8px;
        }

        @keyframes spinner-rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        #resetBtn:disabled {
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
</head>

<body class="bg-primary">

    <div class="unix-login">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="login-content">
                        <div class="login-form">
                            <h4>Reset New Password</h4>
                            @if (Session::has('msg'))
                                <p class="alert alert-danger">{{ Session::get('msg') }}</p>
                            @endif
                            <form method="POST" action="{{ route('artistResetPassword.store') }}">
                                @csrf

                                <div class="form-group">
                                    <label>New Password</label>
                                    <div class="password-container">
                                        <input type="password" name="password" id="password" class="form-control" placeholder="New Password">
                                        <i class="toggle-password fa fa-eye" id="togglePassword"></i>
                                    </div>
                                    @error('password')
                                        <span class="text-danger" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label>Confirm Password</label>
                                    <div class="password-container">
                                        <input type="password" name="password_confirmation" id="password-confirm" class="form-control" placeholder="Confirm Password">
                                        <i class="toggle-password fa fa-eye" id="togglePasswordConfirm"></i>
                                    </div>
                                </div>

                                <input type="hidden" name="code" value="{{ $code }}">

                                <!-- Submit Button with Loader -->
                                <button type="submit" id="resetBtn" class="btn btn-primary btn-flat m-b-30 m-t-30">
                                    <span class="btn-text">Submit</span>
                                    <span class="btn-loading" style="display:none;">
                                        <span class="spinner-custom" role="status" aria-hidden="true"></span>
                                        Processing...
                                    </span>
                                </button>

                                <!-- Artist Login Link -->
                                <div class="artist-login-link">
                                    <p>Are you an artist? <a href="{{ route('artistLogin') }}">Artist Login</a></p>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Toggle Password
            const togglePassword = document.querySelector('#togglePassword');
            const password = document.querySelector('#password');

            togglePassword.addEventListener('click', function() {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                this.classList.toggle('fa-eye-slash');
                this.classList.toggle('fa-eye');
            });

            // Toggle Password Confirm
            const togglePasswordConfirm = document.querySelector('#togglePasswordConfirm');
            const passwordConfirm = document.querySelector('#password-confirm');

            togglePasswordConfirm.addEventListener('click', function() {
                const type = passwordConfirm.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordConfirm.setAttribute('type', type);
                this.classList.toggle('fa-eye-slash');
                this.classList.toggle('fa-eye');
            });

            // Reset Button Loader
            const resetForm = document.querySelector('form');
            const resetBtn = document.getElementById('resetBtn');

            if (resetForm && resetBtn) {
                resetForm.addEventListener('submit', function() {
                    const btnText = resetBtn.querySelector('.btn-text');
                    const btnLoading = resetBtn.querySelector('.btn-loading');

                    resetBtn.disabled = true;
                    btnText.classList.add('hide');
                    btnLoading.classList.add('show');
                });
            }
        });
    </script>

</body>

</html>