<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Access\AuthorizationException;
use App\Services\Contracts\ForgotPasswordService as ForgotPasswordServiceContract;
use App\Services\Contracts\OtpService as OtpServiceContract;
use Illuminate\Auth\Events\PasswordReset;
use App\Requests\{RequestPasswordResetLinkRequest, ResetPasswordRequest, ResetPasswordViaLinkRequest};
use App\Traits\{ Loggable, ApiJsonResponse };
use Hash;
use Str;


class ForgotPasswordController extends Controller
{
    use Loggable, ApiJsonResponse;

    protected $forgotPasswordService;
    protected $otpService;

    /**
     * Inject ForgotPasswordServiceContract, OtpServiceContract via constructor.
     * @param \App\Services\Contracts\ForgotPasswordService $forgotPasswordService
     * @param \App\Services\Contracts\OtpServiceContract $otpService
    */
    public function __construct(
        ForgotPasswordServiceContract $forgotPasswordService, 
        OtpServiceContract $otpService
    )
    {
        $this->forgotPasswordService = $forgotPasswordService;
        $this->otpService = $otpService;
    }

    /**
     * Handle forgot password request.
     * @param \App\Http\Requests\RequestPasswordResetLinkRequest  $request
     *
     * @return \Illuminate\Http\JsonResponse
     * 
     * @throws \Exception unexpected error
     */
    public function request(RequestPasswordResetLinkRequest $request): JsonResponse
    {
        try {
            $validData = $request->validated();

            $status = Password::sendResetLink(['email' => $validData['email']]);

            if($status === Password::RESET_LINK_SENT || $status === Password::INVALID_USER){
                return $this->successResponse(__('validationMessages.reset_link_sent_successfully') ?? 'Sent successfully');
            }

            if ($status === Password::RESET_THROTTLED) {
                return $this->errorResponse('Please wait before requesting another reset link.',
                    ['error' => __($status)
                ], 429);
            }

            return $this->errorResponse(__('validationMessages.something_went_wrong'), [
                'error' => __($status)
            ], 400);

        } catch (\Exception $e) {
            $this->logException($e, __('validationMessages.forget_password_api_failed'));

            return $this->errorResponse(__('validationMessages.something_went_wrong'), [
                'error' => $e->getMessage()
            ], 500);
            
        }
    }

    /**
     * Handle reset password.
     * @param \App\Http\Requests\ResetPasswordRequest  $request
     *
     * @return \Illuminate\Http\JsonResponse
     * 
     * @throws \Illuminate\Auth\Access\AuthorizationException
     * @throws \Exception unexpected error
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        try {
            $validData = $request->validated();
            $this->forgotPasswordService->resetPassword(
                $validData['email'],
                $validData['password'],
                $validData['otp_session_token']
            );

            return $this->successResponse(__('validationMessages.passwsord_change_successfully'));

        } catch (AuthorizationException $e) {
            return $this->errorResponse(__('validationMessages.something_went_wrong'),[
                'error' => $e->getMessage()
            ], 403);

        } catch (\Exception $e) {
            $this->logException($e, __('validationMessages.otp_resend_api_failed'));

            return $this->errorResponse(__('validationMessages.something_went_wrong'), [
                'error' => $e->getMessage()
            ], 500);
            
        }
    }

    /**
     * Handle reset password.
     * @param \App\Http\Requests\ResetPasswordViaLinkRequest $request
     *
     * @return \Illuminate\Http\JsonResponse
     * 
     * @throws \Exception unexpected error
     */
    public function resetPasswordViaLink(ResetPasswordViaLinkRequest $request): JsonResponse
    {
        try {
            $validData = $request->validated();

            $status = Password::reset(
                [
                    'email' => $validData['email'],
                    'token' => $validData['token'],
                    'password' => $validData['password'],
                    'password_confirmation' => $validData['password_confirmation'],
                ],
                function ($user, string $password) {
                    $user->forceFill([
                        'password' => Hash::make($password),
                        'remember_token' => Str::random(60),
                    ])->save();

                    event(new PasswordReset($user));
                }
            );

            if ($status === Password::PASSWORD_RESET) {
                return $this->successResponse(__('validationMessages.passwsord_change_successfully'));
            }

            return $this->errorResponse('Invalid or expired password reset link.', [
                'error' => __($status)
            ], 422);

        } catch (\Exception $e) {
            $this->logException($e, 'Password reset via link failed');

            return $this->errorResponse(__('validationMessages.something_went_wrong'),[
                'error' => 'Unable to reset password.'
            ], 500);
        }
    }
}
