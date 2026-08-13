<?php

namespace App\Providers;

use App\Actions\Fortify\AttemptToAuthenticate as AppAttemptToAuthenticate;
use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Requests\Auth\LoginRequest as AppLoginRequest;
use App\Http\Requests\Auth\SendPasswordResetLinkRequest as AppSendPasswordResetLinkRequest;
use App\Http\Responses\Auth\FailedPasswordConfirmationResponse as AppFailedPasswordConfirmationResponse;
use App\Http\Responses\Auth\FailedPasswordResetResponse as AppFailedPasswordResetResponse;
use App\Http\Responses\Auth\LoginResponse as AppLoginResponse;
use App\Http\Responses\Auth\PasswordConfirmedResponse as AppPasswordConfirmedResponse;
use App\Http\Responses\Auth\PasswordResetLinkResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\AttemptToAuthenticate as FortifyAttemptToAuthenticate;
use Laravel\Fortify\Contracts\FailedPasswordConfirmationResponse as FortifyFailedPasswordConfirmationResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetResponse as FortifyFailedPasswordResetResponse;
use Laravel\Fortify\Contracts\LoginResponse as FortifyLoginResponse;
use Laravel\Fortify\Contracts\PasswordConfirmedResponse as FortifyPasswordConfirmedResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;
use Laravel\Fortify\Http\Requests\SendPasswordResetLinkRequest as FortifySendPasswordResetLinkRequest;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Fortifyの標準処理をReact向けのRequest・Action・Responseへ差し替える。
     */
    public function register(): void
    {
        $this->app->bind(FortifyLoginRequest::class, AppLoginRequest::class);
        $this->app->bind(FortifySendPasswordResetLinkRequest::class, AppSendPasswordResetLinkRequest::class);
        $this->app->bind(FortifyAttemptToAuthenticate::class, AppAttemptToAuthenticate::class);
        $this->app->bind(FortifyFailedPasswordResetResponse::class, AppFailedPasswordResetResponse::class);
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, PasswordResetLinkResponse::class);
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkResponse::class);
        $this->app->bind(FortifyPasswordConfirmedResponse::class, AppPasswordConfirmedResponse::class);
        $this->app->bind(FortifyLoginResponse::class, AppLoginResponse::class);
        $this->app->bind(FortifyFailedPasswordConfirmationResponse::class, AppFailedPasswordConfirmationResponse::class);
    }

    /**
     * Fortifyで使用するAction・画面・レート制限を設定する。
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * ユーザー情報を変更するFortify Actionを設定する。
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
    }

    /**
     * Fortifyの画面ルートからReact共通Viewを返すよう設定する。
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('app'));
        Fortify::confirmPasswordView(fn () => view('app'));
        Fortify::registerView(fn () => view('app'));
        Fortify::resetPasswordView(fn () => view('app'));
        Fortify::requestPasswordResetLinkView(fn () => view('app'));
    }

    /**
     * メールアドレスとIPアドレスの組み合わせでログイン試行を制限する。
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}
