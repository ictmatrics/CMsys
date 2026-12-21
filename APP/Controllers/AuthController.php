<?php

declare(strict_types=1);

namespace App\Controllers;

use System\Config\Controller;
use App\Models\UserModel;
use App\Models\OptionModel;
use App\Models\ExtensionModel;

class AuthController extends Controller
{
    private UserModel $userModel;
    private OptionModel $optionModel;

    public function __construct()
    {
        if (!file_exists(APPPATH . '.env')) {
            redirect('install');
            exit();
        }

        if (file_exists(APPPATH . 'Helpers/shortcode_helper.php')) {
            require_once APPPATH . 'Helpers/shortcode_helper.php';
        }
        $this->userModel = new UserModel();
        $this->optionModel = new OptionModel();
        boot_active_modules();
        (new ExtensionModel())->bootActiveModules();
    }

    public function login(): void
    {
        if (isset($_SESSION['ICTM_Auth'])) {
            redirect('admin/dashboard');
            exit();
        }

        $captchaHtml = function_exists('apply_filters')
            ? (string)apply_filters('cmsys_login_captcha_html', '')
            : '';

        $siteTitle = 'CMsys';
        $siteLogo = '';
        $siteFavicon = '';
        try {
            $siteTitle = (string)$this->optionModel->getOption('site_title', 'CMsys');
            $siteLogo = (string)$this->optionModel->getOption('site_logo', '');
            $siteFavicon = (string)$this->optionModel->getOption('site_favicon', '');
        } catch (\Throwable $e) {
            // Fallback to defaults if options table is unavailable
        }

        echo $this->view('login', [
            'captcha_html' => $captchaHtml,
            'site_title' => $siteTitle,
            'site_logo' => $siteLogo,
            'site_favicon' => $siteFavicon,
        ]);
    }

    public function doLogin(): void
    {
        if (!csrf_validate()) {
            flash('error_msg', 'Security token expired. Please refresh and try again.', 'alert alert-danger');
            redirect('login');
            exit();
        }

        $captchaToken = input('captcha_token');
        $captchaCode = input('captcha_code');
        $captchaValid = function_exists('apply_filters')
            ? (bool)apply_filters('cmsys_verify_login_captcha', true, $captchaToken, $captchaCode)
            : true;

        if (!$captchaValid) {
            flash('error_msg', 'Invalid or expired CAPTCHA verification code!', 'alert alert-danger');
            redirect('login');
            exit();
        }

        $username = input('username');
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            flash('error_msg', 'Both username and password are required!', 'alert alert-danger');
            redirect('login');
            exit();
        }

        $user = $this->userModel->authenticate($username, $password);

        if ($user) {
            if (session_status() === PHP_SESSION_ACTIVE) {
                @session_regenerate_id(true);
            }
            $_SESSION['ICTM_Auth'] = [
                'user_id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
            ];

            if ($user->role === 'subscriber') {
                redirect('');
            } else {
                redirect('admin/dashboard');
            }
            exit();
        } else {
            flash('error_msg', 'Invalid username or password!', 'alert alert-danger');
            redirect('login');
            exit();
        }
    }

    public function logout(): void
    {
        unset($_SESSION['ICTM_Auth']);
        session_destroy();
        redirect('login');
        exit();
    }
}
