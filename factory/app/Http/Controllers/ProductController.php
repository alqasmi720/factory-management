<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductType;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function save(Request $request, AuditLogger $audit)
    {
        $id = $request->input('id');
        $validated = $request->validate([
            'id' => 'nullable|integer|exists:products,id',
            'product_code' => 'required|string|max:60|unique:products,product_code' . ($id ? ',' . $id : ''),
            'name' => 'required|string|max:180',
            'product_type_id' => 'required|integer|exists:product_types,id',
            'paper_grade' => 'nullable|string|max:120',
            'paper_type' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:4000',
            'status' => 'nullable|in:active,inactive',
        ]);

        $type = ProductType::findOrFail($validated['product_type_id']);
        $status = $validated['status'] ?? 'active';

        $payload = [
            'product_code' => trim($validated['product_code']),
            'name' => trim($validated['name']),
            'product_type_id' => $type->id,
            'product_type' => $type->name,
            'paper_grade' => isset($validated['paper_grade']) && trim($validated['paper_grade']) !== '' ? trim($validated['paper_grade']) : null,
            'paper_type' => isset($validated['paper_type']) && trim($validated['paper_type']) !== '' ? trim($validated['paper_type']) : null,
            'description' => $validated['description'] ?? null,
            'status' => $status,
            'active' => $status === 'active',
        ];

        if ($id) {
            $product = Product::findOrFail($id);
            $before = $product->toArray();
            $product->update($payload);
            $audit->record('updated', 'product', $product->id, $before, $product->fresh()->toArray());

            return redirect('/?page_name=product&id=' . $product->id)
                ->with('success', "Product '{$product->name}' updated successfully.");
        }

        $product = Product::create($payload);
        $audit->record('created', 'product', $product->id, null, $product->toArray());

        return redirect('/?page_name=product&id=' . $product->id)
            ->with('success', "Product '{$product->name}' ({$product->product_code}) created successfully.");
    }

    public function toggleStatus(Request $request, int $id, AuditLogger $audit)
    {
        $product = Product::findOrFail($id);
        $oldStatus = $product->status;
        $newStatus = $oldStatus === 'active' ? 'inactive' : 'active';

        $product->update([
            'status' => $newStatus,
            'active' => $newStatus === 'active',
        ]);

        $audit->record(
            $newStatus === 'active' ? 'activated' : 'deactivated',
            'product',
            $product->id,
            ['status' => $oldStatus, 'active' => $oldStatus === 'active'],
            ['status' => $newStatus, 'active' => $newStatus === 'active']
        );

        return back()->with('success', "Product '{$product->name}' is now " . ucfirst($newStatus) . '.');
    }

    public function saveType(Request $request, AuditLogger $audit)
    {
        $id = $request->input('id');
        $validated = $request->validate([
            'id' => 'nullable|integer|exists:product_types,id',
            'name' => 'required|string|max:120|unique:product_types,name' . ($id ? ',' . $id : ''),
        ]);

        $name = trim($validated['name']);

        if ($id) {
            $type = ProductType::findOrFail($id);
            $before = $type->toArray();
            DB::transaction(function () use ($type, $name) {
                $type->update(['name' => $name]);
                Product::where('product_type_id', $type->id)->update(['product_type' => $name]);
            });
            $audit->record('updated', 'product_type', $type->id, $before, $type->fresh()->toArray());
            $message = "Product type '{$type->name}' updated.";
        } else {
            $type = ProductType::create(['name' => $name, 'active' => true]);
            $audit->record('created', 'product_type', $type->id, null, $type->toArray());
            $message = "Product type '{$type->name}' added.";
        }

        if ($request->expectsJson()) {
            return response()->json($type);
        }

        return back()->with('success', $message);
    }

    public function toggleTypeStatus(Request $request, int $id, AuditLogger $audit)
    {
        $type = ProductType::findOrFail($id);
        $before = ['active' => (bool) $type->active];
        $type->update(['active' => !$type->active]);

        $audit->record(
            $type->active ? 'activated' : 'deactivated',
            'product_type',
            $type->id,
            $before,
            ['active' => (bool) $type->active]
        );

        return back()->with('success', "Product type '{$type->name}' " . ($type->active ? 'activated.' : 'deactivated.'));
    }

    public function search(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));

        $products = Product::active()
            ->when($term !== '', function ($query) use ($term) {
                $like = '%' . $term . '%';
                $query->where(function ($w) use ($like) {
                    $w->where('product_code', 'like', $like)
                        ->orWhere('name', 'like', $like)
                        ->orWhere('product_type', 'like', $like)
                        ->orWhere('paper_grade', 'like', $like)
                        ->orWhere('paper_type', 'like', $like);
                });
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'product_code', 'name', 'product_type', 'paper_grade', 'paper_type', 'description']);

        return response()->json($products);
    }
}
