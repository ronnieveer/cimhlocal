<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FinanceDemoDataSeeder extends Seeder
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
            'pay_voucher_master' => 'seedPayVoucher',
            'receive_voucher_master' => 'seedReceiveVoucher',
            'journal_voucher_header' => 'seedJournalVoucherHeader',
            'journal_voucher_detail' => 'seedJournalVoucherDetail',
            'cash_denomination_master' => 'seedCashDenomination',
            'cash_in_hand_book_master' => 'seedCashInHandBook',
            'emp_adv_return_voucher' => 'seedEmpAdvReturnVoucher',
            'adv_scheduling_master' => 'seedAdvSchedulingMaster',
            'adv_scheduling_details' => 'seedAdvSchedulingDetails',
        ];
    }

    private function ctx(): array
    {
        $now = now();

        return ['now' => $now, 'today' => $now->toDateString(), 'centerId' => DB::table('center_master')->value('centerID') ?? 1];
    }

    public function seedPayVoucher(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('pay_voucher_master', 'payID', [[
            'payID' => 1, 'accountCenterID' => $c['centerId'], 'voucherNo' => 'PAY-DEMO-001', 'voucherDate' => $c['today'], 'payrecVoucherTypeID' => 1, 'isVehicleVoucher' => 0, 'accountGroup' => 'GENERAL', 'accountID' => 1, 'cashBankFlag' => 'CASH', 'billNo' => 'BILL-001', 'amount' => 100.00, 'narration' => 'Demo payment', 'status' => 1, 'version' => 1,
        ]], $c['now']);
    }

    public function seedReceiveVoucher(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('receive_voucher_master', 'receiveID', [[
            'receiveID' => 1, 'receiveDate' => $c['today'], 'payrecVoucherTypeID' => 2, 'isVehicleVoucher' => 0, 'accountGroup' => 'GENERAL', 'accountID' => 1, 'cashBankFlag' => 'CASH', 'billNo' => 'BILL-002', 'amount' => 100.00, 'narration' => 'Demo receipt', 'accountCenterID' => $c['centerId'], 'status' => 1, 'version' => 1,
        ]], $c['now']);
    }

    public function seedJournalVoucherHeader(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('journal_voucher_header', 'jvID', [['jvID' => 1, 'jvNo' => 'JV-DEMO-001', 'jvDate' => $c['today'], 'jvTypeID' => 1, 'outstandingAmt' => 0, 'jvAmount' => 100.00, 'remark' => 'Demo JV', 'status' => 1, 'version' => 1]], $c['now']);
    }

    public function seedJournalVoucherDetail(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('journal_voucher_detail', 'jvDetailID', [['jvDetailID' => 1, 'jvID' => 1, 'patientID' => 1, 'receiptTypeID' => 1, 'drcrnote' => 'DR', 'amount' => 100.00, 'status' => 1, 'version' => 1]], $c['now']);
    }

    public function seedCashDenomination(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('cash_denomination_master', 'cashDenominationID', [['cashDenominationID' => 1, 'denominationType' => 'CLOSING', 'denominationDate' => $c['today'], 'openingBal' => 0, 'closingBal' => 100, 'qty100' => 1, 'amt100' => 100, 'totalAmount' => 100, 'cashInHand' => 100, 'amountReceived' => 100, 'accountCenterID' => $c['centerId'], 'status' => 1, 'version' => 1]], $c['now']);
    }

    public function seedCashInHandBook(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('cash_in_hand_book_master', 'transactionID', [['transactionID' => 1, 'voucherID' => 1, 'accesscenterID' => $c['centerId'], 'transactionDate' => $c['today'], 'payreceiveflag' => 1, 'voucherParticularID' => 1, 'accountID' => 1, 'centerID' => $c['centerId'], 'narration' => 'Demo cash book entry', 'amount' => 100.00, 'status' => 1, 'version' => 1]], $c['now']);
    }

    public function seedEmpAdvReturnVoucher(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('emp_adv_return_voucher', 'advReturnVoucherID', [['advReturnVoucherID' => 1, 'empID' => 1, 'voucherDate' => $c['today'], 'paymentType' => 'Cash', 'voucherAmount' => 500.00, 'remarks' => 'Demo advance return', 'status' => 1, 'version' => 1]], $c['now']);
    }

    public function seedAdvSchedulingMaster(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('adv_scheduling_master', 'advSchedulingMasterID', [['advSchedulingMasterID' => 1, 'empID' => 1, 'advAmtTaken' => 1000.00, 'advAmtTakenDate' => $c['today'], 'returnAmtPerMonth' => 500.00, 'fromDate' => $c['today'], 'toDate' => $c['today'], 'remark' => 'Demo schedule', 'status' => 1, 'version' => 1]], $c['now']);
    }

    public function seedAdvSchedulingDetails(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('adv_scheduling_details', 'advSchedulingDetailID', [['advSchedulingDetailID' => 1, 'advSchedulingMasterID' => 1, 'empID' => 1, 'referenceID' => 1, 'returningAmt' => 500.00, 'transactionDate' => $c['today'], 'status' => 1, 'version' => 1]], $c['now']);
    }
}
