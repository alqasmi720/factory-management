<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    public function mark(Request $request, int $id, AuditLogger $audit)
    {
        $employee = Employee::findOrFail($id);
        $workDate = $request->input('work_date', today()->toDateString());
        $action = $request->validate([
            'action' => 'required|in:present,absent,check_in,check_out,custom_time,clear',
            'work_date' => 'nullable|date',
            'check_in' => 'nullable|string',
            'check_out' => 'nullable|string',
            'notes' => 'nullable|string|max:1000',
        ]);

        $row = EmployeeAttendance::where('employee_id', $employee->id)
            ->whereDate('work_date', $workDate)
            ->first();

        $actionType = $action['action'];

        if ($actionType === 'clear') {
            if ($row) {
                $before = $row->toArray();
                $row->delete();
                $audit->record('attendance_cleared', 'employee', $employee->id, $before, null);
            }
            return back()->with('success', "Attendance record removed for {$employee->name} on {$workDate}.");
        }

        if (!$row) {
            $row = new EmployeeAttendance();
            $row->employee_id = $employee->id;
            $row->work_date = $workDate;
        }

        $row->recorded_by = auth()->id();
        if ($request->filled('notes')) {
            $row->notes = $request->input('notes');
        }

        if ($actionType === 'present') {
            $row->status = 'Present';
            // In mode A, check in/out are kept null unless already set
        } elseif ($actionType === 'absent') {
            $row->status = 'Absent';
            $row->checked_in_at = null;
            $row->checked_out_at = null;
            $row->working_hours = 0.00;
        } elseif ($actionType === 'check_in') {
            $row->status = 'Present';
            $row->checked_in_at = now();
            if ($row->checked_out_at && Carbon::parse($row->checked_out_at)->lt(now())) {
                $row->checked_out_at = null;
            }
            $row->working_hours = $row->calculateWorkingHours();
        } elseif ($actionType === 'check_out') {
            $row->status = 'Present';
            if (!$row->checked_in_at) {
                // If checking out without check in, set check in to shift start or default
                $defaultStart = DB::table('business_settings')->where('key', 'work_start_time')->value('value') ?: '08:00';
                $row->checked_in_at = Carbon::parse($workDate . ' ' . $defaultStart);
            }
            $row->checked_out_at = now();
            $row->working_hours = $row->calculateWorkingHours();
        } elseif ($actionType === 'custom_time') {
            $status = $request->input('status', 'Present');
            $row->status = $status;
            if ($status === 'Absent') {
                $row->checked_in_at = null;
                $row->checked_out_at = null;
                $row->working_hours = 0.00;
            } else {
                $checkIn = $request->input('check_in');
                $checkOut = $request->input('check_out');

                $row->checked_in_at = $checkIn ? Carbon::parse($workDate . ' ' . $checkIn) : null;
                $row->checked_out_at = $checkOut ? Carbon::parse($workDate . ' ' . $checkOut) : null;
                $row->working_hours = $row->calculateWorkingHours();
            }
        }

        $row->save();

        $audit->record('attendance_' . $actionType, 'employee', $employee->id, null, $row->toArray());

        return back()->with('success', "Attendance updated for {$employee->name}.");
    }

    public function markBulk(Request $request, AuditLogger $audit)
    {
        $validated = $request->validate([
            'work_date' => 'required|date',
            'action' => 'required|in:all_present,save_batch',
            'records' => 'nullable|array',
            'records.*.employee_id' => 'required_with:records|exists:employees,id',
            'records.*.status' => 'required_with:records|in:Present,Absent,Unmarked',
            'records.*.check_in' => 'nullable|string',
            'records.*.check_out' => 'nullable|string',
            'records.*.notes' => 'nullable|string|max:1000',
        ]);

        $workDate = $validated['work_date'];

        if ($validated['action'] === 'all_present') {
            $activeEmployees = Employee::where('status', 'active')->get();
            $defaultStart = DB::table('business_settings')->where('key', 'work_start_time')->value('value') ?: '08:00';
            $defaultEnd = DB::table('business_settings')->where('key', 'work_end_time')->value('value') ?: '17:00';
            $attMethod = DB::table('business_settings')->where('key', 'attendance_method')->value('value') ?: 'check_in_out';

            DB::transaction(function () use ($activeEmployees, $workDate, $attMethod, $defaultStart, $defaultEnd) {
                foreach ($activeEmployees as $emp) {
                    $row = EmployeeAttendance::firstOrNew([
                        'employee_id' => $emp->id,
                        'work_date' => $workDate,
                    ]);

                    $row->status = 'Present';
                    $row->recorded_by = auth()->id();

                    if ($attMethod === 'check_in_out' && !$row->checked_in_at) {
                        $row->checked_in_at = Carbon::parse($workDate . ' ' . $defaultStart);
                        $row->checked_out_at = Carbon::parse($workDate . ' ' . $defaultEnd);
                        $row->working_hours = $row->calculateWorkingHours();
                    }

                    $row->save();
                }
            });

            $audit->record('attendance_bulk_present', 'attendance', null, null, ['date' => $workDate, 'count' => $activeEmployees->count()]);
            return back()->with('success', "All active employees marked as Present for {$workDate}.");
        }

        // Save batch from daily table form
        if (!empty($validated['records'])) {
            DB::transaction(function () use ($validated, $workDate) {
                foreach ($validated['records'] as $item) {
                    $status = $item['status'] ?? 'Present';
                    if ($status === 'Unmarked') {
                        EmployeeAttendance::where('employee_id', $item['employee_id'])
                            ->whereDate('work_date', $workDate)
                            ->delete();
                        continue;
                    }

                    $row = EmployeeAttendance::firstOrNew([
                        'employee_id' => $item['employee_id'],
                        'work_date' => $workDate,
                    ]);

                    $row->status = $status;
                    $row->recorded_by = auth()->id();
                    $row->notes = $item['notes'] ?? null;

                    if ($status === 'Absent') {
                        $row->checked_in_at = null;
                        $row->checked_out_at = null;
                        $row->working_hours = 0.00;
                    } else {
                        $in = !empty($item['check_in']) ? Carbon::parse($workDate . ' ' . $item['check_in']) : null;
                        $out = !empty($item['check_out']) ? Carbon::parse($workDate . ' ' . $item['check_out']) : null;
                        $row->checked_in_at = $in;
                        $row->checked_out_at = $out;
                        $row->working_hours = $row->calculateWorkingHours();
                    }

                    $row->save();
                }
            });

            $audit->record('attendance_batch_saved', 'attendance', null, null, ['date' => $workDate]);
            return back()->with('success', "Attendance saved for {$workDate}.");
        }

        return back()->with('success', 'Attendance updated.');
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
    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'attendance') {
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
        return $data;
    }
}
