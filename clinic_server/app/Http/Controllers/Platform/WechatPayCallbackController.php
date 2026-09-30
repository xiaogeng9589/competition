<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\Platform\CommercialService;
use App\Services\Platform\WechatPayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WechatPayCallbackController extends Controller
{
    public function __construct(
        private readonly WechatPayService $wechatPay,
        private readonly CommercialService $commercial,
    ) {}

    public function payment(Request $request): JsonResponse
    {
        $body = $request->getContent();
        if (! $this->wechatPay->verifyNotification(
            (string) $request->header('Wechatpay-Timestamp'),
            (string) $request->header('Wechatpay-Nonce'),
            $body,
            (string) $request->header('Wechatpay-Signature'),
        )) {
            return response()->json(['code' => 'FAIL', 'message' => '签名验证失败'], 401);
        }

        $this->commercial->markWechatPaid($this->wechatPay->decryptNotification($request->json()->all()));

        return response()->json(['code' => 'SUCCESS', 'message' => '成功']);
    }
}
