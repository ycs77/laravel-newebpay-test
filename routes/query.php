<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Ycs77\NewebPay\Enums\PaymentType;
use Ycs77\NewebPay\Facades\NewebPay;

// 2. 單筆交易查詢

Route::prefix('/payment')->group(function () {

    // 2-1. 基本查詢範例
    //
    // http://localhost:8000/payment/query?order=Order1234567890&amount=1050
    //
    // 需帶入「訂單編號 + 訂單金額」進行查詢
    // 訂單編號為先前透過 MPG 收款所建立的 MerchantOrderNo
    Route::get('/query', function (Request $request) {
        $result = NewebPay::query()
            ->withOrder($request->query('order'))
            ->withAmount((int) $request->query('amount'))
            ->get();

        return response()->json([
            'raw' => $result->toArray(),
            'status' => $result->status(),
            'message' => $result->message(),
            'isSuccess' => $result->isSuccess(),
            'merchantId' => $result->merchantId(),
            'tradeNo' => $result->tradeNo(),
            'orderNo' => $result->orderNo(),
            'amount' => $result->amount(),
            'tradeStatus' => $result->tradeStatus(),
            'paymentType' => $result->paymentType(),
            'createTime' => $result->createTime(),
            'payTime' => $result->payTime(),
            'fundTime' => $result->fundTime(),
            'credit' => $result->paymentType() === PaymentType::CREDIT->value ? [
                'respondCode' => $result->credit()->respondCode(),
                'auth' => $result->credit()->auth(),
                'ECI' => $result->credit()->ECI(),
                'closeAmt' => $result->credit()->closeAmt(),
                'closeStatus' => $result->credit()->closeStatus(),
                'backBalance' => $result->credit()->backBalance(),
                'backStatus' => $result->credit()->backStatus(),
                'respondMsg' => $result->credit()->respondMsg(),
                'inst' => $result->credit()->inst(),
                'instFirst' => $result->credit()->instFirst(),
                'instEach' => $result->credit()->instEach(),
                'paymentMethod' => $result->credit()->paymentMethod(),
                'paymentMethodName' => $result->credit()->paymentMethodName(),
                'card6No' => $result->credit()->card6No(),
                'card4No' => $result->credit()->card4No(),
                'authBank' => $result->credit()->authBank(),
                'authBankName' => $result->credit()->authBankName(),
            ] : null,
            'paymentStatus' => $result->paymentType() === PaymentType::CVS->value || $result->paymentType() === PaymentType::BARCODE->value ? [
                'payInfo' => $result->paymentStatus()->payInfo(),
                'expireDate' => $result->paymentStatus()->expireDate(),
                'orderStatus' => $result->paymentStatus()->orderStatus(),
            ] : null,
            'lgs' => $result->paymentType() === PaymentType::CVSCOM->value ? [
                'storeCode' => $result->lgs()->storeCode(),
                'storeName' => $result->lgs()->storeName(),
                'storeType' => $result->lgs()->storeType(),
                'lgsNo' => $result->lgs()->lgsNo(),
                'lgsType' => $result->lgs()->lgsType(),
            ] : null,
            'digitalWallet' => $result->paymentType() === PaymentType::ESUNWALLET->value || $result->paymentType() === PaymentType::TAIWANPAY->value ? [
                'respondCode' => $result->digitalWallet()->respondCode(),
                'closeAmt' => $result->digitalWallet()->closeAmt(),
                'closeStatus' => $result->digitalWallet()->closeStatus(),
                'backBalance' => $result->digitalWallet()->backBalance(),
                'backStatus' => $result->digitalWallet()->backStatus(),
                'respondMsg' => $result->digitalWallet()->respondMsg(),
                'paymentMethod' => $result->digitalWallet()->paymentMethod(),
                'paymentMethodName' => $result->digitalWallet()->paymentMethodName(),
                'authBank' => $result->digitalWallet()->authBank(),
                'authBankName' => $result->digitalWallet()->authBankName(),
            ] : null,
        ]);
    });

    // 2-2. 複合式商店查詢
    //
    // http://localhost:8000/payment/query/composite?order=Order1234567890&amount=1050
    //
    // 複合式商店 (商店代號以 MS5 開頭) 需額外帶入 Gateway=Composite
    // shopMerchantId() 可取得實際交易的子商店代號
    Route::get('/query/composite', function (Request $request) {
        $result = NewebPay::query()
            ->withOrder($request->query('order'))
            ->withAmount((int) $request->query('amount'))
            ->forCompositeStore()
            ->get();

        return response()->json([
            'raw' => $result->toArray(),
            'status' => $result->status(),
            'message' => $result->message(),
            'isSuccess' => $result->isSuccess(),
            'merchantId' => $result->merchantId(),
            'tradeNo' => $result->tradeNo(),
            'orderNo' => $result->orderNo(),
            'amount' => $result->amount(),
            'tradeStatus' => $result->tradeStatus(),
            'paymentType' => $result->paymentType(),
            'createTime' => $result->createTime(),
            'payTime' => $result->payTime(),
            'fundTime' => $result->fundTime(),
            'shopMerchantId' => $result->shopMerchantId(),
        ]);
    });

});
