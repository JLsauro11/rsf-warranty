<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WarrantyTable
{
    public static function response(Request $request, string $brand): JsonResponse
    {
        $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $base = DB::table('warranty_registrations as wr')
            ->join('product as p', 'p.id', '=', 'wr.product_id')
            ->leftJoin('product_name as pn', 'pn.id', '=', 'wr.product_name_id')
            ->where('p.product_code', $brand)
            ->whereNull('p.deleted_at');

        $total = (clone $base)->count();

        if ($request->filled('from_date')) {
            $base->where('wr.purchase_date', '>=', $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $base->where('wr.purchase_date', '<=', $request->input('to_date'));
        }

        $search = trim((string) $request->input('search.value', ''));
        if ($search !== '') {
            $base->where(function ($query) use ($search) {
                $term = '%' . $search . '%';
                foreach (['wr.first_name', 'wr.last_name', 'wr.contact_no', 'p.product_label',
                    'pn.model_label', 'wr.serial_no', 'wr.purchase_date', 'wr.receipt_no',
                    'wr.store_name', 'wr.status', 'wr.facebook_account_link', 'wr.created_at'] as $column) {
                    $query->orWhere($column, 'like', $term);
                }
            });
        }

        $filtered = (clone $base)->count();
        $sortColumns = [
            1 => 'wr.first_name', 2 => 'wr.last_name', 3 => 'wr.contact_no',
            4 => 'p.product_label', 5 => 'pn.model_label', 6 => 'wr.serial_no',
            7 => 'wr.purchase_date', 8 => 'wr.receipt_no', 9 => 'wr.store_name',
            10 => 'wr.status', 11 => 'wr.facebook_account_link', 14 => 'wr.created_at',
        ];
        $column = $sortColumns[(int) $request->input('order.0.column', 14)] ?? 'wr.created_at';
        $direction = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';

        $query = $base->select('wr.*', 'p.product_label as product_label', 'pn.model_label as model_label')
            ->orderBy($column, $direction)
            ->orderBy('wr.id', 'desc');

        // Only the explicit PDF export may retrieve the complete filtered result.
        if (!$request->boolean('export')) {
            $query->offset(max(0, (int) $request->input('start', 0)))
                ->limit(min(100, max(1, (int) $request->input('length', 5))));
        }

        $data = $query->get()->map(function ($row) {
            return [
                'id' => $row->id,
                'first_name' => $row->first_name,
                'last_name' => $row->last_name,
                'contact_no' => $row->contact_no,
                'product' => $row->product_label,
                'product_name' => $row->model_label,
                'serial_no' => $row->serial_no,
                'purchase_date' => $row->purchase_date,
                'created_at' => $row->created_at,
                'receipt_no' => $row->receipt_no,
                'receipt_image_path' => $row->receipt_image_path ? url(ltrim($row->receipt_image_path, '/')) : null,
                'product_image_path' => $row->product_image_path ? url(ltrim($row->product_image_path, '/')) : null,
                'store_name' => $row->store_name,
                'facebook_account_link' => $row->facebook_account_link,
                'status' => $row->status,
            ];
        });

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $data,
        ]);
    }
}
