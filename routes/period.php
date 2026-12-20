<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Ycs77\NewebPay\Facades\NewebPay;

// 5. 信用卡定期定額委託

Route::prefix('/payment')->group(function () {

    // 5-1. 基本定期定額委託範例
    //
    // http://localhost:8000/payment/period/basic
    //
    // 4000-2211-1111-1111 (一次付清+分期付款)
    // 4003-5511-1111-1111 (紅利折抵)
    //
    // 每月 15 日扣款，共授權 12 期，立即執行委託金額授權
    Route::get('/period/basic', function () {
        return NewebPay::period()
            ->create()
            ->withOrder('Period'.time())
            ->withAmount(1050)
            ->withItemDescription('測試定期定額商品')
            ->withEmail('customer@example.com')
            ->monthly(15)
            ->times(12)
            ->startWithImmediateAuth()
            ->submit();
    });

    // 5-2. 測試 ReturnUrl (首次付款完成後返回商店網址)
    //
    // http://localhost:8000/payment/period/return
    Route::get('/period/return', function () {
        return NewebPay::period()
            ->create()
            ->withOrder('Period'.time())
            ->withAmount(1050)
            ->withItemDescription('測試定期定額商品')
            ->withEmail('customer@example.com')
            ->monthly(15)
            ->times(12)
            ->startWithImmediateAuth()
            ->withReturnUrl('/payment/period/return/callback')
            ->submit();
    });
    Route::post('/period/return/callback', function (Request $request) {
        $result = NewebPay::periodResult($request);
        return response()->json([
            'raw' => $result->toArray(),
            'status' => $result->status(),
            'message' => $result->message(),
            'merchantID' => $result->merchantID(),
            'orderNo' => $result->orderNo(),
            'periodNo' => $result->periodNo(),
            'periodType' => $result->periodType(),
            'periodAmount' => $result->periodAmount(),
            'authTimes' => $result->authTimes(),
            'dateArray' => $result->dateArray(),
            'tradeNo' => $result->tradeNo(),
            'cardNo' => $result->cardNo(),
            'authCode' => $result->authCode(),
            'respondCode' => $result->respondCode(),
            'authBank' => $result->authBank(),
            'authBankName' => $result->authBank()->label(),
            'paymentMethod' => $result->paymentMethod(),
            'paymentMethodName' => $result->paymentMethod()->label(),
        ]);
    });

    // 5-3. 測試 NotifyUrl (每期授權結果通知，以幕後方式回傳給商店)
    //
    // http://localhost:8000/payment/period/notify
    Route::get('/period/notify', function () {
        return NewebPay::period()
            ->create()
            ->withOrder('Period'.time())
            ->withAmount(1050)
            ->withItemDescription('測試定期定額商品')
            ->withEmail('customer@example.com')
            ->monthly(15)
            ->times(12)
            ->startWithImmediateAuth()
            ->withNotifyUrl('/payment/period/notify/callback')
            ->submit();
    });
    Route::post('/period/notify/callback', function (Request $request) {
        $result = NewebPay::periodNotify($request);
        logger()->info('NewebPay Period NotifyUrl Callback', $result->toArray());
    });

    // 5-4. 暫停委託
    //
    // http://localhost:8000/payment/period/suspend?order=Period1234567890&period=NEWEBPAY_PERIOD_NO
    //
    // 需帶入「商店訂單編號 + 委託單號」進行暫停
    Route::get('/period/suspend', function (Request $request) {
        $result = NewebPay::period()
            ->alterStatus()
            ->withOrder($request->query('order'))
            ->withPeriod($request->query('period'))
            ->suspend();

        return response()->json([
            'raw' => $result->toArray(),
            'status' => $result->status(),
            'message' => $result->message(),
            'isSuccess' => $result->isSuccess(),
            'orderNo' => $result->orderNo(),
            'periodNo' => $result->periodNo(),
            'periodStatus' => $result->periodStatus(),
            'newNextTime' => $result->newNextTime(),
        ]);
    });

    // 5-5. 終止委託
    //
    // http://localhost:8000/payment/period/terminate?order=Period1234567890&period=NEWEBPAY_PERIOD_NO
    //
    // 需帶入「商店訂單編號 + 委託單號」進行終止
    Route::get('/period/terminate', function (Request $request) {
        $result = NewebPay::period()
            ->alterStatus()
            ->withOrder($request->query('order'))
            ->withPeriod($request->query('period'))
            ->terminate();

        return response()->json([
            'raw' => $result->toArray(),
            'status' => $result->status(),
            'message' => $result->message(),
            'isSuccess' => $result->isSuccess(),
            'orderNo' => $result->orderNo(),
            'periodNo' => $result->periodNo(),
            'periodStatus' => $result->periodStatus(),
            'newNextTime' => $result->newNextTime(),
        ]);
    });

    // 5-6. 恢復委託
    //
    // http://localhost:8000/payment/period/resume?order=Period1234567890&period=NEWEBPAY_PERIOD_NO
    //
    // 需帶入「商店訂單編號 + 委託單號」進行恢復
    Route::get('/period/resume', function (Request $request) {
        $result = NewebPay::period()
            ->alterStatus()
            ->withOrder($request->query('order'))
            ->withPeriod($request->query('period'))
            ->resume();

        return response()->json([
            'raw' => $result->toArray(),
            'status' => $result->status(),
            'message' => $result->message(),
            'isSuccess' => $result->isSuccess(),
            'orderNo' => $result->orderNo(),
            'periodNo' => $result->periodNo(),
            'periodStatus' => $result->periodStatus(),
            'newNextTime' => $result->newNextTime(),
        ]);
    });

    // 5-7. 修改委託金額
    //
    // http://localhost:8000/payment/period/alter?order=Period1234567890&period=NEWEBPAY_PERIOD_NO&amount=2000
    //
    // 需帶入「商店訂單編號 + 委託單號 + 新的委託金額」進行修改
    // 同時將扣款週期改為每月 15 日，授權期數改為 6 期
    Route::get('/period/alter', function (Request $request) {
        $result = NewebPay::period()
            ->alter()
            ->withOrder($request->query('order'))
            ->withPeriod($request->query('period'))
            ->withAmount((int) $request->query('amount'))
            ->monthly(15)
            ->times(6)
            ->send();

        return response()->json([
            'raw' => $result->toArray(),
            'status' => $result->status(),
            'message' => $result->message(),
            'isSuccess' => $result->isSuccess(),
            'orderNo' => $result->orderNo(),
            'periodNo' => $result->periodNo(),
            'periodAmount' => $result->periodAmount(),
            'periodType' => $result->periodType(),
            'periodPoint' => $result->periodPoint(),
            'periodTimes' => $result->periodTimes(),
            'newNextAmount' => $result->newNextAmount(),
            'newNextTime' => $result->newNextTime(),
        ]);
    });

});
