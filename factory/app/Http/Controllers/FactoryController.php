<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\AuditLogger;
use App\Services\OrderPricingService;
use App\Services\OperationalLedger;

class FactoryController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user() && $request->user()->active, 403, 'Your staff account is inactive.');
        $page = $request->query('page_name', 'dashboard');
        if ($request->user()->role==='Operational Staff' && in_array($page,['customers','customer','suppliers','supplier','products','product','new-product','edit-product','reports','transactions','audit','settings','users','imports','expenses','departments','payroll'])) abort(403);
        if ($request->user()->role==='Accounts Staff' && in_array($page,['departments','users','settings','audit','imports','backup','new-product','edit-product'])) abort(403);
        if (in_array($page,['users','settings']) && $request->user()->role !== 'Administrator / Owner') abort(403);
        if (in_array($page,['reports','transactions']) && $request->user()->role === 'Operational Staff') abort(403);
        $data = [
            'page' => $page,
            'query' => $request->query(),
            'editing' => false,
            'editItems' => collect(),
            'sidebarActiveOrders' => DB::table('orders')->whereIn('status',['Pending','In Production','Ready for Delivery'])->count(),
            'sidebarOverdueOrders' => DB::table('orders')->whereNotIn('status',['Delivered','Cancelled'])->whereDate('expected_at','<',today())->count(),
            'sidebarPaymentCount' => $request->user()->role === 'Operational Staff' ? 0
                : DB::table('customer_payments')->whereNull('voided_at')->whereDate('paid_at',today())->count()
                    + DB::table('supplier_payments')->whereNull('voided_at')->whereDate('paid_at',today())->count(),
        ];
        if ($page === 'backup') {
            abort_unless($request->user()->role === 'Administrator / Owner',403);
            $data['savedBackups'] = collect(\Illuminate\Support\Facades\Storage::disk('local')->files('backups'))
                ->filter(fn($path) => str_starts_with(basename($path), 'before-restore-') && str_ends_with($path, '.sql'))
                ->sortDesc()->map(fn($path) => ['filename'=>basename($path),'size'=>\Illuminate\Support\Facades\Storage::disk('local')->size($path),'modified'=>\Illuminate\Support\Facades\Storage::disk('local')->lastModified($path)])->values();
        }
        if ($request->filled('search') && ($page === 'search' || !in_array($page, ['customers','suppliers','orders'], true))) {
            $term = trim((string) $request->query('search'));
            if ($term !== '') {
                $like = '%'.$term.'%';
                $data['globalCustomers'] = DB::table('customers')->where(fn($q) => $q->where('name','like',$like)->orWhere('business_name','like',$like)->orWhere('phone','like',$like)->orWhere('code','like',$like))->orderBy('name')->limit(8)->get();
                $data['globalSuppliers'] = DB::table('suppliers')->where(fn($q) => $q->where('name','like',$like)->orWhere('business_name','like',$like)->orWhere('phone','like',$like)->orWhere('code','like',$like))->orderBy('name')->limit(8)->get();
                $data['globalOrders'] = DB::table('orders')->join('customers','customers.id','=','orders.customer_id')->select('orders.*','customers.name as customer')->where(fn($q) => $q->where('orders.number','like',$like)->orWhere('customers.name','like',$like)->orWhere('orders.notes','like',$like))->latest('ordered_at')->limit(8)->get();
                if ($request->user()->role !== 'Operational Staff') {
                    $data['globalProducts'] = \App\Models\Product::where(fn($q) => $q->where('product_code','like',$like)->orWhere('name','like',$like)->orWhere('product_type','like',$like)->orWhere('paper_grade','like',$like)->orWhere('paper_type','like',$like))->orderBy('name')->limit(8)->get();
                }
            }
        }
        if ($page === 'dashboard') {
            $data += [
                'customers' => DB::table('customers')->where('active', 1)->count(), 'suppliers' => DB::table('suppliers')->where('active', 1)->count(),
                'activeOrders' => DB::table('orders')->whereIn('status', ['Pending','In Production','Ready for Delivery'])->count(),
                'ready' => DB::table('orders')->where('status','Ready for Delivery')->count(),
                'todayOrders' => DB::table('orders')->whereDate('ordered_at', today())->count(),
                'scheduledDeliveries' => DB::table('orders')->whereNotIn('status',['Delivered','Cancelled'])->whereDate('expected_at','>=',today())->count(),
                'todayUnitsOrdered' => DB::table('order_items')->join('orders','orders.id','=','order_items.order_id')->whereNotIn('orders.status',['Cancelled'])->whereDate('orders.ordered_at',today())->sum('order_items.quantity'),
                'orderValue' => DB::table('orders')->whereNotIn('status',['Cancelled'])->sum('total'),
                'pendingOrders' => DB::table('orders')->where('status','Pending')->count(),
                'inProductionOrders' => DB::table('orders')->where('status','In Production')->count(),
                'todayExpenses' => DB::table('expenses')->whereNull('voided_at')->whereDate('spent_at', today())->sum('amount'),
                'todayExpenseCount' => DB::table('expenses')->whereNull('voided_at')->whereDate('spent_at',today())->count(),
                'todayCustomerPaymentCount' => DB::table('customer_payments')->whereNull('voided_at')->whereDate('paid_at',today())->count(),
                'presentEmployees' => DB::table('employee_attendance')->whereDate('work_date',today())->where('status','Present')->count(),
                'checkedInEmployees' => DB::table('employee_attendance')->whereDate('work_date',today())->whereNotNull('checked_in_at')->whereNull('checked_out_at')->count(),
                'receivable' => DB::table('customers')->sum('opening_balance') + DB::table('orders')->whereNotIn('status',['Cancelled'])->sum('total') - DB::table('customer_payments')->whereNull('voided_at')->sum('amount'),
                'payable' => DB::table('suppliers')->sum('opening_balance') + DB::table('purchases')->where('status','Open')->sum('total') - DB::table('supplier_payments')->whereNull('voided_at')->sum('amount'),
                'receivedToday' => DB::table('customer_payments')->whereNull('voided_at')->whereDate('paid_at', today())->sum('amount'), 'paidToday' => DB::table('supplier_payments')->whereNull('voided_at')->whereDate('paid_at', today())->sum('amount'),
                'recentOrders' => DB::table('orders')->join('customers','customers.id','=','orders.customer_id')->select('orders.*','customers.name as customer')->latest('orders.ordered_at')->limit(7)->get(),
                'recentCustomerPayments' => DB::table('customer_payments')->whereNull('voided_at')->join('customers','customers.id','=','customer_payments.customer_id')->select('customer_payments.*','customers.name as party')->latest('paid_at')->limit(5)->get(),
                'recentSupplierPayments' => DB::table('supplier_payments')->whereNull('voided_at')->join('suppliers','suppliers.id','=','supplier_payments.supplier_id')->select('supplier_payments.*','suppliers.name as party')->latest('paid_at')->limit(5)->get(),
                'pendingOrderInvoices' => DB::table('orders')->join('customers','customers.id','=','orders.customer_id')
                    ->select('orders.*','customers.name as party_name')
                    ->whereNotIn('orders.status',['Cancelled'])
                    ->whereRaw('orders.total > (select coalesce(sum(a.amount),0) from customer_payment_allocations a join customer_payments p on p.id=a.customer_payment_id where a.order_id=orders.id and p.voided_at is null)')
                    ->orderBy('orders.ordered_at')->limit(4)->get(),
                'pendingPurchaseInvoices' => DB::table('purchases')->join('suppliers','suppliers.id','=','purchases.supplier_id')
                    ->select('purchases.*','suppliers.name as party_name')
                    ->where('purchases.status','Open')
                    ->whereRaw('purchases.total > (select coalesce(sum(a.amount),0) from supplier_payment_allocations a join supplier_payments p on p.id=a.supplier_payment_id where a.purchase_id=purchases.id and p.voided_at is null)')
                    ->orderBy('purchases.purchased_at')->limit(4)->get(),
                'overdueOrders' => DB::table('orders')->join('customers','customers.id','=','orders.customer_id')
                    ->select('orders.*','customers.name as customer')
                    ->whereNotIn('orders.status',['Delivered','Cancelled'])->whereDate('orders.expected_at','<',today())
                    ->orderBy('orders.expected_at')->limit(4)->get(),
                'orderStatusBreakdown' => DB::table('orders')->select('status',DB::raw('count(*) as count'))->groupBy('status')->get(),
            ];
            $chartPeriod = $request->query('chart_period','monthly');
            abort_unless(in_array($chartPeriod,['monthly','weekly','daily'],true),404);
            $periodCount = $chartPeriod === 'daily' ? 7 : 6;
            $periods = [];
            for ($offset = $periodCount - 1; $offset >= 0; $offset--) {
                $start = match ($chartPeriod) {
                    'daily' => today()->copy()->subDays($offset),
                    'weekly' => now()->startOfWeek()->subWeeks($offset),
                    default => now()->startOfMonth()->subMonths($offset),
                };
                $end = match ($chartPeriod) {
                    'daily' => $start->copy(),
                    'weekly' => $start->copy()->endOfWeek(),
                    default => $start->copy()->endOfMonth(),
                };
                $periods[] = [
                    'start' => $start->toDateString(),
                    'end' => $end->toDateString(),
                    'label' => $chartPeriod === 'daily' ? $start->format('D') : ($chartPeriod === 'weekly' ? $start->format('M j') : $start->format('M')),
                ];
            }
            $chartOrders = DB::table('orders')->whereNotIn('status',['Cancelled'])
                ->whereDate('ordered_at','>=',$periods[0]['start'])->whereDate('ordered_at','<=',$periods[count($periods)-1]['end'])
                ->get(['ordered_at','total']);
            $data['chartPeriod'] = $chartPeriod;
            $data['orderValueChart'] = collect($periods)->map(fn($period) => [
                'label' => $period['label'],
                'value' => $chartOrders->filter(fn($order) => $order->ordered_at >= $period['start'].' 00:00:00' && $order->ordered_at <= $period['end'].' 23:59:59')->sum('total'),
            ]);
        } elseif ($page === 'customers') {
            $q = DB::table('customers')->when($request->search, fn($b,$s)=>$b->where(fn($x)=>$x->where('name','like',"%$s%")->orWhere('business_name','like',"%$s%")->orWhere('phone','like',"%$s%")->orWhere('code','like',"%$s%")))->orderBy('name');
            $rows = $q->paginate(12)->withQueryString();
            $customerIds = collect($rows->items())->pluck('id')->all();
            $orderStats = DB::table('orders')->whereIn('customer_id', $customerIds)->select('customer_id', DB::raw('count(*) as count'), DB::raw('coalesce(sum(total),0) as total'))->groupBy('customer_id')->get()->keyBy('customer_id');
            $chargesStats = DB::table('orders')->whereIn('customer_id', $customerIds)->whereNotIn('status', ['Cancelled'])->select('customer_id', DB::raw('coalesce(sum(total),0) as charges'))->groupBy('customer_id')->get()->keyBy('customer_id');
            $paymentStats = DB::table('customer_payments')->whereIn('customer_id', $customerIds)->whereNull('voided_at')->select('customer_id', DB::raw('coalesce(sum(amount),0) as paid'))->groupBy('customer_id')->get()->keyBy('customer_id');
            $rowStats = [];
            foreach ($rows->items() as $r) {
                $count = (int)($orderStats->get($r->id)?->count ?? 0);
                $total = (string)($orderStats->get($r->id)?->total ?? '0.00');
                $charges = (string)($chargesStats->get($r->id)?->charges ?? '0.00');
                $paid = (string)($paymentStats->get($r->id)?->paid ?? '0.00');
                $opening = (string)($r->opening_balance ?? '0.00');
                $balance = bcsub(bcadd($opening, $charges, 2), $paid, 2);
                $rowStats[$r->id] = ['count'=>$count, 'total'=>$total, 'paid'=>$paid, 'balance'=>$balance];
            }
            $data['rows'] = $rows;
            $data['rowStats'] = $rowStats;
        } elseif ($page === 'suppliers') {
            $q = DB::table('suppliers')->when($request->search, fn($b,$s)=>$b->where(fn($x)=>$x->where('name','like',"%$s%")->orWhere('business_name','like',"%$s%")->orWhere('phone','like',"%$s%")->orWhere('code','like',"%$s%")))->orderBy('name');
            $rows = $q->paginate(12)->withQueryString();
            $supplierIds = collect($rows->items())->pluck('id')->all();
            $purchaseStats = DB::table('purchases')->whereIn('supplier_id', $supplierIds)->select('supplier_id', DB::raw('count(*) as count'), DB::raw('coalesce(sum(total),0) as total'))->groupBy('supplier_id')->get()->keyBy('supplier_id');
            $openStats = DB::table('purchases')->whereIn('supplier_id', $supplierIds)->where('status', 'Open')->select('supplier_id', DB::raw('coalesce(sum(total),0) as charges'))->groupBy('supplier_id')->get()->keyBy('supplier_id');
            $paymentStats = DB::table('supplier_payments')->whereIn('supplier_id', $supplierIds)->whereNull('voided_at')->select('supplier_id', DB::raw('coalesce(sum(amount),0) as paid'))->groupBy('supplier_id')->get()->keyBy('supplier_id');
            $rowStats = [];
            foreach ($rows->items() as $r) {
                $count = (int)($purchaseStats->get($r->id)?->count ?? 0);
                $total = (string)($purchaseStats->get($r->id)?->total ?? '0.00');
                $charges = (string)($openStats->get($r->id)?->charges ?? '0.00');
                $paid = (string)($paymentStats->get($r->id)?->paid ?? '0.00');
                $opening = (string)($r->opening_balance ?? '0.00');
                $balance = bcsub(bcadd($opening, $charges, 2), $paid, 2);
                $rowStats[$r->id] = ['count'=>$count, 'total'=>$total, 'paid'=>$paid, 'balance'=>$balance];
            }
            $data['rows'] = $rows;
            $data['rowStats'] = $rowStats;
        } elseif ($page === 'orders') {
            $q = DB::table('orders')->join('customers','customers.id','=','orders.customer_id')->select('orders.*','customers.name as customer')
                ->when($request->search,fn($b,$s)=>$b->where(fn($x)=>$x->where('number','like',"%$s%" )->orWhere('customers.name','like',"%$s%")))
                ->when($request->active,fn($b)=>$b->whereIn('orders.status',['Pending','In Production','Ready for Delivery']))
                ->when($request->overdue,fn($b)=>$b->whereNotIn('orders.status',['Delivered','Cancelled'])->whereDate('orders.expected_at','<',today()))
                ->when($request->customer_id,fn($b,$s)=>$b->where('orders.customer_id',$s))
                ->when($request->status,fn($b,$s)=>$b->where('orders.status',$s))
                ->when($request->payment_status,function($b,$s){$comparison=$s==='Paid'?'>=':'<';$b->whereRaw('(select coalesce(sum(a.amount),0) from customer_payment_allocations a join customer_payments p on p.id=a.customer_payment_id where a.order_id=orders.id and p.voided_at is null) '.$comparison.' orders.total');})
                ->when($request->outstanding,fn($b)=>$b->whereRaw('(select coalesce(sum(a.amount),0) from customer_payment_allocations a join customer_payments p on p.id=a.customer_payment_id where a.order_id=orders.id and p.voided_at is null) < orders.total'))
                ->when($request->from,fn($b,$s)=>$b->whereDate('ordered_at','>=',$s))->when($request->to,fn($b,$s)=>$b->whereDate('ordered_at','<=',$s))->latest('ordered_at');
            $data['rows']=$q->paginate(12)->withQueryString(); $data['customersList']=DB::table('customers')->where('active',1)->orderBy('name')->get(); $data['orderReceivables']=DB::table('customers')->sum('opening_balance')+DB::table('orders')->whereNotIn('status',['Cancelled'])->sum('total')-DB::table('customer_payments')->whereNull('voided_at')->sum('amount'); $data['periodPayments']=DB::table('customer_payments')->whereNull('voided_at')->when($request->from,fn($b,$d)=>$b->whereDate('paid_at','>=',$d))->when($request->to,fn($b,$d)=>$b->whereDate('paid_at','<=',$d))->sum('amount');
        } elseif ($page === 'purchases') {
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
            $data['suppliersList'] = DB::table('suppliers')->where('active', 1)->orderBy('name')->get();
            $data['purchaseTotal'] = DB::table('purchases')->where('status', 'Open')->sum('total');
            $data['supplierPaymentsTotal'] = DB::table('supplier_payments')->whereNull('voided_at')->sum('amount');
        } elseif ($page === 'new-purchase') {
            abort_unless($request->user()->role !== 'Operational Staff', 403);
            $data['supplierList'] = DB::table('suppliers')->where('active', 1)->orderBy('name')->get();
            $data['selectedSupplier'] = $request->supplier_id;
        } elseif ($page === 'customer') {
            $data['record']=DB::table('customers')->where('id',$request->id)->first() ?? abort(404); $data['orders']=DB::table('orders')->where('customer_id',$request->id)->latest('ordered_at')->get(); $data['payments']=DB::table('customer_payments')->leftJoin('customer_payment_allocations','customer_payment_allocations.customer_payment_id','=','customer_payments.id')->leftJoin('orders','orders.id','=','customer_payment_allocations.order_id')->select('customer_payments.*','orders.number as order_number','customer_payment_allocations.amount as allocated_amount')->where('customer_payments.customer_id',$request->id)->whereNull('customer_payments.voided_at')->latest('paid_at')->get();
        } elseif ($page === 'supplier') {
            $data['record']=DB::table('suppliers')->where('id',$request->id)->first() ?? abort(404); $data['purchases']=DB::table('purchases')->where('supplier_id',$request->id)->latest('purchased_at')->get(); $data['payments']=DB::table('supplier_payments')->leftJoin('supplier_payment_allocations','supplier_payment_allocations.supplier_payment_id','=','supplier_payments.id')->leftJoin('purchases','purchases.id','=','supplier_payment_allocations.purchase_id')->select('supplier_payments.*','purchases.number as purchase_number','supplier_payment_allocations.amount as allocated_amount')->where('supplier_payments.supplier_id',$request->id)->whereNull('supplier_payments.voided_at')->latest('paid_at')->get();
        } elseif ($page === 'products') {
            $search = trim((string) $request->query('search', ''));
            $typeFilter = $request->query('product_type_id');
            $gradeFilter = $request->query('paper_grade');
            $paperTypeFilter = $request->query('paper_type');
            $statusFilter = $request->query('status', 'all');

            $productsQuery = \App\Models\Product::with('productType')
                ->when($search !== '', function ($q) use ($search) {
                    $like = '%' . $search . '%';
                    $q->where(function ($w) use ($like) {
                        $w->where('product_code', 'like', $like)
                            ->orWhere('name', 'like', $like)
                            ->orWhere('product_type', 'like', $like)
                            ->orWhere('paper_grade', 'like', $like)
                            ->orWhere('paper_type', 'like', $like);
                    });
                })
                ->when($typeFilter, fn($q, $t) => $q->where('product_type_id', $t))
                ->when($gradeFilter, fn($q, $g) => $q->where('paper_grade', $g))
                ->when($paperTypeFilter, fn($q, $pt) => $q->where('paper_type', $pt))
                ->when($statusFilter !== 'all', fn($q) => $q->where('status', $statusFilter))
                ->orderBy('name');

            $data['products'] = $productsQuery->paginate(15)->withQueryString();
            $data['productTypes'] = \App\Models\ProductType::orderBy('name')->get();
            $data['paperGrades'] = \App\Models\Product::whereNotNull('paper_grade')->where('paper_grade', '!=', '')->distinct()->orderBy('paper_grade')->pluck('paper_grade');
            $data['paperTypes'] = \App\Models\Product::whereNotNull('paper_type')->where('paper_type', '!=', '')->distinct()->orderBy('paper_type')->pluck('paper_type');
            $data['totalProducts'] = \App\Models\Product::count();
            $data['activeProducts'] = \App\Models\Product::where('active', true)->count();
            $data['inactiveProducts'] = \App\Models\Product::where('active', false)->count();
        } elseif ($page === 'product') {
            $product = \App\Models\Product::with('productType')->find($request->id) ?? abort(404);
            $data['record'] = $product;
            $data['orderHistory'] = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('customers', 'customers.id', '=', 'orders.customer_id')
                ->where('order_items.product_id', $product->id)
                ->select('orders.id as order_id', 'orders.number as order_number', 'orders.ordered_at', 'orders.status', 'customers.name as customer_name', 'order_items.quantity', 'order_items.unit', 'order_items.unit_price', 'order_items.line_total')
                ->latest('orders.ordered_at')
                ->limit(25)
                ->get();
        } elseif ($page === 'new-product' || $page === 'edit-product') {
            $data['editingProduct'] = $page === 'edit-product';
            $data['record'] = $page === 'edit-product'
                ? (\App\Models\Product::find($request->id) ?? abort(404))
                : null;
            $data['productTypes'] = \App\Models\ProductType::where('active', true)
                ->when($data['record']?->product_type_id, fn($q, $id) => $q->orWhere('id', $id))
                ->orderBy('name')
                ->get();
            $data['paperGrades'] = \App\Models\Product::whereNotNull('paper_grade')->where('paper_grade', '!=', '')->distinct()->orderBy('paper_grade')->pluck('paper_grade');
            $data['paperTypes'] = \App\Models\Product::whereNotNull('paper_type')->where('paper_type', '!=', '')->distinct()->orderBy('paper_type')->pluck('paper_type');
            $nextId = (int) DB::table('products')->max('id') + 1;
            $data['suggestedProductCode'] = 'PRD-' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
        } elseif ($page === 'new-order' || $page === 'edit-order') { $data['customersList']=DB::table('customers')->where('active',1)->orderBy('name')->get(); $data['editing']=$page==='edit-order'; $data['selectedCustomer']=$request->customer_id; if($page==='edit-order'){ $data['record']=DB::table('orders')->where('id',$request->id)->first() ?? abort(404); abort_unless($data['record']->status==='Pending',403,'Orders may only be edited before production begins.'); $data['selectedCustomer']=$data['record']->customer_id; $data['editItems']=DB::table('order_items')->where('order_id',$request->id)->get(); } }
        elseif ($page === 'employees') {
            $search = trim((string)$request->query('search', ''));
            $deptFilter = $request->query('department_id');
            $statusFilter = $request->query('status', 'all');

            $empQuery = \App\Models\Employee::with('department')
                ->when($search !== '', function($q) use ($search) {
                    $q->where(function($w) use ($search) {
                        $w->where('name', 'like', "%{$search}%")
                          ->orWhere('employee_code', 'like', "%{$search}%")
                          ->orWhere('phone', 'like', "%{$search}%")
                          ->orWhere('position', 'like', "%{$search}%");
                    });
                })
                ->when($deptFilter, fn($q, $d) => $q->where('department_id', $d))
                ->when($statusFilter !== 'all', fn($q) => $q->where('status', $statusFilter))
                ->orderBy('name');

            $data['employees'] = $empQuery->paginate(12)->withQueryString();
            $data['departments'] = \App\Models\Department::orderBy('name')->get();
            $data['attendance'] = \App\Models\EmployeeAttendance::whereDate('work_date', today())->get()->keyBy('employee_id');

            // Dashboard KPI metrics
            $data['totalEmployees'] = \App\Models\Employee::count();
            $data['activeEmployees'] = \App\Models\Employee::where('status', 'active')->count();
            $data['inactiveEmployees'] = \App\Models\Employee::where('status', 'inactive')->count();
            $data['presentToday'] = \App\Models\EmployeeAttendance::whereDate('work_date', today())->where('status', 'Present')->count();
            $data['absentToday'] = \App\Models\EmployeeAttendance::whereDate('work_date', today())->where('status', 'Absent')->count();
            $markedCount = \App\Models\EmployeeAttendance::whereDate('work_date', today())->distinct('employee_id')->count('employee_id');
            $data['notMarkedToday'] = max(0, $data['activeEmployees'] - $markedCount);

            $data['currentWeekPayroll'] = (float)\App\Models\Payroll::where('payment_status', 'Paid')
                ->whereDate('paid_at', '>=', now()->startOfWeek())
                ->whereDate('paid_at', '<=', now()->endOfWeek())
                ->sum('net_pay') + (float)DB::table('employee_payments')
                ->whereDate('paid_at', '>=', now()->startOfWeek())
                ->whereDate('paid_at', '<=', now()->endOfWeek())
                ->whereNotExists(function($q) {
                    $q->select(DB::raw(1))->from('payrolls')->whereColumn('payrolls.employee_id', 'employee_payments.employee_id')->whereDate('payrolls.paid_at', 'employee_payments.paid_at');
                })->sum('amount');

            $data['currentMonthPayroll'] = (float)\App\Models\Payroll::where('payment_status', 'Paid')
                ->whereDate('paid_at', '>=', now()->startOfMonth())
                ->whereDate('paid_at', '<=', now()->endOfMonth())
                ->sum('net_pay') + (float)DB::table('employee_payments')
                ->whereDate('paid_at', '>=', now()->startOfMonth())
                ->whereDate('paid_at', '<=', now()->endOfMonth())
                ->whereNotExists(function($q) {
                    $q->select(DB::raw(1))->from('payrolls')->whereColumn('payrolls.employee_id', 'employee_payments.employee_id')->whereDate('payrolls.paid_at', 'employee_payments.paid_at');
                })->sum('amount');

            $data['employeePayments'] = DB::table('employee_payments')->join('employees','employees.id','=','employee_payments.employee_id')->select('employee_payments.*','employees.name as employee')->whereDate('paid_at','>=',now()->startOfWeek())->whereDate('paid_at','<=',now()->endOfWeek())->latest('paid_at')->limit(30)->get();
            $data['paidThisWeek'] = $data['currentWeekPayroll'];

            $nextId = (int)DB::table('employees')->max('id') + 1;
            $data['nextEmployeeCode'] = 'EMP-' . str_pad((string)$nextId, 4, '0', STR_PAD_LEFT);
        }
        elseif ($page === 'employee') {
            $id = $request->query('id');
            $employee = \App\Models\Employee::with('department')->where('id', $id)->first() ?? abort(404);
            $tab = $request->query('tab', 'overview');
            $data['employee'] = $employee;
            $data['tab'] = $tab;
            $data['departments'] = \App\Models\Department::orderBy('name')->get();

            if ($tab === 'attendance') {
                $monthStr = $request->query('month', now()->format('Y-m'));
                $monthDate = \Carbon\Carbon::createFromFormat('Y-m', $monthStr)->startOfMonth();
                $monthStart = $monthDate->copy()->startOfMonth();
                $monthEnd = $monthDate->copy()->endOfMonth();

                $attendances = \App\Models\EmployeeAttendance::where('employee_id', $employee->id)
                    ->whereDate('work_date', '>=', $monthStart->toDateString())
                    ->whereDate('work_date', '<=', $monthEnd->toDateString())
                    ->orderBy('work_date')
                    ->get()
                    ->keyBy(fn($r) => $r->work_date->toDateString());

                $data['selectedMonth'] = $monthStr;
                $data['monthLabel'] = $monthDate->format('F Y');
                $data['prevMonth'] = $monthDate->copy()->subMonth()->format('Y-m');
                $data['nextMonth'] = $monthDate->copy()->addMonth()->format('Y-m');
                $data['monthAttendances'] = $attendances;

                $data['monthWorkingDays'] = $monthStart->diffInDays($monthEnd->copy()->min(today())) + 1;
                $data['monthPresentDays'] = $attendances->where('status', 'Present')->count();
                $data['monthAbsentDays'] = $attendances->where('status', 'Absent')->count();
                $data['monthTotalHours'] = (float)$attendances->sum('working_hours');
            } elseif ($tab === 'payroll') {
                $data['employeePayrolls'] = \App\Models\Payroll::with('payslip')
                    ->where('employee_id', $employee->id)
                    ->latest('period_start')
                    ->get();
                $data['totalPaidToEmployee'] = $data['employeePayrolls']->where('payment_status', 'Paid')->sum('net_pay');
                $data['totalPendingPayroll'] = $data['employeePayrolls']->where('payment_status', 'Unpaid')->sum('net_pay');
            } elseif ($tab === 'history') {
                $data['historyTimeline'] = \App\Models\EmployeeHistory::with('user')
                    ->where('employee_id', $employee->id)
                    ->latest('created_at')
                    ->get();
            }
        }
        elseif ($page === 'attendance') {
            $date = $request->query('date', today()->toDateString());
            $viewMode = $request->query('view', 'daily');
            $deptFilter = $request->query('department_id');
            $search = trim((string)$request->query('search', ''));

            $data['selectedDate'] = $date;
            $data['viewMode'] = $viewMode;
            $data['departments'] = \App\Models\Department::orderBy('name')->get();
            $data['attendanceMethod'] = DB::table('business_settings')->where('key', 'attendance_method')->value('value') ?: 'check_in_out';
            $data['standardHours'] = DB::table('business_settings')->where('key', 'standard_working_hours')->value('value') ?: '9';

            if ($viewMode === 'daily') {
                $empQuery = \App\Models\Employee::with('department')
                    ->where('status', 'active')
                    ->when($deptFilter, fn($q, $d) => $q->where('department_id', $d))
                    ->when($search !== '', fn($q) => $q->where(fn($w) => $w->where('name', 'like', "%{$search}%")->orWhere('employee_code', 'like', "%{$search}%")))
                    ->orderBy('name');

                $data['dailyEmployees'] = $empQuery->get();
                $data['dateAttendances'] = \App\Models\EmployeeAttendance::whereDate('work_date', $date)->get()->keyBy('employee_id');

                $data['dailyTotalActive'] = \App\Models\Employee::where('status', 'active')->count();
                $data['dailyPresent'] = $data['dateAttendances']->where('status', 'Present')->count();
                $data['dailyAbsent'] = $data['dateAttendances']->where('status', 'Absent')->count();
                $data['dailyCheckedIn'] = $data['dateAttendances']->filter(fn($a) => $a->checked_in_at && !$a->checked_out_at)->count();
                $data['dailyNotMarked'] = max(0, $data['dailyEmployees']->count() - $data['dateAttendances']->count());
            } else {
                $month = $request->query('month', now()->format('Y-m'));
                $empId = $request->query('employee_id');
                $status = $request->query('status');

                $histQuery = \App\Models\EmployeeAttendance::with(['employee.department', 'recordedBy'])
                    ->when($month, function($q, $m) {
                        $start = \Carbon\Carbon::createFromFormat('Y-m', $m)->startOfMonth()->toDateString();
                        $end = \Carbon\Carbon::createFromFormat('Y-m', $m)->endOfMonth()->toDateString();
                        $q->whereDate('work_date', '>=', $start)->whereDate('work_date', '<=', $end);
                    })
                    ->when($empId, fn($q, $id) => $q->where('employee_id', $id))
                    ->when($status, fn($q, $st) => $q->where('status', $st))
                    ->when($deptFilter, function($q, $d) {
                        $q->whereHas('employee', fn($w) => $w->where('department_id', $d));
                    })
                    ->latest('work_date');

                $data['historyRecords'] = $histQuery->paginate(25)->withQueryString();
                $data['allEmployeesList'] = \App\Models\Employee::orderBy('name')->get();
                $data['historyMonth'] = $month;
            }
        }
        elseif ($page === 'payroll') {
            abort_unless($request->user()->role !== 'Operational Staff', 403);
            $periodType = $request->query('period_type');
            $status = $request->query('payment_status');
            $empFilter = $request->query('employee_id');
            $deptFilter = $request->query('department_id');

            $payrollQuery = \App\Models\Payroll::with(['employee.department', 'payslip', 'paidBy'])
                ->when($periodType, fn($q, $pt) => $q->where('period_type', $pt))
                ->when($status, fn($q, $st) => $q->where('payment_status', $st))
                ->when($empFilter, fn($q, $eid) => $q->where('employee_id', $eid))
                ->when($deptFilter, function($q, $did) {
                    $q->whereHas('employee', fn($w) => $w->where('department_id', $did));
                })
                ->latest('period_start');

            $data['payrolls'] = $payrollQuery->paginate(15)->withQueryString();
            $data['departments'] = \App\Models\Department::orderBy('name')->get();
            $data['activeEmployees'] = \App\Models\Employee::where('status', 'active')->orderBy('name')->get();

            $data['currentWeekTotal'] = (float)\App\Models\Payroll::where('payment_status', 'Paid')
                ->whereDate('paid_at', '>=', now()->startOfWeek())
                ->whereDate('paid_at', '<=', now()->endOfWeek())
                ->sum('net_pay');

            $data['currentMonthTotal'] = (float)\App\Models\Payroll::where('payment_status', 'Paid')
                ->whereDate('paid_at', '>=', now()->startOfMonth())
                ->whereDate('paid_at', '<=', now()->endOfMonth())
                ->sum('net_pay');

            $data['pendingUnpaidTotal'] = (float)\App\Models\Payroll::where('payment_status', 'Unpaid')->sum('net_pay');
            $data['totalPaidOverall'] = (float)\App\Models\Payroll::where('payment_status', 'Paid')->sum('net_pay');
        }
        elseif ($page === 'departments') {
            abort_unless($request->user()->role !== 'Operational Staff', 403);
            $data['departments'] = \App\Models\Department::withCount('employees')->orderBy('name')->get();
            $data['unassignedCount'] = \App\Models\Employee::whereNull('department_id')->count();
        } elseif ($page === 'expenses') {
            abort_unless($request->user()->role!=='Operational Staff',403);
            $period = $request->query('period','daily'); abort_unless(in_array($period,['daily','weekly','monthly'],true),404);
            $start = $period==='daily' ? today() : ($period==='weekly' ? now()->startOfWeek()->toDateString() : now()->startOfMonth()->toDateString());
            $end = $period==='daily' ? today() : ($period==='weekly' ? now()->endOfWeek()->toDateString() : now()->endOfMonth()->toDateString());
            $data['expensePeriod']=$period; $data['expenseStart']=$start; $data['expenseEnd']=$end;
            $categoryFilter=$request->query('category');
            $data['dailyExpenseTotal']=DB::table('expenses')->whereNull('voided_at')->whereDate('spent_at',today())->when($categoryFilter,fn($q,$c)=>$q->where('category',$c))->sum('amount');
            $data['weeklyExpenseTotal']=DB::table('expenses')->whereNull('voided_at')->whereDate('spent_at','>=',now()->startOfWeek()->toDateString())->whereDate('spent_at','<=',now()->endOfWeek()->toDateString())->when($categoryFilter,fn($q,$c)=>$q->where('category',$c))->sum('amount');
            $data['monthlyExpenseTotal']=DB::table('expenses')->whereNull('voided_at')->whereDate('spent_at','>=',now()->startOfMonth()->toDateString())->whereDate('spent_at','<=',now()->endOfMonth()->toDateString())->when($categoryFilter,fn($q,$c)=>$q->where('category',$c))->sum('amount');
            $expenseQuery=DB::table('expenses')->whereNull('voided_at')->whereDate('spent_at','>=',$start)->whereDate('spent_at','<=',$end)->when($request->category,fn($q,$category)=>$q->where('category',$category));
            $data['expenses']=$expenseQuery->orderByDesc('spent_at')->paginate(20)->withQueryString();
            $data['expenseTotal']=(clone $expenseQuery)->sum('amount');
            $data['expenseCategories']=DB::table('expenses')->whereNull('voided_at')->select('category')->distinct()->orderBy('category')->pluck('category');
        }
        elseif ($page === 'order') { $data['record']=DB::table('orders')->join('customers','customers.id','=','orders.customer_id')->select('orders.*','customers.name as customer','customers.code as customer_code')->where('orders.id',$request->id)->first() ?? abort(404); $data['items']=DB::table('order_items')->where('order_id',$request->id)->get(); $data['payments']=DB::table('customer_payments')->join('customer_payment_allocations','customer_payment_allocations.customer_payment_id','=','customer_payments.id')->where('customer_payment_allocations.order_id',$request->id)->whereNull('customer_payments.voided_at')->select('customer_payments.*','customer_payment_allocations.amount as allocated_amount')->latest('paid_at')->get(); $data['paid']=DB::table('customer_payment_allocations')->join('customer_payments','customer_payments.id','=','customer_payment_allocations.customer_payment_id')->where('customer_payment_allocations.order_id',$request->id)->whereNull('customer_payments.voided_at')->sum('customer_payment_allocations.amount'); }
        elseif ($page === 'new-customer' || $page === 'new-supplier') { $data['record']=$request->id ? DB::table($page==='new-customer'?'customers':'suppliers')->where('id',$request->id)->first() ?? abort(404) : null; }
        elseif ($page === 'new-purchase') { $data['supplierList']=DB::table('suppliers')->where('active',1)->orderBy('name')->get(); }
        elseif ($page === 'transactions') { abort_unless($request->user()->role!=='Operational Staff',403); $data['customerTransactions']=DB::table('customer_payments')->join('customers','customers.id','=','customer_payments.customer_id')->whereNull('voided_at')->select('customer_payments.*','customers.name as party_name','customers.code as party_code')->when($request->from,fn($q,$v)=>$q->whereDate('paid_at','>=',$v))->when($request->to,fn($q,$v)=>$q->whereDate('paid_at','<=',$v))->latest('paid_at')->paginate(20,['*'],'customer_page')->withQueryString(); $data['supplierTransactions']=DB::table('supplier_payments')->join('suppliers','suppliers.id','=','supplier_payments.supplier_id')->whereNull('voided_at')->select('supplier_payments.*','suppliers.name as party_name','suppliers.code as party_code')->when($request->from,fn($q,$v)=>$q->whereDate('paid_at','>=',$v))->when($request->to,fn($q,$v)=>$q->whereDate('paid_at','<=',$v))->latest('paid_at')->paginate(20,['*'],'supplier_page')->withQueryString(); }
        elseif ($page === 'allocate') { abort_unless($request->user()->role!=='Operational Staff',403); $type=$request->query('type','customer'); abort_unless(in_array($type,['customer','supplier']),404); $data['allocationType']=$type; $table=$type.'_payments'; $data['allocationPayment']=DB::table($table)->where('id',$request->payment_id)->whereNull('voided_at')->first() ?? abort(404); $data['allocationTargets']=$type==='customer'?DB::table('orders')->where('customer_id',$data['allocationPayment']->customer_id)->whereNotIn('status',['Cancelled'])->whereRaw('total > (select coalesce(sum(a.amount),0) from customer_payment_allocations a join customer_payments p on p.id=a.customer_payment_id where a.order_id=orders.id and p.voided_at is null)')->orderByDesc('ordered_at')->get():DB::table('purchases')->where('supplier_id',$data['allocationPayment']->supplier_id)->where('status','Open')->whereRaw('total > (select coalesce(sum(a.amount),0) from supplier_payment_allocations a join supplier_payments p on p.id=a.supplier_payment_id where a.purchase_id=purchases.id and p.voided_at is null)')->orderByDesc('purchased_at')->get(); }
        elseif ($page === 'production') { $data['orders']=DB::table('orders')->join('customers','customers.id','=','orders.customer_id')->select('orders.*','customers.name as customer')->whereIn('orders.status',['Pending','In Production','Ready for Delivery'])->orderBy('expected_at')->paginate(20)->withQueryString(); }
        elseif ($page === 'users') { abort_unless($request->user()->role==='Administrator / Owner',403); $data['users']=DB::table('users')->orderBy('name')->paginate(20); }
        elseif ($page === 'settings') { abort_unless($request->user()->role==='Administrator / Owner',403); $data['settings']=DB::table('business_settings')->orderBy('key')->get(); }
        elseif ($page === 'audit') { abort_unless($request->user()->role==='Administrator / Owner',403); $data['logs']=DB::table('audit_logs')->leftJoin('users','users.id','=','audit_logs.user_id')->select('audit_logs.*','users.name as actor')->latest('audit_logs.created_at')->paginate(30); }
        elseif ($page === 'imports') { abort_unless($request->user()->role==='Administrator / Owner',403); $type=$request->query('type','customer'); abort_unless(in_array($type,['customer','supplier']),404); $data['importType']=$type; $data['importPreview']=$request->session()->get('factory_import_'.$type); }
        elseif ($page === 'reports') {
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
        $data['ledger'] = app(OperationalLedger::class);
        return view('factory', $data);
    }

    public function saveEmployee(Request $request, AuditLogger $audit)
    {
        $v=$request->validate(['name'=>'required|string|max:160','phone'=>'nullable|string|max:60','role'=>'nullable|string|max:120','joined_at'=>'nullable|date','weekly_pay'=>'required|numeric|min:0|decimal:0,2']);
        $id=DB::table('employees')->insertGetId($v+['active'=>true,'created_at'=>now(),'updated_at'=>now()]);
        $audit->record('created','employee',$id,null,$v);
        return redirect('/?page_name=employees')->with('success','Employee added.');
    }

    public function markAttendance(Request $request, int $id, AuditLogger $audit)
    {
        $employee=DB::table('employees')->where('id',$id)->where('active',true)->first() ?? abort(404);
        $action=$request->validate(['action'=>'required|in:present,absent,check_in,check_out'])['action'];
        $row=DB::table('employee_attendance')->where('employee_id',$employee->id)->whereDate('work_date',today())->first();
        $values=['employee_id'=>$employee->id,'work_date'=>today()->toDateString(),'recorded_by'=>auth()->id(),'updated_at'=>now()];
        if($action==='absent') $values += ['status'=>'Absent','checked_in_at'=>null,'checked_out_at'=>null];
        if($action==='present') $values += ['status'=>'Present','checked_in_at'=>null,'checked_out_at'=>null];
        if($action==='check_in') { abort_if($row && $row->checked_in_at && !$row->checked_out_at,422,'This employee is already checked in.'); $values += ['status'=>'Present','checked_in_at'=>now(),'checked_out_at'=>null]; }
        if($action==='check_out') { abort_unless($row && $row->checked_in_at && !$row->checked_out_at,422,'Check this employee in before checking out.'); $values += ['status'=>'Present','checked_in_at'=>$row->checked_in_at,'checked_out_at'=>now()]; }
        if($row) DB::table('employee_attendance')->where('id',$row->id)->update($values); else DB::table('employee_attendance')->insert($values+['created_at'=>now()]);
        $audit->record('attendance_'.$action,'employee',$employee->id,$row?(array)$row:null,$values);
        return back()->with('success','Attendance updated for '.$employee->name.'.');
    }

    public function payEmployee(Request $request, int $id, AuditLogger $audit)
    {
        $employee=DB::table('employees')->where('id',$id)->where('active',true)->first() ?? abort(404);
        $v=$request->validate(['paid_at'=>'required|date','amount'=>'required|numeric|min:0.01|decimal:0,2','notes'=>'nullable|string|max:1000']);
        $paymentId=DB::table('employee_payments')->insertGetId($v+['employee_id'=>$employee->id,'recorded_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]);
        $audit->record('weekly_pay_recorded','employee_payment',$paymentId,null,$v+['employee_id'=>$employee->id]);
        return back()->with('success','Employee pay recorded.');
    }

    public function saveExpense(Request $request, AuditLogger $audit, \App\Services\DocumentNumber $numbers)
    {
        $v=$request->validate(['spent_at'=>'required|date','description'=>'required|string|max:255','category'=>'required|string|max:100','amount'=>'required|numeric|min:0.01|decimal:0,2','notes'=>'nullable|string|max:2000']);
        $id=DB::table('expenses')->insertGetId($v+['number'=>$numbers->next('expense','EXP'),'method'=>'Cash','recorded_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]);
        $audit->record('created','expense',$id,null,$v);
        return redirect('/?page_name=expenses&period=daily')->with('success','Expense recorded.');
    }

    public function saveParty(Request $request, string $type, AuditLogger $audit)
    {
        abort_unless(in_array($type,['customer','supplier']),404); $table=$type.'s';
        $v=$request->validate(['name'=>'required|string|max:160','business_name'=>'nullable|string|max:160','phone'=>'nullable|string|max:60','address'=>'nullable|string|max:2000','notes'=>'nullable|string|max:4000']);
        if ($request->id) { $before=(array)DB::table($table)->where('id',$request->id)->first() ?? abort(404); DB::table($table)->where('id',$request->id)->update($v+['updated_at'=>now()]); $id=$request->id; $audit->record('updated',$type,$id,$before,$v); }
        else { $id=DB::transaction(function()use($table,$type,$v){$last=(int)DB::table($table)->lockForUpdate()->max('id')+1; return DB::table($table)->insertGetId($v+['code'=>strtoupper(substr($type,0,3)).'-'.str_pad((string)$last,4,'0',STR_PAD_LEFT),'created_at'=>now(),'updated_at'=>now()]);}); $audit->record('created',$type,$id,null,$v); }
        return redirect('/?page_name='.$type.'&id='.$id)->with('success',ucfirst($type).' saved successfully.');
    }

    public function toggleParty(Request $request,string $type,int $id,AuditLogger $audit)
    {
        abort_unless(in_array($type,['customer','supplier']),404);$table=$type.'s';$party=DB::table($table)->where('id',$id)->first() ?? abort(404);$active=!$party->active;DB::table($table)->where('id',$id)->update(['active'=>$active,'updated_at'=>now()]);$audit->record($active?'activated':'archived',$type,$id,['active'=>(bool)$party->active],['active'=>$active]);return back()->with('success',ucfirst($type).($active?' restored.':' archived.'));
    }

    public function saveOrder(Request $request, OrderPricingService $pricing, AuditLogger $audit, \App\Services\DocumentNumber $numbers)
    {
        $v=$request->validate(['customer_id'=>'nullable|required_without:new_customer.name|exists:customers,id','new_customer.name'=>'nullable|required_without:customer_id|string|max:160','new_customer.business_name'=>'nullable|string|max:160','new_customer.phone'=>'nullable|string|max:60','new_customer.address'=>'nullable|string|max:2000','new_customer.notes'=>'nullable|string|max:4000','expected_at'=>'nullable|date','notes'=>'nullable|string|max:4000','initial_payment'=>'nullable|numeric|min:0|decimal:0,2','payment_method'=>'nullable|string|max:40','items'=>'required|array|min:1','items.*.product_id'=>'nullable|integer|exists:products,id','items.*.product_type'=>'required_without:items.*.product_id|nullable|string|max:120','items.*.paper_grade'=>'nullable|string|max:120','items.*.paper_type'=>'nullable|string|max:120','items.*.length'=>'nullable|numeric|min:0|decimal:0,2','items.*.width'=>'nullable|numeric|min:0|decimal:0,2','items.*.height'=>'nullable|numeric|min:0|decimal:0,2','items.*.unit'=>'required|string|max:20','items.*.quantity'=>'required|integer|min:1','items.*.unit_price'=>'required|numeric|min:0|decimal:0,2','items.*.notes'=>'nullable|string|max:1000']);
        $preparedItems=$this->prepareOrderItems($v['items'],$pricing);
        $total=$pricing->orderTotal($preparedItems); abort_if(bccomp((string)($v['initial_payment']??0),$total,2)>0,422,'Initial payment cannot exceed the order total.');
        $created=DB::transaction(function() use($v,$preparedItems,$total,$numbers) { $customerId=$v['customer_id']??null; $newCustomer=null; if(!$customerId){$newCustomer=$v['new_customer'];$next=(int)DB::table('customers')->lockForUpdate()->max('id')+1;$customerId=DB::table('customers')->insertGetId(['code'=>'CUS-'.str_pad((string)$next,4,'0',STR_PAD_LEFT),'name'=>$newCustomer['name'],'business_name'=>$newCustomer['business_name']??null,'phone'=>$newCustomer['phone']??null,'address'=>$newCustomer['address']??null,'notes'=>$newCustomer['notes']??null,'active'=>true,'created_at'=>now(),'updated_at'=>now()]);} $number=$numbers->next('order','ORD'); $id=DB::table('orders')->insertGetId(['number'=>$number,'customer_id'=>$customerId,'ordered_at'=>now(),'expected_at'=>$v['expected_at']??null,'status'=>'Pending','delivery_status'=>'Pending','total'=>$total,'notes'=>$v['notes']??null,'created_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]); foreach($preparedItems as $item) DB::table('order_items')->insert($item+['order_id'=>$id,'created_at'=>now(),'updated_at'=>now()]); $pay=(float)($v['initial_payment']??0); if($pay>0) { $paymentId=DB::table('customer_payments')->insertGetId(['customer_id'=>$customerId,'order_id'=>$id,'paid_at'=>now(),'amount'=>$pay,'method'=>$v['payment_method']??'Cash','number'=>$numbers->next('customer_payment','CR'),'recorded_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]); DB::table('customer_payment_allocations')->insert(['customer_payment_id'=>$paymentId,'order_id'=>$id,'amount'=>$pay,'created_at'=>now(),'updated_at'=>now()]); } DB::table('order_status_histories')->insert(['order_id'=>$id,'from_status'=>null,'to_status'=>'Pending','changed_at'=>now(),'changed_by'=>auth()->user()?->name,'created_at'=>now(),'updated_at'=>now()]); return ['order_id'=>$id,'customer_id'=>$customerId,'new_customer'=>$newCustomer]; });
        $orderId=$created['order_id'];
        if($created['new_customer']) $audit->record('created','customer',$created['customer_id'],null,$created['new_customer']);
        $audit->record('created','order',$orderId,null,['number'=>DB::table('orders')->where('id',$orderId)->value('number'),'total'=>$total,'customer_id'=>$created['customer_id']]);
        return redirect('/?page_name=order&id='.$orderId)->with('success',($created['new_customer']?'Customer added and order created. ':'Order created. ').'Prices are manually entered and must be approved by the factory.');
    }

    public function updateOrder(Request $request, int $id)
    {
        $v=$request->validate(['status'=>'required|in:Pending,In Production,Ready for Delivery,Delivered,Cancelled','delivery_status'=>'required|in:Pending,Scheduled,Delivered,Collected','delivery_method'=>'nullable|string|max:80','dispatched_at'=>'nullable|date','delivery_notes'=>'nullable|string|max:4000']); abort_if(auth()->user()->role==='Operational Staff' && $v['status']==='Cancelled',403); $oldRow=DB::table('orders')->where('id',$id)->first() ?? abort(404); if($v['status']==='Cancelled'){ $allocated=DB::table('customer_payment_allocations')->join('customer_payments','customer_payments.id','=','customer_payment_allocations.customer_payment_id')->where('order_id',$id)->whereNull('voided_at')->sum('customer_payment_allocations.amount'); abort_if(bccomp((string)$allocated,'0.00',2)>0,422,'This order has allocated payments. Reallocate or refund those payments before cancellation.'); } DB::transaction(function()use($id,$v,$oldRow){ DB::table('orders')->where('id',$id)->update($v+['updated_at'=>now()]); if($oldRow->status!==$v['status']) DB::table('order_status_histories')->insert(['order_id'=>$id,'from_status'=>$oldRow->status,'to_status'=>$v['status'],'changed_at'=>now(),'changed_by'=>auth()->user()->name,'created_at'=>now(),'updated_at'=>now()]); }); app(AuditLogger::class)->record('updated','order',$id,(array)$oldRow,$v); return back()->with('success','Order and delivery status updated.');
    }

    public function updateOrderDetails(Request $request, int $id, OrderPricingService $pricing, AuditLogger $audit)
    {
        $v=$request->validate(['customer_id'=>'required|exists:customers,id','expected_at'=>'nullable|date','notes'=>'nullable|string|max:4000','items'=>'required|array|min:1','items.*.product_id'=>'nullable|integer|exists:products,id','items.*.product_type'=>'required_without:items.*.product_id|nullable|string|max:120','items.*.paper_grade'=>'nullable|string|max:120','items.*.paper_type'=>'nullable|string|max:120','items.*.length'=>'nullable|numeric|min:0|decimal:0,2','items.*.width'=>'nullable|numeric|min:0|decimal:0,2','items.*.height'=>'nullable|numeric|min:0|decimal:0,2','items.*.unit'=>'required|string|max:20','items.*.quantity'=>'required|integer|min:1','items.*.unit_price'=>'required|numeric|min:0|decimal:0,2','items.*.notes'=>'nullable|string|max:1000']);
        $existingProductIds=DB::table('order_items')->where('order_id',$id)->whereNotNull('product_id')->pluck('product_id')->map(fn($pid)=>(int)$pid)->all();
        $preparedItems=$this->prepareOrderItems($v['items'],$pricing,$existingProductIds);
        $total=$pricing->orderTotal($preparedItems);
        DB::transaction(function()use($id,$v,$preparedItems,$total,$audit){$order=DB::table('orders')->where('id',$id)->lockForUpdate()->first() ?? abort(404);abort_unless($order->status==='Pending',403,'Orders may only be edited before production begins.');$paid=DB::table('customer_payment_allocations')->join('customer_payments','customer_payments.id','=','customer_payment_allocations.customer_payment_id')->where('customer_payment_allocations.order_id',$id)->whereNull('customer_payments.voided_at')->sum('customer_payment_allocations.amount');abort_if(bccomp((string)$paid,$total,2)>0,422,'Revised order total cannot be lower than payments already allocated.');$before=['customer_id'=>$order->customer_id,'total'=>$order->total,'expected_at'=>$order->expected_at,'notes'=>$order->notes,'items'=>DB::table('order_items')->where('order_id',$id)->get()->toArray()];DB::table('orders')->where('id',$id)->update(['customer_id'=>$v['customer_id'],'total'=>$total,'expected_at'=>$v['expected_at']??null,'notes'=>$v['notes']??null,'updated_at'=>now()]);DB::table('order_items')->where('order_id',$id)->delete();foreach($preparedItems as $item)DB::table('order_items')->insert($item+['order_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);$audit->record('edited','order',$id,$before,['customer_id'=>$v['customer_id'],'total'=>$total,'items'=>$preparedItems]);});return redirect('/?page_name=order&id='.$id)->with('success','Order details updated.');
    }

    private function prepareOrderItems(array $items, OrderPricingService $pricing, array $allowedInactiveProductIds = []): array
    {
        $productIds = collect($items)->pluck('product_id')->filter()->unique()->values()->all();
        $products = $productIds ? \App\Models\Product::whereIn('id', $productIds)->get()->keyBy('id') : collect();
        $prepared = [];

        foreach ($items as $item) {
            $productId = !empty($item['product_id']) ? (int) $item['product_id'] : null;
            if ($productId) {
                $product = $products->get($productId) ?? abort(422, 'Selected product was not found.');
                abort_unless(
                    $product->active || in_array($product->id, $allowedInactiveProductIds, true),
                    422,
                    "Product '{$product->name}' is inactive and cannot be selected for an order."
                );
                $productCode = $product->product_code;
                $productName = $product->name;
                $productType = $product->product_type;
                $paperGrade = $product->paper_grade;
                $paperType = $product->paper_type;
            } else {
                $productCode = null;
                $productName = null;
                $productType = $item['product_type'];
                $paperGrade = $item['paper_grade'] ?? null;
                $paperType = $item['paper_type'] ?? null;
            }

            $prepared[] = [
                'product_id' => $productId,
                'product_code' => $productCode,
                'product_name' => $productName,
                'product_type' => $productType,
                'paper_grade' => $paperGrade,
                'paper_type' => $paperType,
                'length' => $item['length'] ?? null,
                'width' => $item['width'] ?? null,
                'height' => $item['height'] ?? null,
                'unit' => $item['unit'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'line_total' => $pricing->lineTotal($item['quantity'], $item['unit_price']),
                'notes' => $item['notes'] ?? null,
            ];
        }

        return $prepared;
    }

    public function payment(Request $request, string $type, AuditLogger $audit, \App\Services\DocumentNumber $numbers)
    {
        abort_unless(in_array($type,['customer','supplier']),404); $v=$request->validate(['party_id'=>'required|integer','order_id'=>'nullable|integer','purchase_id'=>'nullable|integer','amount'=>'required|numeric|min:0.01|decimal:0,2','method'=>'required|string|max:40','paid_at'=>'required|date','reference'=>'nullable|string|max:120','notes'=>'nullable|string|max:2000']); $table=$type.'_payments'; $party=$type.'_id';
        $paymentId=DB::transaction(function()use($v,$table,$party,$type,$numbers){ $target=$type==='customer'?'order_id':'purchase_id'; $targetId=$v[$target]??null; if($targetId){$record=DB::table($type==='customer'?'orders':'purchases')->where('id',$targetId)->lockForUpdate()->first(); abort_unless($record && $record->{$type.'_id'}==$v['party_id'],404);$allocTable=$type==='customer'?'customer_payment_allocations':'supplier_payment_allocations';$paymentKey=$type.'_payment_id';$allocated=DB::table($allocTable.' as a')->join($table.' as p','p.id','=','a.'.$paymentKey)->where('a.'.$target,$targetId)->whereNull('p.voided_at')->sum('a.amount'); if(bccomp((string)$v['amount'],bcsub((string)$record->total,(string)$allocated,2),2)>0) abort(422,'Payment exceeds the outstanding balance.');} $id=DB::table($table)->insertGetId([$party=>$v['party_id'],$target=>$targetId,'paid_at'=>$v['paid_at'],'amount'=>$v['amount'],'method'=>$v['method'],'reference'=>$v['reference']??null,'notes'=>$v['notes']??null,'number'=>$numbers->next($type.'_payment',$type==='customer'?'CR':'SP'),'recorded_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]); if($targetId) DB::table($type==='customer'?'customer_payment_allocations':'supplier_payment_allocations')->insert([$type.'_payment_id'=>$id,$target=>$targetId,'amount'=>$v['amount'],'created_at'=>now(),'updated_at'=>now()]); return $id; }); $audit->record('created',$type.'_payment',$paymentId,null,['amount'=>$v['amount'],'method'=>$v['method']]); return back()->with('success','Payment recorded.');
    }

    public function savePurchase(Request $request, \App\Services\DocumentNumber $numbers, AuditLogger $audit)
    {
        $v=$request->validate(['supplier_id'=>'required|exists:suppliers,id','purchased_at'=>'required|date','description'=>'required|string|max:180','total'=>'required|numeric|min:0.01|decimal:0,2','notes'=>'nullable|string|max:2000','initial_payment'=>'nullable|numeric|min:0|decimal:0,2']); abort_if(bccomp((string)($v['initial_payment']??0),(string)$v['total'],2)>0,422,'Initial payment cannot exceed purchase total.'); $id=DB::transaction(function()use($v,$numbers){$id=DB::table('purchases')->insertGetId(['number'=>$numbers->next('purchase','PUR'),'supplier_id'=>$v['supplier_id'],'purchased_at'=>$v['purchased_at'],'description'=>$v['description'],'total'=>$v['total'],'notes'=>$v['notes']??null,'created_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]); if(($v['initial_payment']??0)>0) { $pid=DB::table('supplier_payments')->insertGetId(['number'=>$numbers->next('supplier_payment','SP'),'supplier_id'=>$v['supplier_id'],'purchase_id'=>$id,'paid_at'=>now(),'amount'=>$v['initial_payment'],'method'=>'Cash','recorded_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]); DB::table('supplier_payment_allocations')->insert(['supplier_payment_id'=>$pid,'purchase_id'=>$id,'amount'=>$v['initial_payment'],'created_at'=>now(),'updated_at'=>now()]); } return $id;}); $audit->record('created','purchase',$id,null,['supplier_id'=>$v['supplier_id'],'total'=>$v['total']]); return back()->with('success','Purchase recorded.');
    }

    public function supplierPayment(Request $request, AuditLogger $audit, \App\Services\DocumentNumber $numbers)
    {
        $v=$request->validate(['supplier_id'=>'required|exists:suppliers,id','purchase_id'=>'nullable|exists:purchases,id','paid_at'=>'required|date','amount'=>'required|numeric|min:0.01|decimal:0,2','method'=>'required|string|max:40','reference'=>'nullable|string|max:120','notes'=>'nullable|string|max:2000']);
        $id=DB::transaction(function()use($v,$numbers){$purchase=null;if($v['purchase_id']){$purchase=DB::table('purchases')->where('id',$v['purchase_id'])->lockForUpdate()->first() ?? abort(404);abort_unless($purchase->supplier_id==$v['supplier_id'],422);$allocated=DB::table('supplier_payment_allocations as a')->join('supplier_payments as p','p.id','=','a.supplier_payment_id')->where('a.purchase_id',$purchase->id)->whereNull('p.voided_at')->sum('a.amount');abort_if(bccomp((string)$v['amount'],bcsub((string)$purchase->total,(string)$allocated,2),2)>0,422,'Payment exceeds the outstanding balance.');}$id=DB::table('supplier_payments')->insertGetId(['number'=>$numbers->next('supplier_payment','SP'),'supplier_id'=>$v['supplier_id'],'purchase_id'=>$v['purchase_id']??null,'paid_at'=>$v['paid_at'],'amount'=>$v['amount'],'method'=>$v['method'],'reference'=>$v['reference']??null,'notes'=>$v['notes']??null,'recorded_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]);if($purchase)DB::table('supplier_payment_allocations')->insert(['supplier_payment_id'=>$id,'purchase_id'=>$purchase->id,'amount'=>$v['amount'],'created_at'=>now(),'updated_at'=>now()]);return $id;});$audit->record('created','supplier_payment',$id,null,['amount'=>$v['amount'],'purchase_id'=>$v['purchase_id']??null]);return back()->with('success','Supplier payment recorded.');
    }

    public function allocatePayment(Request $request,string $type,int $id,AuditLogger $audit)
    {
        abort_unless(in_array($type,['customer','supplier']),404);$v=$request->validate(['allocations'=>'required|array|min:1','allocations.*.document_id'=>'required|integer|distinct','allocations.*.amount'=>'required|numeric|min:0.01|decimal:0,2']);$customer=$type==='customer';$payTable=$type.'_payments';$allocTable=$type.'_payment_allocations';$foreign=$type.'_payment_id';$docKey=$customer?'order_id':'purchase_id';$payment=DB::table($payTable)->where('id',$id)->whereNull('voided_at')->first() ?? abort(404);
        DB::transaction(function()use($v,$customer,$type,$payTable,$allocTable,$foreign,$docKey,$id,$payment){$locked=DB::table($payTable)->where('id',$id)->lockForUpdate()->first() ?? abort(404);$already=DB::table($allocTable)->where($foreign,$id)->sum('amount');$remaining=bcsub((string)$locked->amount,(string)$already,2);$submitted='0.00';$ids=[];foreach($v['allocations'] as $entry){$submitted=bcadd($submitted,(string)$entry['amount'],2);$ids[]=(int)$entry['document_id'];}abort_if(bccomp($submitted,$remaining,2)>0,422,'Allocation exceeds the unallocated payment amount.');$docTable=$customer?'orders':'purchases';$docParty=$type.'_id';$docs=DB::table($docTable)->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');foreach($v['allocations'] as $entry){$doc=$docs->get((int)$entry['document_id']);abort_unless($doc && $doc->{$docParty}==$payment->{$docParty},422,'Selected document does not belong to this party.');abort_if($customer && $doc->status==='Cancelled',422,'Cancelled orders cannot receive payment allocations.');abort_if(!$customer && $doc->status!=='Open',422,'Closed purchases cannot receive payment allocations.');$alreadyForDoc=DB::table($allocTable.' as a')->join($payTable.' as p','p.id','=','a.'.$foreign)->where('a.'.$docKey,$doc->id)->whereNull('p.voided_at')->sum('a.amount');abort_if(bccomp((string)$entry['amount'],bcsub((string)$doc->total,(string)$alreadyForDoc,2),2)>0,422,'Allocation exceeds document balance.');DB::table($allocTable)->insert([$foreign=>$id,$docKey=>$doc->id,'amount'=>$entry['amount'],'created_at'=>now(),'updated_at'=>now()]);}});$audit->record('allocated',$type.'_payment',$id,null,$v['allocations']);return back()->with('success','Payment allocations saved.');
    }

    public function voidPayment(Request $request, string $type, int $id, AuditLogger $audit)
    {
        abort_unless(in_array($type,['customer','supplier']),404); $request->validate(['reason'=>'required|string|min:5|max:1000']); $table=$type.'_payments'; $row=DB::table($table)->where('id',$id)->whereNull('voided_at')->first() ?? abort(404);
        DB::transaction(function()use($table,$row,$id,$request){ DB::table($table)->where('id',$id)->update(['voided_at'=>now(),'voided_by'=>auth()->id(),'void_reason'=>$request->reason,'updated_at'=>now()]); }); $audit->record('voided',$type.'_payment',$id,(array)$row,['reason'=>$request->reason]); return back()->with('success','Payment voided with audit history retained.');
    }

    public function saveSetting(Request $request, AuditLogger $audit)
    {
        abort_unless(auth()->user()->role==='Administrator / Owner',403);
        $v=$request->validate([
            'key'=>'required|in:factory_name,factory_address,factory_phone,currency,timezone,document_footer,attendance_method,standard_working_hours,work_start_time,work_end_time',
            'value'=>'nullable|string|max:1000'
        ]);
        if($v['key']==='timezone')$request->validate(['value'=>'required|timezone']);
        $before=DB::table('business_settings')->where('key',$v['key'])->value('value');
        DB::table('business_settings')->updateOrInsert(['key'=>$v['key']],['value'=>$v['value']??'','updated_at'=>now(),'created_at'=>now()]);
        $audit->record('setting_changed','business_setting',null,['key'=>$v['key'],'value'=>$before],$v);
        return back()->with('success','Business setting saved.');
    }

    public function saveUser(Request $request)
    {
        abort_unless(auth()->user()->role==='Administrator / Owner',403); $v=$request->validate(['name'=>'required|string|max:160','email'=>'required|email|unique:users,email','password'=>'required|string|min:12|confirmed','role'=>'required|in:Administrator / Owner,Manager,Accounts Staff,Operational Staff']); DB::table('users')->insert(['name'=>$v['name'],'email'=>$v['email'],'password'=>bcrypt($v['password']),'role'=>$v['role'],'active'=>true,'created_at'=>now(),'updated_at'=>now()]); app(AuditLogger::class)->record('created','user',null,null,['name'=>$v['name'],'email'=>$v['email'],'role'=>$v['role']]); return back()->with('success','Staff account created.');
    }

    public function toggleUserStatus(Request $request, int $id, AuditLogger $audit)
    {
        abort_unless(auth()->user()->role === 'Administrator / Owner', 403);
        abort_if(auth()->id() === $id, 422, 'You cannot deactivate your own account.');
        $user = DB::table('users')->where('id', $id)->first() ?? abort(404);
        $newStatus = !$user->active;
        DB::table('users')->where('id', $id)->update(['active' => $newStatus, 'updated_at' => now()]);
        $audit->record($newStatus ? 'activated' : 'deactivated', 'user', $id, ['active' => (bool)$user->active], ['active' => $newStatus]);
        return back()->with('success', 'User ' . ($newStatus ? 'activated' : 'deactivated') . ' successfully.');
    }
}
