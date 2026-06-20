<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Ycs77\NewebPay\Facades\NewebPay;

// 4. 信用卡請退款

Route::prefix('/payment')->group(function () {

    // 4-1. 信用卡請款 (Capture)
    //
    // http://localhost:8000/payment/capture?order=Order1234567890&amount=1050
    //
    // 需帶入「商店訂單編號 + 請款金額」進行請款
    // 訂單必須為授權成功但尚未請款的狀態
    Route::get('/capture', function (Request $request) {
        $result = NewebPay::creditCard()
            ->capture()
            ->withOrder($request->query('order'))
            ->withAmount((int) $request->query('amount'))
            ->send();

        return response()->json([
            'raw' => $result->toArray(),
            'status' => $result->status(),
            'message' => $result->message(),
            'isSuccess' => $result->isSuccess(),
            'merchantID' => $result->merchantID(),
            'tradeNo' => $result->tradeNo(),
            'orderNo' => $result->orderNo(),
            'amount' => $result->amount(),
        ]);
    });

    // 4-2. 取消信用卡請款
    //
    // http://localhost:8000/payment/capture/reverse?order=Order1234567890&amount=1050
    //
    // 需帶入「商店訂單編號 + 請款金額」取消請款
    // 訂單必須為已請款但尚未撥款的狀態
    Route::get('/capture/reverse', function (Request $request) {
        $result = NewebPay::creditCard()
            ->capture()
            ->withOrder($request->query('order'))
            ->withAmount((int) $request->query('amount'))
            ->reverse()
            ->send();

        return response()->json([
            'raw' => $result->toArray(),
            'status' => $result->status(),
            'message' => $result->message(),
            'isSuccess' => $result->isSuccess(),
            'merchantID' => $result->merchantID(),
            'tradeNo' => $result->tradeNo(),
            'orderNo' => $result->orderNo(),
            'amount' => $result->amount(),
        ]);
    });

    // 4-3. 信用卡退款 (Refund)
    //
    // http://localhost:8000/payment/refund?order=Order1234567890&amount=1050
    //
    // 需帶入「商店訂單編號 + 退款金額」進行退款
    // 訂單必須為已請款且已撥款的狀態
    Route::get('/refund', function (Request $request) {
        $result = NewebPay::creditCard()
            ->refund()
            ->withOrder($request->query('order'))
            ->withAmount((int) $request->query('amount'))
            ->send();

        return response()->json([
            'raw' => $result->toArray(),
            'status' => $result->status(),
            'message' => $result->message(),
            'isSuccess' => $result->isSuccess(),
            'merchantID' => $result->merchantID(),
            'tradeNo' => $result->tradeNo(),
            'orderNo' => $result->orderNo(),
            'amount' => $result->amount(),
        ]);
    });

    // 4-4. 取消信用卡退款
    //
    // http://localhost:8000/payment/refund/reverse?order=Order1234567890&amount=1050
    //
    // 需帶入「商店訂單編號 + 退款金額」取消退款
    // 訂單必須為已退款但尚未實際撥付的狀態
    Route::get('/refund/reverse', function (Request $request) {
        $result = NewebPay::creditCard()
            ->refund()
            ->withOrder($request->query('order'))
            ->withAmount((int) $request->query('amount'))
            ->reverse()
            ->send();

        return response()->json([
            'raw' => $result->toArray(),
            'status' => $result->status(),
            'message' => $result->message(),
            'isSuccess' => $result->isSuccess(),
            'merchantID' => $result->merchantID(),
            'tradeNo' => $result->tradeNo(),
            'orderNo' => $result->orderNo(),
            'amount' => $result->amount(),
        ]);
    });

});
