<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use App\Http\Requests\Supplier\StoreAttachmentRequest;
use App\Http\Resources\Supplier\SupplierBillAttachmentResource;
use App\Services\Supplier\SupplierBillAttachmentService;
use Illuminate\Http\Request;

class SupplierBillAttachmentController extends Controller
{
    public function __construct(protected SupplierBillAttachmentService $attachmentService) {}

    public function store(StoreAttachmentRequest $request)
    {
        $request->validated();

        try {
            $attachment = $this->attachmentService->uploadAttachment(
                $request->only(['supplier_bill_id', 'daily_settlement_id']),
                $request->file('file')
            );

            return $this->successResponse(
                new SupplierBillAttachmentResource($attachment),
                __('supplier.attachment_uploaded_successfully'),
                201
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    public function destroy(int $id)
    {
        try {
            $this->attachmentService->deleteAttachment($id);

            return $this->successResponse(
                null,
                __('supplier.attachment_deleted_successfully')
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }
}
