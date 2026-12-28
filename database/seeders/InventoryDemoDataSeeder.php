<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InventoryDemoDataSeeder extends Seeder
{
    use SeedsDemoData;
    use WithoutModelEvents;

    public function run(): void
    {
        $this->seedAll();
    }

    /** @return array<string,int> */
    public function seedAll(): array
    {
        $results = [];
        foreach ($this->tableHandlers() as $key => $handler) {
            $results[$key] = $this->{$handler}();
        }

        return $results;
    }

    /** @return array<string,string> */
    public function tableHandlers(): array
    {
        return [
            'inv_purchase_header' => 'seedPurchaseHeader',
            'inv_purchase_detail' => 'seedPurchaseDetail',
            'inv_requestfromcenter_header' => 'seedRequestHeader',
            'inv_requestfromcenter_detail' => 'seedRequestDetail',
            'inv_issuetocenter_header' => 'seedIssueToCenterHeader',
            'inv_issuetocenter_detail' => 'seedIssueToCenterDetail',
            'inv_issue_header' => 'seedIssueHeader',
            'inv_issue_detail' => 'seedIssueDetail',
            'inv_return_header' => 'seedReturnHeader',
            'inv_return_detail' => 'seedReturnDetail',
            'inv_transaction_master' => 'seedTransactionMaster',
        ];
    }

    private function ctx(): array
    {
        $now = now();

        return ['now' => $now, 'today' => $now->toDateString(), 'centerId' => DB::table('center_master')->value('centerID') ?? 1];
    }

    public function seedPurchaseHeader(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('inv_purchase_header', 'invPurchaseID', [[
            'invPurchaseID' => 1, 'purchaseDate' => $c['today'], 'supplierID' => 1, 'supplierBillNo' => 'SUP-001', 'supplierBillDate' => $c['today'], 'noOfItems' => 1, 'supplierGrossAmount' => 100, 'supplierLessAmount' => 0, 'supplierAddAmount' => 0, 'supplierNetAmount' => 100, 'departmentID' => 1, 'centerID' => $c['centerId'], 'status' => 1, 'version' => 1,
        ]], $c['now']);
    }

    public function seedPurchaseDetail(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('inv_purchase_detail', 'invPurchaseDetailID', [[
            'invPurchaseDetailID' => 1, 'invPurchaseID' => 1, 'medicineID' => 1, 'pack' => 'Strip', 'quantity' => 10, 'batchNo' => 'B001', 'expiryDate' => now()->addYear()->toDateString(), 'mrp' => 12, 'rate' => 10, 'amount' => 100, 'taxPercent' => 0, 'issuedQty' => 0, 'inStockQty' => 10, 'status' => 1, 'version' => 1,
        ]], $c['now']);
    }

    public function seedRequestHeader(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('inv_requestfromcenter_header', 'invRequestID', [['invRequestID' => 1, 'requestDate' => $c['today'], 'centerID' => $c['centerId'], 'status' => 1, 'version' => 1]], $c['now']);
    }

    public function seedRequestDetail(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('inv_requestfromcenter_detail', 'invRequestDetailID', [['invRequestDetailID' => 1, 'invRequestID' => 1, 'medicineID' => 1, 'quantity' => 1, 'issuedQty' => 1, 'pendingQty' => 0, 'status' => 1, 'version' => 1]], $c['now']);
    }

    public function seedIssueToCenterHeader(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('inv_issuetocenter_header', 'invIssueID', [['invIssueID' => 1, 'issueDate' => $c['today'], 'invRequestID' => 1, 'centerID' => $c['centerId'], 'status' => 1, 'version' => 1]], $c['now']);
    }

    public function seedIssueToCenterDetail(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('inv_issuetocenter_detail', 'invIssueDetailID', [['invIssueDetailID' => 1, 'invIssueID' => 1, 'medicineID' => 1, 'quantity' => 1, 'status' => 1, 'version' => 1]], $c['now']);
    }

    public function seedIssueHeader(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('inv_issue_header', 'invIssueID', [['invIssueID' => 1001, 'issueDate' => $c['today'], 'fromCenterID' => $c['centerId'], 'toCenterID' => $c['centerId'], 'issueNo' => 'ISS-DEMO-001', 'remarks' => 'Demo issue', 'status' => 1, 'version' => 1]], $c['now']);
    }

    public function seedIssueDetail(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('inv_issue_detail', 'invIssueDetailID', [['invIssueDetailID' => 1001, 'invIssueID' => 1001, 'medicineID' => 1, 'batchNo' => 'B001', 'expiryDate' => now()->addYear()->toDateString(), 'quantity' => 1, 'status' => 1, 'version' => 1]], $c['now']);
    }

    public function seedReturnHeader(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('inv_return_header', 'invReturnID', [['invReturnID' => 1, 'returnDate' => $c['today'], 'centerID' => $c['centerId'], 'returnNo' => 'RET-DEMO-001', 'returnReason' => 'Demo', 'remarks' => 'Demo return', 'status' => 1, 'version' => 1]], $c['now']);
    }

    public function seedReturnDetail(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('inv_return_detail', 'invReturnDetailID', [['invReturnDetailID' => 1, 'invReturnID' => 1, 'medicineID' => 1, 'batchNo' => 'B001', 'expiryDate' => now()->addYear()->toDateString(), 'quantity' => 1, 'status' => 1, 'version' => 1]], $c['now']);
    }

    public function seedTransactionMaster(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('inv_transaction_master', 'invTransactionID', [['invTransactionID' => 1, 'transactionDate' => $c['today'], 'medicineID' => 1, 'invPurchaseID' => 1, 'invIssueID' => 1, 'centerID' => $c['centerId'], 'issueReturnFlag' => 0, 'quantity' => 10, 'status' => 1, 'version' => 1]], $c['now']);
    }
}
