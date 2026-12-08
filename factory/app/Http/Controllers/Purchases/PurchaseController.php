<?php

namespace App\Http\Controllers\Purchases;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function savePurchase(Request $request, \App\Services\DocumentNumber $numbers, AuditLogger $audit)
    {
        $v=$request->validate(['supplier_id'=>'required|exists:suppliers,id','purchased_at'=>'required|date','description'=>'required|string|max:180','total'=>'required|numeric|min:0.01|max:999999999999.99|decimal:0,2','notes'=>'nullable|string|max:2000','initial_payment'=>'nullable|numeric|min:0|max:999999999999.99|decimal:0,2']);
        abort_if(bccomp((string)($v['initial_payment']??0),(string)$v['total'],2)>0,422,'Initial payment cannot exceed purchase total.');
        $id=DB::transaction(function()use($v,$numbers){
            $id=DB::table('purchases')->insertGetId(['number'=>$numbers->next('purchase','PUR'),'supplier_id'=>$v['supplier_id'],'purchased_at'=>$v['purchased_at'],'description'=>$v['description'],'total'=>$v['total'],'notes'=>$v['notes']??null,'created_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]);
            $initial=(string)($v['initial_payment']??'0.00');
            if(bccomp($initial,'0.00',2)>0) {
                $pid=DB::table('supplier_payments')->insertGetId(['number'=>$numbers->next('supplier_payment','SP'),'supplier_id'=>$v['supplier_id'],'purchase_id'=>$id,'paid_at'=>now(),'amount'=>$initial,'method'=>'Cash','recorded_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]);
                DB::table('supplier_payment_allocations')->insert(['supplier_payment_id'=>$pid,'purchase_id'=>$id,'amount'=>$initial,'created_at'=>now(),'updated_at'=>now()]);
            }
            return $id;
        });
        $audit->record('created','purchase',$id,null,['supplier_id'=>$v['supplier_id'],'total'=>$v['total']]);
        return back()->with('success','Purchase recorded.');
    }

    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'purchases') {
            abort_unless($request->user()->role !== 'Operational Staff', 403);
            $data['rows'] = DB::table('purchases')->join('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
                ->select('purchases.*', 'suppliers.name as supplier', 'suppliers.code as supplier_code')
                ->when($request->search, fn($q, $s) => $q->where(fn($w) => $w->where('purchases.number', 'like', "%$s%")
                    ->orWhere('purchases.description', 'like', "%$s%")
                    ->orWhere('suppliers.name', 'like', "%$s%")))
                ->when($request->supplier_id, fn($q, $id) => $q->where('purchases.supplier_id', $id))
                ->when($request->from, fn($q, $d) => $q->whereDate('purchased_at', '>=', $d))
                ->when($request->to, fn($q, $d) => $q->whereDate('purchased_at', '<=', $d))
                ->latest('purchased_at')->paginate(15)->withQueryString();
            $purchaseIds = collect($data['rows']->items())->pluck('id')->all();
            $data['paidByPurchase'] = $purchaseIds ? DB::table('supplier_payment_allocations as a')
                ->join('supplier_payments as p', 'p.id', '=', 'a.supplier_payment_id')
                ->whereIn('a.purchase_id', $purchaseIds)
                ->whereNull('p.voided_at')
                ->select('a.purchase_id', DB::raw('coalesce(sum(a.amount),0) as paid'))
                ->groupBy('a.purchase_id')
                ->pluck('paid', 'a.purchase_id')
                ->all() : [];
            $data['suppliersList'] = DB::table('suppliers')->where('active', 1)->orderBy('name')->get();
            $data['purchaseTotal'] = DB::table('purchases')->where('status', 'Open')->sum('total');
            $data['supplierPaymentsTotal'] = DB::table('supplier_payments')->whereNull('voided_at')->sum('amount');
        }
        if ($page === 'new-purchase') {
            abort_unless($request->user()->role !== 'Operational Staff', 403);
            $data['supplierList'] = DB::table('suppliers')->where('active', 1)->orderBy('name')->get();
            $data['selectedSupplier'] = $request->supplier_id;
        }
        return $data;
    }
}
