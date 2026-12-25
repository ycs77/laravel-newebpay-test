<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Ycs77\NewebPay\Facades\NewebPay;

// 3. 信用卡取消授權

Route::prefix('/payment')->group(function () {

    // 3-1. 用商店訂單編號取消授權
    //
    // http://localhost:8000/payment/cancel?order=Order1234567890&amount=1050
    //
    // 需帶入「商店訂單編號 + 訂單金額」進行取消授權
    // 訂單編號為先前透過 MPG 收款所建立的 MerchantOrderNo
    Route::get('/cancel', function (Request $request) {
        $result = NewebPay::creditCard()
            ->reverse()
            ->withOrder($request->query('order'))
            ->withAmount((int) $request->query('amount'))
            ->send();

        return response()->json([
            'raw' => $result->toArray(),
            'status' => $result->status(),
            'message' => $result->message(),
            'isSuccess' => $result->isSuccess(),
            'isPending' => $result->isPending(),
            'merchantID' => $result->merchantID(),
            'tradeNo' => $result->tradeNo(),
            'orderNo' => $result->orderNo(),
            'amount' => $result->amount(),
        ]);
    });

    // 3-2. 用藍新金流交易序號取消授權
    //
    // http://localhost:8000/payment/cancel/trade?trade=20250101NEWEBPAY0000000001&amount=1050
    //
    // 需帶入「藍新金流交易序號 + 訂單金額」進行取消授權
    // 商店訂單編號與藍新金流交易序號只能擇一填入
    Route::get('/cancel/trade', function (Request $request) {
        $result = NewebPay::creditCard()
            ->reverse()
            ->withTrade($request->query('trade'))
            ->withAmount((int) $request->query('amount'))
            ->send();

        return response()->json([
            'raw' => $result->toArray(),
            'status' => $result->status(),
            'message' => $result->message(),
            'isSuccess' => $result->isSuccess(),
            'isPending' => $result->isPending(),
            'merchantID' => $result->merchantID(),
            'tradeNo' => $result->tradeNo(),
            'orderNo' => $result->orderNo(),
            'amount' => $result->amount(),
        ]);
    });

});
