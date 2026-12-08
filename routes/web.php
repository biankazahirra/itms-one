<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GeneratedDocumentController;
use App\Http\Controllers\LhstpController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\Master\DepartmentController;
use App\Http\Controllers\Master\UnitController;
use App\Http\Controllers\Master\VendorController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PrDocumentController;
use App\Http\Controllers\PurchaseRequestController;
use App\Http\Controllers\RecycleBinController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->name('login.store')
        ->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::prefix('master')->name('master.')->group(function () {
        Route::resource('vendors', VendorController::class)->except(['show', 'destroy']);
        Route::resource('units', UnitController::class)->except(['show', 'destroy']);
        Route::post('units/quick-add', [UnitController::class, 'quickAdd'])->name('units.quick-add');
        Route::resource('departments', DepartmentController::class)->except(['show', 'destroy']);
    });

    Route::get('purchase-requests', [PurchaseRequestController::class, 'index'])->name('purchase-requests.index');
    Route::get('purchase-requests/create', [PurchaseRequestController::class, 'create'])->name('purchase-requests.create');
    Route::post('purchase-requests', [PurchaseRequestController::class, 'store'])->name('purchase-requests.store');
    Route::get('purchase-requests/{purchaseRequest}', [PurchaseRequestController::class, 'show'])->name('purchase-requests.show');
    Route::get('purchase-requests/{purchaseRequest}/edit', [PurchaseRequestController::class, 'edit'])->name('purchase-requests.edit');
    Route::put('purchase-requests/{purchaseRequest}', [PurchaseRequestController::class, 'update'])->name('purchase-requests.update');
    Route::delete('purchase-requests/{purchaseRequest}', [PurchaseRequestController::class, 'destroy'])->name('purchase-requests.destroy');
    Route::post('purchase-requests/{purchaseRequest}/finalize', [PurchaseRequestController::class, 'finalize'])->name('purchase-requests.finalize');
    Route::post('purchase-requests/{purchaseRequest}/revision', [PurchaseRequestController::class, 'revision'])->name('purchase-requests.revision');
    Route::post('purchase-requests/{purchaseRequest}/archive', [PurchaseRequestController::class, 'archive'])->name('purchase-requests.archive');
    Route::post('purchase-requests/{purchaseRequest}/documents', [PurchaseRequestController::class, 'generateDocument'])->name('purchase-requests.documents.store');
    Route::post('purchase-requests/{purchaseRequest}/stage-updates', [PurchaseRequestController::class, 'storeStageUpdate'])->name('purchase-requests.stage-updates.store');
    Route::post('purchase-requests/{purchaseRequest}/pr-documents', [PrDocumentController::class, 'store'])->name('purchase-requests.pr-documents.store');
    Route::get('purchase-requests/{purchaseRequest}/pr-documents/{prDocument}/preview', [PrDocumentController::class, 'preview'])->name('purchase-requests.pr-documents.preview')->scopeBindings();
    Route::get('purchase-requests/{purchaseRequest}/pr-documents/{prDocument}', [PrDocumentController::class, 'download'])->name('purchase-requests.pr-documents.download')->scopeBindings();
    Route::delete('purchase-requests/{purchaseRequest}/pr-documents/{prDocument}', [PrDocumentController::class, 'destroy'])->name('purchase-requests.pr-documents.destroy')->scopeBindings();
    Route::get('rab', [BudgetController::class, 'index'])->name('rab.index');
    Route::get('rab/create', [BudgetController::class, 'create'])->name('rab.create');
    Route::post('rab', [BudgetController::class, 'store'])->name('rab.store');
    Route::get('rab/{budget}', [BudgetController::class, 'show'])->name('rab.show');
    Route::get('rab/{budget}/edit', [BudgetController::class, 'edit'])->name('rab.edit');
    Route::put('rab/{budget}', [BudgetController::class, 'update'])->name('rab.update');
    Route::delete('rab/{budget}', [BudgetController::class, 'destroy'])->name('rab.destroy');
    Route::post('rab/{budget}/finalize', [BudgetController::class, 'finalize'])->name('rab.finalize');
    Route::post('rab/{budget}/revision', [BudgetController::class, 'revision'])->name('rab.revision');
    Route::post('rab/{budget}/archive', [BudgetController::class, 'archive'])->name('rab.archive');
    Route::post('rab/{budget}/documents', [BudgetController::class, 'generateDocument'])->name('rab.documents.store');

    Route::get('contracts', [ContractController::class, 'index'])->name('contracts.index');
    Route::get('contracts/create', [ContractController::class, 'create'])->name('contracts.create');
    Route::post('contracts', [ContractController::class, 'store'])->name('contracts.store');
    Route::get('contracts/{contract}', [ContractController::class, 'show'])->name('contracts.show');
    Route::get('contracts/{contract}/edit', [ContractController::class, 'edit'])->name('contracts.edit');
    Route::put('contracts/{contract}', [ContractController::class, 'update'])->name('contracts.update');
    Route::delete('contracts/{contract}', [ContractController::class, 'destroy'])->name('contracts.destroy');
    Route::post('contracts/{contract}/archive', [ContractController::class, 'archive'])->name('contracts.archive');
    Route::post('contracts/{contract}/unarchive', [ContractController::class, 'unarchive'])->name('contracts.unarchive');
    Route::post('contracts/{contract}/unlink-pr', [ContractController::class, 'unlinkPurchaseRequest'])->name('contracts.unlink');
    Route::post('contracts/{contract}/attachments', [ContractController::class, 'storeAttachments'])->name('contracts.attachments.store');
    Route::delete('contracts/{contract}/attachments/{attachment}', [ContractController::class, 'destroyAttachment'])->name('contracts.attachments.destroy');
    Route::get('contracts/{contract}/attachments/{attachment}', [ContractController::class, 'downloadAttachment'])->name('contracts.attachments.download');

    Route::post('contracts/{contract}/payments', [PaymentController::class, 'store'])->name('contracts.payments.store');
    Route::post('contracts/{contract}/payments/{payment}/confirm', [PaymentController::class, 'confirm'])->name('contracts.payments.confirm')->scopeBindings();
    Route::post('contracts/{contract}/payments/{payment}/corrections', [PaymentController::class, 'correct'])->name('contracts.payments.correct')->scopeBindings();
    Route::delete('contracts/{contract}/payments/{payment}', [PaymentController::class, 'destroy'])->name('contracts.payments.destroy')->scopeBindings();
    Route::post('contracts/{contract}/payments/{payment}/evidences', [PaymentController::class, 'storeEvidence'])->name('contracts.payments.evidences.store')->scopeBindings();
    Route::get('contracts/{contract}/payments/{payment}/evidences/{paymentEvidence}/preview', [PaymentController::class, 'preview'])->name('contracts.payments.evidences.preview')->scopeBindings();
    Route::get('contracts/{contract}/payments/{payment}/evidences/{paymentEvidence}', [PaymentController::class, 'download'])->name('contracts.payments.evidences.download')->scopeBindings();
    Route::delete('contracts/{contract}/payments/{payment}/evidences/{paymentEvidence}', [PaymentController::class, 'destroyEvidence'])->name('contracts.payments.evidences.destroy')->scopeBindings();

    Route::get('documents/{document}/lhstp-pdf', [GeneratedDocumentController::class, 'previewLhstpPdf'])->name('documents.lhstp-pdf');
    Route::get('documents/{document}/preview', [GeneratedDocumentController::class, 'previewPdf'])->name('documents.preview');
    Route::get('documents/{document}', GeneratedDocumentController::class)->name('documents.download');

    Route::get('recycle-bin', [RecycleBinController::class, 'index'])->name('recycle-bin.index');
    Route::post('recycle-bin/{item}/restore', [RecycleBinController::class, 'restore'])->name('recycle-bin.restore');
    Route::delete('recycle-bin/{item}', [RecycleBinController::class, 'destroy'])->name('recycle-bin.destroy');

    Route::get('activity', [ActivityLogController::class, 'index'])->name('activity.index');

    Route::get('lhstp', [LhstpController::class, 'index'])->name('lhstp.index');
    Route::get('lhstp/create', [LhstpController::class, 'create'])->name('lhstp.create');
    Route::post('lhstp/document-text', [LhstpController::class, 'documentTextPreview'])->name('lhstp.document-text');
    Route::post('lhstp', [LhstpController::class, 'store'])->name('lhstp.store');
    Route::get('lhstp/{lhstp}', [LhstpController::class, 'show'])->name('lhstp.show');
    Route::get('lhstp/{lhstp}/edit', [LhstpController::class, 'edit'])->name('lhstp.edit');
    Route::put('lhstp/{lhstp}', [LhstpController::class, 'update'])->name('lhstp.update');
    Route::delete('lhstp/{lhstp}', [LhstpController::class, 'destroy'])->name('lhstp.destroy');
    Route::post('lhstp/{lhstp}/finalize', [LhstpController::class, 'finalize'])->name('lhstp.finalize');
    Route::post('lhstp/{lhstp}/revise', [LhstpController::class, 'revise'])->name('lhstp.revise');
    Route::post('lhstp/{lhstp}/archive', [LhstpController::class, 'archive'])->name('lhstp.archive');
    Route::get('lhstp/{lhstp}/draft-pdf', [LhstpController::class, 'previewDraft'])->name('lhstp.draft-pdf');
    Route::post('lhstp/{lhstp}/documents', [LhstpController::class, 'generateDocument'])->name('lhstp.documents.store');
});
