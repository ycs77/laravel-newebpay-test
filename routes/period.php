<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Ycs77\NewebPay\Enums\LangType;
use Ycs77\NewebPay\Exceptions\DecryptException;
use Ycs77\NewebPay\Exceptions\NewebPayException;
use Ycs77\NewebPay\Facades\NewebPay;
use Ycs77\NewebPay\Results\Period\CreateResult;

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

    // 5-2. 建立委託並返回商店。預設每月 15 日扣款、共 12 期、立即授權。
    //
    // http://localhost:8000/payment/period/return
    // http://localhost:8000/payment/period/return?lang=en&unlimited=1 （無限期須先申請 CAU）
    // http://localhost:8000/payment/period/return?first=2027-03-01 （改成未來日期，之後每隔 2 天授權）
    Route::get('/period/return', function (Request $request) {
        $request->validate([
            'lang' => ['sometimes', 'in:zh-tw,en'],
            'unlimited' => ['sometimes', 'boolean'],
            'first' => ['sometimes', 'date_format:Y-m-d', 'after:today'],
        ]);

        $builder = NewebPay::period()
            ->create()
            ->withOrder('Period'.time())
            ->withAmount(1050)
            ->withItemDescription('測試定期定額商品')
            ->withEmail('customer@example.com')
            ->withReturnUrl('/payment/period/return/callback');

        if ($request->has('lang')) {
            $builder->withLang(LangType::from($request->query('lang')));
        }

        if ($request->boolean('unlimited')) {
            $builder->unlimitedTimes();
        } else {
            $builder->times(12);
        }

        if ($first = $request->date('first', 'Y-m-d')) {
            $builder->everyFewDays(2)->startWithoutAuth()->firstChargeAt($first->year, $first->month, $first->day);
        } else {
            $builder->monthly(15)->startWithImmediateAuth();
        }

        return $builder->submit();
    });
    Route::post('/period/return/callback', function (Request $request) {
        try {
            $result = NewebPay::periodResult($request);
        } catch (NewebPayException $e) {
            return response()->json(['status' => $e->getApiStatus(), 'message' => $e->getApiMessage()], 422);
        } catch (DecryptException) {
            return response()->json(['message' => '委託回傳資料無效'], 400);
        }

        return response()->json([
            'raw' => $result->toArray(),
            'status' => $result->status(),
            'message' => $result->message(),
            'merchantID' => $result->merchantID(),
            'orderNo' => $result->orderNo(),
            'periodNo' => $result->periodNo(),
            'queryUrl' => route('period.query', ['order' => $result->orderNo(), 'period' => $result->periodNo()]),
            'periodType' => $result->periodType(),
            'periodAmount' => $result->periodAmount(),
            'authTimes' => $result->authTimes(),
            'authTime' => $result->authTime()?->toDateTimeString(),
            'dateArray' => $result->dateArray(),
            'tradeNo' => $result->tradeNo(),
            'cardNo' => $result->cardNo(),
            'authCode' => $result->authCode(),
            'respondCode' => $result->respondCode(),
            'authBank' => $result->authBank(),
            'authBankName' => $result->authBank()?->label(),
            'paymentMethod' => $result->paymentMethod(),
            'paymentMethodName' => $result->paymentMethod()?->label(),
        ]);
    });

    // 5-3. 測試 NotifyUrl（建立委託與每期授權的幕後通知）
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
        try {
            $result = NewebPay::periodNotify($request);
        } catch (NewebPayException|DecryptException) {
            logger()->warning('NewebPay 定期定額通知無效');

            return response()->noContent(400);
        }

        if ($result->isFail()) {
            logger()->warning('NewebPay 每期授權失敗', ['status' => $result->status()]);
        } elseif ($result instanceof CreateResult) {
            logger()->info('NewebPay 委託建立成功', ['authTimes' => $result->authTimes()]);
        } else {
            logger()->info('NewebPay 每期授權成功', [
                'alreadyTimes' => $result->alreadyTimes(),
                'totalTimes' => $result->totalTimes(),
            ]);
        }

        return response()->noContent(200);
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
            'newNextTime' => $result->newNextTime()?->toDateString(),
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
            'newNextTime' => $result->newNextTime()?->toDateString(),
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
            'newNextTime' => $result->newNextTime()?->toDateString(),
        ]);
    });

    // 5-7. 修改委託內容，只送出指定的欄位。times 是修改後的總期數。
    //
    // http://localhost:8000/payment/period/alter?order=Period1234567890&period=NEWEBPAY_PERIOD_NO&amount=2000&monthly=15&times=6
    // http://localhost:8000/payment/period/alter?order=Period1234567890&period=NEWEBPAY_PERIOD_NO&expiry=2029-08&times=12
    // http://localhost:8000/payment/period/alter?order=Period1234567890&period=NEWEBPAY_PERIOD_NO&notify=1
    Route::get('/period/alter', function (Request $request) {
        $request->validate([
            'order' => ['required', 'string'],
            'period' => ['required', 'string'],
            'amount' => ['required_without_all:monthly,times,notify', 'integer', 'min:1'],
            'monthly' => ['sometimes', 'integer', 'between:1,31'],
            'times' => ['required_with:expiry', 'integer', 'between:1,99'],
            'expiry' => ['sometimes', 'date_format:Y-m'],
            'notify' => ['sometimes', 'in:1'],
        ]);

        $builder = NewebPay::period()
            ->alter()
            ->withOrder($request->query('order'))
            ->withPeriod($request->query('period'));

        if ($request->has('amount')) {
            $builder->withAmount($request->integer('amount'));
        }
        if ($request->has('monthly')) {
            $builder->monthly($request->integer('monthly'));
        }
        if ($request->has('times')) {
            $builder->times($request->integer('times'));
        }
        if ($expiry = $request->date('expiry', '!Y-m')) {
            $builder->creditExpiredAt($expiry->year, $expiry->month);
        }
        if ($request->boolean('notify')) {
            $builder->withNotifyUrl('/payment/period/notify/callback');
        }

        $result = $builder->send();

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
            'creditExpiredAt' => $result->creditExpiredAt()?->format('Y-m'),
            'notifyUrl' => $result->notifyUrl(),
            'newNextAmount' => $result->newNextAmount(),
            'newNextTime' => $result->newNextTime()?->toDateString(),
        ]);
    });

    // 5-8. 查詢委託單。isSuccess 只代表查詢成功，委託狀態看 periodStatus。
    //
    // http://localhost:8000/payment/period/query?order=Period1234567890&period=NEWEBPAY_PERIOD_NO
    Route::get('/period/query', function (Request $request) {
        $request->validate([
            'order' => ['required', 'string'],
            'period' => ['required', 'string'],
        ]);

        $result = NewebPay::period()
            ->query()
            ->withOrder($request->query('order'))
            ->withPeriod($request->query('period'))
            ->send();

        return response()->json([
            'raw' => $result->toArray(),
            'status' => $result->status(),
            'message' => $result->message(),
            'isSuccess' => $result->isSuccess(),
            'merchantID' => $result->merchantID(),
            'orderNo' => $result->orderNo(),
            'periodNo' => $result->periodNo(),
            'periodStatus' => $result->periodStatus(),
            'periodStatusName' => $result->periodStatus()->label(),
            'periodAmount' => $result->periodAmount(),
            'periodType' => $result->periodType(),
            'periodPoint' => $result->periodPoint(),
            'createDate' => $result->createDate()->toDateString(),
            'totalTimes' => $result->totalTimes(),
            'alreadyTimes' => $result->alreadyTimes(),
            'nextAuthDate' => $result->nextAuthDate()->toDateString(),
        ]);
    })->name('period.query');

});
