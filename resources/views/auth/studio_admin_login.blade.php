<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>TattooMe | Studio Admin Login</title>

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
        /*Loader Styles */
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

        #loginBtn:disabled {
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
                        <div class="login-logo">
                            <a href="javascript:void(0)"><span>TattooMe - Artist Studio</span></a>
                        </div>
                        <div class="login-form">
                            <h4>Studio Admin Login</h4>
                            <p class="text-muted" style="margin-top:-10px;">Sign in with the artist's Shop/Studio Email and the Studio Admin Password the artist created for you.</p>
                            @if (Session::has('msg'))
                                <p class="alert alert-danger">{{ Session::get('msg') }}</p>
                            @endif
                            <form method="POST" action="{{ route('studioAdmin.login') }}">
                                @csrf
                                <div class="form-group">
                                    <label>Shop/Studio Email</label>
                                    <input type="email" name="email" value="{{ old('email') }}" required
                                        autocomplete="email" autofocus class="form-control" placeholder="Shop/Studio Email">
                                    @error('email')
                                        <span class="text-danger" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                                <div class="form-group">
                                    <label>Studio Admin Password</label>
                                    <div class="input-group" style="position: relative;">
                                        <input type="password" id="passwordField" name="password" class="form-control" placeholder="Studio Admin Password" required>
                                        <span class="input-group-addon" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); cursor: pointer; z-index: 10;">
                                            <i id="togglePassword" class="fa fa-eye" style="font-size: 18px; color: #999;"></i>
                                        </span>
                                    </div>
                                    @error('password')
                                        <span class="text-danger" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>

                                <!--Submit Button with Loader -->
                                <button type="submit" id="loginBtn" class="btn btn-primary btn-flat m-b-30 m-t-30">
                                    <span class="btn-text">Sign in</span>
                                    <span class="btn-loading" style="display:none;">
                                        <span class="spinner-custom" role="status" aria-hidden="true"></span>
                                        Signing in...
                                    </span>
                                </button>
                                <p class="text-muted" style="font-size:13px;">Forgot the password? Ask the artist to set a new one in their profile.</p>

                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            //Password Toggle
            const togglePassword = document.getElementById('togglePassword');
            const passwordField = document.getElementById('passwordField');

            togglePassword.addEventListener('click', function() {
                const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordField.setAttribute('type', type);
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });

            //Login Button Loader
            const loginForm = document.querySelector('form');
            const loginBtn = document.getElementById('loginBtn');

            if (loginForm && loginBtn) {
                loginForm.addEventListener('submit', function() {
                    const btnText = loginBtn.querySelector('.btn-text');
                    const btnLoading = loginBtn.querySelector('.btn-loading');

                    loginBtn.disabled = true;
                    btnText.classList.add('hide');
                    btnLoading.classList.add('show');
                });
            }
        });
    </script>

</body>

</html>