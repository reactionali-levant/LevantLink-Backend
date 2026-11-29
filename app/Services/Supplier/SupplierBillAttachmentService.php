<?php

namespace App\Services\Supplier;

use App\Models\Supplier\SupplierBillAttachment;
use App\Models\Supplier\SupplierDailySettlement;
use App\Services\BaseService;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;

class SupplierBillAttachmentService extends BaseService
{
    public function uploadAttachment(array $data, UploadedFile $file): SupplierBillAttachment
    {
        return DB::transaction(function () use ($data, $file) {
            $path = $file->store('supplier-attachments', 'public');

            if (! $path) {
                throw new Exception(__('supplier.attachment_upload_failed'));
            }

            $attachment = SupplierBillAttachment::create([
                'supplier_bill_id'    => $data['supplier_bill_id'] ?? null,
                'daily_settlement_id' => $data['daily_settlement_id'] ?? null,
                'file_path'           => $path,
                'uploaded_by'         => Auth::id(), 
            ]);

            return $attachment->load(['bill', 'dailySettlement', 'uploader']);
        });
    }

    /**
     * @param  Collection<int, SupplierDailySettlement>  $settlements
     * @return list<SupplierBillAttachment>
     */
    public function uploadForSettlements(Collection $settlements, UploadedFile $file): array
    {
        return DB::transaction(function () use ($settlements, $file) {
            $path = $file->store('supplier-attachments', 'public');
            if (! $path) {
                throw new Exception(__('supplier.attachment_upload_failed'));
            }

            $created = [];
            foreach ($settlements as $settlement) {
                $created[] = SupplierBillAttachment::create([
                    'supplier_bill_id' => null,
                    'daily_settlement_id' => $settlement->id,
                    'file_path' => $path,
                    'uploaded_by' => Auth::id(),
                ]);
            }

            return $created;
        });
    }

    public function deleteAttachment(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            /** @var SupplierBillAttachment|null $attachment */
            $attachment = SupplierBillAttachment::find($id);

            if (! $attachment) {
                throw new Exception(__('supplier.attachment_not_found'));
            }

            if ($attachment->file_path) {
                SupplierBillAttachment::query()
                    ->where('file_path', $attachment->file_path)
                    ->delete();

                if (Storage::disk('public')->exists($attachment->file_path)) {
                    Storage::disk('public')->delete($attachment->file_path);
                }
            } else {
                $attachment->delete();
            }

            return true;
        });
    }
}
