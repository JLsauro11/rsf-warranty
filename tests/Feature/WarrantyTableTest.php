<?php

namespace Tests\Feature;

use App\Http\Controllers\WarrantyTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WarrantyTableTest extends TestCase
{
    public function test_paging_search_dates_and_explicit_export_keep_brand_records_separate(): void
    {
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        $this->artisan('migrate:fresh', ['--force' => true]);

        $srf = DB::table('product')->insertGetId(['product_code' => 'srf', 'product_label' => 'SRF']);
        $rs8 = DB::table('product')->insertGetId(['product_code' => 'rs8', 'product_label' => 'RS8']);
        $model = DB::table('product_name')->insertGetId([
            'product_id' => $srf, 'model_code' => 'RAD', 'model_label' => 'Radiator',
        ]);
        $otherModel = DB::table('product_name')->insertGetId([
            'product_id' => $rs8, 'model_code' => 'PIPE', 'model_label' => 'Pipe',
        ]);

        foreach ([
            [$srf, $model, 'Ana', '2026-12-01'],
            [$srf, $model, 'Bela', '2026-12-15'],
            [$srf, $model, 'Celia', '2026-12-18'],
            [$rs8, $otherModel, 'Dina', '2026-12-18'],
        ] as $index => [$productId, $nameId, $name, $purchaseDate]) {
            DB::table('warranty_registrations')->insert([
                'first_name' => $name, 'last_name' => 'Test', 'contact_no' => '1234',
                'product_id' => $productId, 'product_name_id' => $nameId,
                'serial_no' => 'SN' . $index, 'receipt_no' => 'RC' . $index,
                'purchase_date' => $purchaseDate,
                'created_at' => '2026-12-19 10:00:0' . $index,
            ]);
        }

        $parameters = [
            'draw' => 7, 'start' => 0, 'length' => 1,
            'from_date' => '2026-12-15', 'to_date' => '2026-12-18',
            'search' => ['value' => 'Radiator'],
            'order' => [['column' => 14, 'dir' => 'desc']],
        ];
        $page = WarrantyTable::response(Request::create('/admin/srf', 'GET', $parameters))->getData(true);
        $this->assertSame(7, $page['draw']);
        $this->assertSame(3, $page['recordsTotal']);
        $this->assertSame(2, $page['recordsFiltered']);
        $this->assertCount(1, $page['data']);
        $this->assertSame('Celia', $page['data'][0]['first_name']);

        $all = WarrantyTable::response(Request::create('/admin/srf', 'GET', $parameters + ['export' => 1]))->getData(true);
        $this->assertCount(2, $all['data']);
        $this->assertSame('Bela', $all['data'][1]['first_name']);

        $rs8Page = WarrantyTable::response(Request::create('/admin/rs8', 'GET', ['draw' => 1]))->getData(true);
        $this->assertSame(1, $rs8Page['recordsTotal']);
        $this->assertSame('Dina', $rs8Page['data'][0]['first_name']);
    }
}
