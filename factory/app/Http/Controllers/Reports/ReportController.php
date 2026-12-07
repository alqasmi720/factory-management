<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{

    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'reports') {
            $data['ordersByStatus'] = DB::table('orders')->select('status', DB::raw('count(*) as count'), DB::raw('sum(total) as total'))->groupBy('status')->get();
            $customers = DB::table('customers')->select('id', 'name', 'opening_balance')->orderBy('name')->get();
            $custOrders = DB::table('orders')->whereNotIn('status', ['Cancelled'])->select('customer_id', DB::raw('coalesce(sum(total),0) as billed'))->groupBy('customer_id')->pluck('billed', 'customer_id');
            $custPayments = DB::table('customer_payments')->whereNull('voided_at')->select('customer_id', DB::raw('coalesce(sum(amount),0) as paid'))->groupBy('customer_id')->pluck('paid', 'customer_id');
            $data['customerBalances'] = $customers->map(function($c) use ($custOrders, $custPayments) {
                $billed = bcadd((string)($c->opening_balance ?? '0.00'), (string)($custOrders[$c->id] ?? '0.00'), 2);
                $paid = (string)($custPayments[$c->id] ?? '0.00');
                $balance = bcsub($billed, $paid, 2);
                return (object)['id' => $c->id, 'name' => $c->name, 'billed' => $billed, 'paid' => $paid, 'balance' => $balance];
            });

            $suppliers = DB::table('suppliers')->select('id', 'name', 'opening_balance')->orderBy('name')->get();
            $suppPurchases = DB::table('purchases')->where('status', 'Open')->select('supplier_id', DB::raw('coalesce(sum(total),0) as billed'))->groupBy('supplier_id')->pluck('billed', 'supplier_id');
            $suppPayments = DB::table('supplier_payments')->whereNull('voided_at')->select('supplier_id', DB::raw('coalesce(sum(amount),0) as paid'))->groupBy('supplier_id')->pluck('paid', 'supplier_id');
            $data['supplierBalances'] = $suppliers->map(function($s) use ($suppPurchases, $suppPayments) {
                $billed = bcadd((string)($s->opening_balance ?? '0.00'), (string)($suppPurchases[$s->id] ?? '0.00'), 2);
                $paid = (string)($suppPayments[$s->id] ?? '0.00');
                $balance = bcsub($billed, $paid, 2);
                return (object)['id' => $s->id, 'name' => $s->name, 'billed' => $billed, 'paid' => $paid, 'balance' => $balance];
            });

            $data['customerPayments'] = DB::table('customer_payments')->whereNull('voided_at')->latest('paid_at')->limit(100)->get();
            $data['supplierPayments'] = DB::table('supplier_payments')->whereNull('voided_at')->latest('paid_at')->limit(100)->get();
                }
        return $data;
    }
}
