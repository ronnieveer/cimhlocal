<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MedicineMaster;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryStockController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = MedicineMaster::query()
            ->where('status', '!=', MedicineMaster::STATUS_DELETED)
            ->with(['medicineCategory' => fn ($q) => $q->select('medicineCategoryID', 'medicineCategoryName'), 'medicineType' => fn ($q) => $q->select('medicineTypeID', 'medicineTypeName'), 'modifiedBy' => fn ($q) => $q->select('id', 'user_name')]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'medicineMasterID',
            'sortColumns' => [
                'medicineMasterID' => 'medicineMasterID',
                'medicineName' => 'medicineName',
                'currentStock' => 'currentStock',
                'status' => 'status',
            ],
            'defaultSort' => ['medicineName', 'asc'],
            'select' => [
                'medicineMasterID',
                'medicineCategoryID',
                'medicineTypeID',
                'medicineName',
                'medicineVolume',
                'medicinePackage',
                'medicineQty',
                'medicineRate',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
                DB::raw('(SELECT COALESCE(SUM(d.inStockQty),0) FROM inv_purchase_detail d WHERE d.medicineID = medicine_master.medicineMasterID AND d.status = 1) as currentStock'),
            ],
            'searchable' => ['medicineName'],
            'filters' => [],
        ])->respond($request);

        return response()->json($payload);
    }
}
