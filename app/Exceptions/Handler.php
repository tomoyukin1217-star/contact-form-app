<?php

namespace App\Exceptions;

use App\Models\Contact;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * セッションに保存しない入力項目
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * 例外処理の登録
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // お問い合わせAPIの404エラー
        $this->renderable(function (NotFoundHttpException $e, Request $request) {
            $previous = $e->getPrevious();

            if (
                $request->is('api/v1/contacts/*')
                && $previous instanceof ModelNotFoundException
                && $previous->getModel() === Contact::class
            ) {
                return response()->json([
                    'error' => 'お問い合わせが見つかりませんでした。',
                ], 404);
            }
        });
    }

    /**
     * お問い合わせAPIではJSON形式でエラーを返却
     */
    protected function shouldReturnJson($request, Throwable $e)
    {
        return $request->is(
            'api/v1/contacts',
            'api/v1/contacts/*'
        ) || parent::shouldReturnJson($request, $e);
    }
}
